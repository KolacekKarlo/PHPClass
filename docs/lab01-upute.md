# Lab 1 — Postavljanje projekta i praćenje HTTP komunikacije

**Cilj:** Pokrenuti projekt lokalno, spojiti se na Oracle shemu i razumjeti tok HTTP zahtjeva.

**Ishodi:** I2, I3

---

## Preduvjeti (provjerite prije početka)

| Što | Kako provjeriti |
|-----|-----------------|
| XAMPP Apache radi | otvorite `http://localhost` |
| PHP OCI8 ekstenzija | otvorite `http://localhost/{{username}}/labosi/public/health.php` |
| Oracle konekcija | u Zadatku 1 |

---

## Zadatak 1 — Kloniranje i konfiguracija

### 1.1 Klonirajte repozitorij

Klonirajte vlastiti starter repozitorij s GitLaba na lokalno računalo. Nakon toga provjerite da li postoji direktorij `vendor/` — nema potrebe za `composer install` (vidi [docs/composer.md](composer.md)).

upute za kloniranje i rad s gitom se mogu pronaći na git.md

### 1.2 Konfiguracija .env

Kopirajte `.env.example` u `.env`:

```bash
cp .env.example .env
```

Otvorite `.env` i unesite podatke za **svoju Oracle shemu**:

```
DB_HOST=sys.vub.zone
DB_USERNAME=tvoje_korisnicko_ime
DB_PASSWORD=tvoja_lozinka
DB_SERVICE=XE
```

### 1.3 Provjera

Otvorite u pregledniku:

```
http://localhost/{{username}}/labosi/public
```

Očekivani prikaz: `radi ✅`


---

## Zadatak 2 — Postman analiza HTTP komunikacije

Otvorite Postman, importirajte kolekciju i environment iz `docs/postman/`.

Pošaljite redom ova dva zahtjeva i za svaki **provjerite**:

| Što provjeravate | Gdje se to vidi u Postmanu |
|---|---|
| Statusni kod | Status bar (npr. `200 OK`) |
| `Content-Type` header | Tab **Headers** u odgovoru |
| Tijelo odgovora | Tab **Body** → Pretty |

### GET /health

```
GET http://localhost/{{username}}/labosi/public/health
```

Očekivani odgovor:
```json
{"status": "ok"}
```

### GET /db-check

```
GET http://localhost/{{username}}/labosi/public/db-check
```

Uspješan odgovor:
```json
{"oracle": "ok"}
```

> Ako dobijete `{"oracle": "fail"}`, provjerite `DB_USERNAME`, `DB_PASSWORD` i `DB_SERVICE` u `.env`.

---

## Zadatak 3 — Prva web ruta (HTML odgovor)

Otvorite datoteku `routes/web.php`.

Dodajte novu GET rutu `/moja-ruta` koja vraća HTML stranicu s vašim imenom i prezimenom.
Prihvatite i query parametar `pozdrav` — ako je prisutan, uključite ga u odgovor.

**Primjer:**

```php
$router->get('/moja-ruta', function ($req, $res) {
    $pozdrav = $req->query('pozdrav', '');
    $html = '<h1>Ime Prezime</h1>';
    if ($pozdrav !== '') {
        $html .= '<p>' . htmlspecialchars($pozdrav, ENT_QUOTES) . '</p>';
    }
    $res->html($html);
});
```

Testirajte u browseru:
```
GET http://localhost/{{username}}/labosi/public/moja-ruta
GET http://localhost/{{username}}/labosi/public/moja-ruta?pozdrav=Zdravo
```

---

## Zadatak 4 — Prva API ruta (JSON odgovor)

Otvorite datoteku `routes/api.php`.

Dodajte novu GET rutu `/api/info` koja prima query parametre `ime` i `prezime` te vraća JSON s punim imenom i trenutnim datumom:

```php
<?php
declare(strict_types=1);

use App\Core\Router;

return function (Router $router): void {
    $router->get('/api/info', function ($req, $res) {
        $ime     = $req->query('ime', 'Ime');
        $prezime = $req->query('prezime', 'Prezime');
        $res->json([
            'ime'   => $ime . ' ' . $prezime,
            'datum' => date('Y-m-d'),
        ]);
    });
};
```

Kako bi ruta bila dostupna, potrebno je učitati `api.php` unutar `public/index.php` odmah nakon učitavanja `web.php`:

```php
$routes = require __DIR__ . '/../routes/api.php';
$routes($router);
```

Testirajte u Postmanu:
```
GET http://localhost/{{username}}/labosi/public/api/info?ime=Ivan&prezime=Ivančić
```

Očekivani odgovor:
```json
{
    "ime": "Ivan Ivančić",
    "datum": "YYYY-MM-DD"
}
```


**Pitanja:**
- Koji `Content-Type` header vraća web ruta (`/moja-ruta`)?
- Koji `Content-Type` header vraća API ruta (`/api/info`)?
- Zašto je to različito? Gdje u kodu se to postavlja?
- Kako dohvatiti query parametar (`/api/info?ime=Ivan&prezime=Ivančić`)

---

## Zadatak 5 — Analiza toka zahtjeva (bonus)

U projektu postoje demo rute koje možete testirati:

```
GET /demo/html    → 200 HTML odgovor
GET /demo/status  → 201 JSON odgovor
GET /demo/error   → 500 JSON odgovor
```

Pošalji svaki zahtjev u Postmanu.

**Pitanja:**
- Koji statusni kod vraća `/demo/status`? Kada se koristi `201`?
- Koji statusni kod vraća `/demo/error`? Što znači `500`?
- Gdje u kodu je definiran statusni kod za `/demo/status`? (hint: `routes/web.php`)

---

## Tok zahtjeva — podsjetnik

```
Postman / preglednik
      |
      | HTTP zahtjev (GET /api/info)
      v
public/index.php          ← jedina ulazna točka
      |
      v
Router                    ← traži odgovarajuću rutu
      |
      v
Handler (closure / metoda kontrolera)
      |
      v
Response::json() ili ::html()    ← postavlja Content-Type i statusni kod
      |
      v
HTTP odgovor → Postman
```

---
