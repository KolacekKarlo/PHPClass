# Arhitektura PHP MVC skeletona

Ovaj dokument objašnjava što se točno dogodi od trenutka kad korisnik pošalje HTTP zahtjev do trenutka kad dobije odgovor, i koje su uloge pojedinih dijelova sustava.

---

## Tok zahtjeva — cijela slika

```
Postman / preglednik
        |
        | GET /api/studenti
        v
[ Apache + .htaccess ]
        |
        | (nije datoteka na disku → preusmjeri)
        v
[ public/index.php ]
        |
        | 1. Env::load()          → učita .env
        | 2. new Router()         → prazan router objekt
        | 3. web.php($router)     → registrira web rute
        | 4. api.php($router)     → registrira api rute
        | 5. new Request()        → čita HTTP zahtjev
        | 6. new Response()       → objekt za slanje odgovora
        |
        v
[ $router->dispatch($req, $res) ]   ← tek ovdje se nešto "dogodi"
        |
        | traži: GET "/api/studenti" → pronađe handler
        v
[ Handler (closure ili controller metoda) ]
        |
        v
[ $res->json(...) / $res->html(...) ]
        |
        v
HTTP odgovor → Postman / preglednik
```

---

## 1. Apache i .htaccess

```apache
RewriteCond %{REQUEST_FILENAME} -f [OR]   ← je li to stvarna datoteka na disku?
RewriteCond %{REQUEST_FILENAME} -d        ← je li to stvarni direktorij?
RewriteRule ^ - [L]                       ← da → serviraj direktno, stani ([L] = Last)

RewriteRule ^ index.php [L]              ← ne → sve ostalo idi na index.php
```

`[L]` (Last) — zaustavi procesiranje daljnjih RewriteRule pravila. Bez toga Apache bi nastavio tražiti još pravila.

**Primjeri:**

| URL | Postoji na disku? | Što Apache radi |
|-----|-------------------|-----------------|
| `/public/health.php` | Da (datoteka) | Servira direktno, `index.php` se ne pokreće |
| `/public/health` | Ne | Preusmjeri na `index.php` |
| `/public/api/studenti` | Ne | Preusmjeri na `index.php` |
| `/public/index.php` | Da (datoteka) | Servira direktno — Router dobije URI `/index.php`, nema te rute → 404 |

---

## 2. index.php — inicijalizacija i dispatch

`index.php` je **front controller** — jedina ulazna točka za sve zahtjeve koji prolaze kroz Router. Svaki zahtjev ga pokreće iznova od početka.

```php
Env::load(__DIR__ . '/../.env');      // 1. učitaj konfiguraciju iz .env datoteke

$router = new Router();               // 2. kreiraj prazan router — još nema ruta

$routes = require '../routes/web.php'; // 3a. require vraća funkciju (ne izvršava rute)
$routes($router);                      // 3b. pozovi funkciju → rute se registriraju u router

$apiRoutes = require '../routes/api.php'; // 4a. isti pattern za api rute
$apiRoutes($router);                      // 4b. registriraju se api rute

$req = new Request();                 // 5. čita $_SERVER, $_GET, $_POST, php://input
$res = new Response();                // 6. objekt za pisanje odgovora — još ništa nije poslano

$router->dispatch($req, $res);        // 7. ← JEDINO OVDJE SE NEŠTO STVARNO DOGODI
```

Koraci 1–6 su **čista inicijalizacija** — ništa se ne šalje klijentu, samo se pripremaju objekti.
Tek `dispatch()` pronađe pravi handler i pozove ga.

### Zašto `return function` u web.php i api.php?

```php
// routes/web.php
return function (Router $router): void {
    $router->get('/health', [$c, 'health']);
    // ...
};
```

Datoteka ne zna ništa o `$router` objektu — samo opisuje koje rute postoje. `index.php` odlučuje kada i s kojim routerom ih registrirati. Omogućuje učitavanje više datoteka ruta na isti router objekt.

---

## 3. Router — kako pronalazi handler

Router interno drži rječnik:

```php
$this->routes = [
    'GET' => [
        '/'              => [HomeController, 'index'],
        '/health'        => [HomeController, 'health'],
        '/db-check'      => [HomeController, 'dbCheck'],
        '/api/studenti'  => [StudentiController, 'index'],
    ],
    'POST' => [
        '/api/studenti'  => [StudentiController, 'store'],
    ],
];
```

`dispatch()` radi jednostavnu pretragu po ključu:

```php
$method  = $req->method();                        // "GET"
$path    = $req->path();                          // "/api/studenti"
$handler = $this->routes[$method][$path] ?? null; // pronađe handler

if (!$handler) {
    $res->text("404 Not Found", 404);
    return;
}

$handler($req, $res);  // pozove StudentiController::index()
```

Nema ništa pametno — samo lookup po ključu. Ako ključ postoji → pozovi handler. Ako ne → 404.

---

## 4. Controller

Controller **grupira handlere** za srodne rute. Svaka metoda prima isti par `($req, $res)`.

```php
final class StudentiController extends BaseController
{
    public function index(Request $req, Response $res): void
    {
        $id = $req->query('id');  // čita ?id=N iz URL-a

        try {
            $conn = Db::connect();

            if ($id !== null) {
                // dohvat jednog studenta
            } else {
                // dohvat liste
            }
        } catch (\Throwable $e) {
            $res->error($e->getMessage(), 500);
        }
    }
}
```

**Closure vs Controller metoda:**

| Closure (inline u routes/) | Controller metoda |
|---|---|
| Kratka, jednostavna logika | Složenija logika |
| Prototipiranje, eksperimenti | Produkcijski kod |
| Sve na jednom mjestu | Organizirano po resursima |

---

## 5. Model

Model komunicira s bazom — controller ne bi trebao pisati SQL direktno.

```
Request → Controller → Model → Baza
                    ← podaci ←
        → Response ←
```

```php
// Controller samo poziva model
public function index(Request $req, Response $res): void
{
    $model = new StudentiModel();
    $res->ok($model->getAll());
}

// Model zna SQL, ne zna ništa o HTTP-u
final class StudentiModel
{
    public function getAll(): array
    {
        $conn = Db::connect();
        $stmt = oci_parse($conn, 'SELECT id, ime, prezime FROM studenti ORDER BY id');
        oci_execute($stmt);
        $rows = [];
        while ($row = oci_fetch_assoc($stmt)) {
            $rows[] = $row;
        }
        oci_free_statement($stmt);
        return $rows;
    }
}
```

---

## 6. Request i Response

**Request** čita dolazni HTTP zahtjev:

```php
$req->method()          // "GET", "POST", ...
$req->path()            // "/api/studenti"
$req->query('id')       // ?id=5 → "5"
$req->input('ime')      // POST tijelo (form ili JSON)
```

**Response** piše HTTP odgovor:

```php
$res->json(['key' => 'value'], 200);          // Content-Type: application/json
$res->html('<h1>Stranica</h1>', 200);         // Content-Type: text/html
$res->ok($data);                              // {"success":true,"data":...,"message":"OK"}
$res->error('Nije pronađeno', 404);           // {"success":false,"data":null,"message":"..."}
```

Drugi argument je HTTP statusni kod (zadano: 200). Ništa se ne šalje klijentu dok se ne pozove jedna od ovih metoda.

---

## 7. Sažetak odgovornosti

| Dio | Datoteka | Odgovornost |
|-----|----------|-------------|
| Front controller | `public/index.php` | Inicijalizacija, pokretanje dispatchera |
| Routing | `routes/web.php`, `routes/api.php` | Mapiranje URL-a na handlere |
| Router | `app/Core/Router.php` | Lookup i poziv handlera |
| Controller | `app/Controllers/` | Obrada zahtjeva, priprema odgovora |
| Model | `app/Models/` | Komunikacija s bazom |
| Request | `app/Core/Request.php` | Čitanje HTTP zahtjeva |
| Response | `app/Core/Response.php` | Pisanje HTTP odgovora |
| Env | `app/Core/Env.php` | Učitavanje `.env` konfiguracije |
| Db | `app/Services/Db.php` | Konekcija na Oracle |
