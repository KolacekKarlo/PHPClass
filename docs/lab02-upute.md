# Lab 2 — CRUD endpoint i standardizirani odgovor

**Cilj:** Implementirati API endpoint koji dohvaća podatke iz Oracle sheme i vraća standardizirani JSON odgovor s ispravnim statusnim kodovima.

**Ishodi:** I1, I2, I3

---

## Preduvjeti

- Završen Lab 1 (projekt radi, Oracle konekcija OK)
- Tablica u vašoj Oracle shemi postoji (`SELECT * FROM studenti` radi u SQL Developeru)

### Prebacivanje na granu lab02-start

Budući da je Lab 1 preduvjet za Lab 2, grana `lab02-start` treba biti stvorena iz `lab01-start` kako bi sadržavala sav dosadašnji kod. Pozicionirajte se na granu `lab01-start` i zatim stvorite novu granu:

```bash
git checkout lab01-start
git checkout -b lab02-start
```

Struktura grana je sljedeća:

```
lab01-start  (završen)
      └── lab02-start  (nastavak rada)
```

Nakon završetka rada promjene je potrebno objaviti na udaljeni repozitorij:

```bash
git add .
git commit -m "Opis promjena"
git push student lab02-start
```

> **Napomena:** Za detalje o konfiguraciji korisnika i pushanju na vaš repozitorij pogledajte [git.md](git.md).

---

## Standardizirani JSON odgovor

Svaki API odgovor u ovom projektu ima isti oblik:

```json
{
  "success": true,
  "data": { ... },
  "message": "OK"
}
```

Za greške:
```json
{
  "success": false,
  "data": null,
  "message": "Opis greške"
}
```

Ovo osigurava da svaki klijent koji koristi API uvijek može provjeriti `success` i znati je li zahtjev uspio.

---

## Zadatak 1 — Implementirajte `Response::ok()` i `Response::error()`

Otvorite `app/Core/Response.php`.

Dodajte dvije nove metode koje generiraju standardizirani JSON:

```php
// Uspješan odgovor
public function ok(mixed $data = null, string $message = 'OK', int $status = 200): void
{
    $this->json([
        'success' => true,
        'data'    => $data,
        'message' => $message,
    ], $status);
}

// Odgovor s greškom
public function error(string $message = 'Error', int $status = 400, mixed $data = null): void
{
    $this->json([
        'success' => false,
        'data'    => $data,
        'message' => $message,
    ], $status);
}
```

---

## Zadatak 2 — Kreiranje rute i kontrolera

Kako bi ruta `/api/studenti` bila dostupna, potrebno je kreirati kontroler i registrirati rutu.

### 2.1. Kreiranje kontrolera

Kreirajte datoteku `app/Controllers/StudentiController.php`:

```php
<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\Db;

class StudentiController extends BaseController
{
    public function index(Request $req, Response $res): void
    {
        $id   = $req->query('id');
        $conn = Db::connect();

        if ($id !== null) {
            // Zadatak 4 — dohvat jednog studenta
        } else {
            // Zadatak 3 — dohvat liste studenata
        }
    }
}
```

**Provjera:** Pošaljite `GET /api/studenti` u Postmanu — trebali biste dobiti prazan odgovor (bez greške).

### 2.2. Registracija rute

Otvorite `routes/api.php` i dodajte rutu za studente:

```php
<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\StudentiController;

return function (Router $router): void {
    $router->get('/api/info', function ($req, $res) {
        $ime     = $req->query('ime', 'Ime');
        $prezime = $req->query('prezime', 'Prezime');
        $res->json([
            'ime'   => $ime . ' ' . $prezime,
            'datum' => date('Y-m-d'),
        ]);
    });

    $c = new StudentiController();
    $router->get('/api/studenti', [$c, 'index']);
};
```

**Provjera:** Pošaljite `GET /api/studenti` u Postmanu — trebali biste dobiti `200 OK`.

---

## Zadatak 3 — Dohvat liste studenata

Otvorite `app/Controllers/StudentiController.php`, metoda `index()`.

Pronađite granu `else` (kada `$id` nije prisutan) i implementirajte SELECT koji dohvaća sve studente:

```php
$sql  = 'SELECT id, ime, prezime, email, username FROM studenti ORDER BY id';
$stmt = oci_parse($conn, $sql);
oci_execute($stmt);

$redovi = [];
while ($red = oci_fetch_assoc($stmt)) {
    $redovi[] = $red;
}
oci_free_statement($stmt);

$res->ok($redovi);
```

> **Napomena:** OCI8 vraća nazive stupaca **velikim slovima** (`ID`, `IME`, `PREZIME`). To je normalno Oracle ponašanje.

**Provjera u Postmanu:**

```
GET http://localhost/{{username}}/labosi/public/api/studenti
```

Očekivani odgovor (primjer):
```json
{
  "success": true,
  "data": [
    { "ID": 1, "IME": "Ivan", "PREZIME": "Horvat", "EMAIL": "ihorvat@example.com", "USERNAME": "ihorvat" },
    { "ID": 2, "IME": "Ana",  "PREZIME": "Novak",  "EMAIL": "anovak@example.com",  "USERNAME": "anovak"  }
  ],
  "message": "OK"
}
```

---

## Zadatak 4 — Dohvat jednog studenta po ID-u

U istoj metodi `index()`, pronađite granu `if ($id !== null)` i implementirajte SELECT s uvjetom:

```php
$idInt = (int) $id;

$sql  = 'SELECT id, ime, prezime, email, username FROM studenti WHERE id = :id';
$stmt = oci_parse($conn, $sql);
oci_bind_by_name($stmt, ':id', $idInt);
oci_execute($stmt);

$red = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

if (!$red) {
    $res->error('Student nije pronađen', 404);
    return;
}

$res->ok($red);
```

### Zašto bind varijable? (važno!)

Pogledajte ovu razliku:

```php
// ❌ OPASNO — SQL injection!
$sql = "SELECT ... WHERE id = $id";

// ✅ SIGURNO — bind varijabla
$sql = 'SELECT ... WHERE id = :id';
oci_bind_by_name($stmt, ':id', $idInt);
```

Bez bind varijabli, napadač može poslati `?id=1 OR 1=1` i dobiti sve podatke,
ili `?id=1; DROP TABLE studenti` i obrisati tablicu.
Bind varijable onemogućuju ovo jer se vrijednost nikada ne "ubacuje" direktno u SQL string.

**Provjera u Postmanu:**

```
GET http://localhost/{{username}}/labosi/public/api/studenti?id=1
```
Očekivani odgovor (`200 OK`):
```json
{
  "success": true,
  "data": { "ID": 1, "IME": "Ivan", "PREZIME": "Horvat", "EMAIL": "ihorvat@example.com", "USERNAME": "ihorvat" },
  "message": "OK"
}
```

```
GET http://localhost/{{username}}/labosi/public/api/studenti?id=999
```
Očekivani odgovor (`404 Not Found`):
```json
{
  "success": false,
  "data": null,
  "message": "Student nije pronađen"
}
```

---

## Zadatak 5 — Code review vlastitog odgovora

Provjerite vlastitu implementaciju:

| Pitanje | Treba biti |
|---------|-----------|
| Statusni kod za uspješan dohvat liste | `200` |
| Statusni kod kad zapis ne postoji | `404` |
| JSON oblik za uspjeh | `{"success": true, "data": ..., "message": "OK"}` |
| JSON oblik za grešku | `{"success": false, "data": null, "message": "..."}` |
| Koriste li se bind varijable? | DA |
| Izlazi li sirova Oracle greška prema klijentu? | NE (hvata se try/catch) |

---

## Zadatak 6 — POST /api/studenti (bonus)

### 6.1. Dodavanje metode `body()` u Request

Kako bi kontroler mogao čitati JSON tijelo POST zahtjeva, potrebno je dodati metodu `body()` u `app/Core/Request.php`:

```php
public function body(): array
{
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}
```

**Provjera:** Pošaljite POST zahtjev s JSON tijelom — metoda mora biti dostupna bez greške.

### 6.2. Dodavanje metode `store()` u kontroler

Otvorite `app/Controllers/StudentiController.php` i dodajte novu metodu `store()`:

```php
public function store(Request $req, Response $res): void
{
    $conn = Db::connect();

    $body     = $req->body();
    $ime      = $body['ime']      ?? null;
    $prezime  = $body['prezime']  ?? null;
    $email    = $body['email']    ?? null;
    $username = $body['username'] ?? null;

    if (!$ime || !$prezime || !$email || !$username) {
        $res->error('Polja ime, prezime, email i username su obavezna', 422);
        return;
    }

    $sql  = 'INSERT INTO studenti (ime, prezime, email, username) VALUES (:ime, :prezime, :email, :username)';
    $stmt = oci_parse($conn, $sql);

    oci_bind_by_name($stmt, ':ime',      $ime);
    oci_bind_by_name($stmt, ':prezime',  $prezime);
    oci_bind_by_name($stmt, ':email',    $email);
    oci_bind_by_name($stmt, ':username', $username);

    oci_execute($stmt);
    oci_free_statement($stmt);

    $res->ok(null, 'Student kreiran', 201);
}
```

### 6.3. Registracija rute

Otvorite `routes/api.php` i dodajte POST rutu:

```php
$router->post('/api/studenti', [$c, 'store']);
```

**Provjera u Postmanu:**

```
POST http://localhost/{{username}}/labosi/public/api/studenti
Body → raw → JSON:
{
  "ime": "Marko",
  "prezime": "Marković",
  "email": "mmarkovic@example.com",
  "username": "mmarkovic"
}
```

Očekivani odgovor (`201 Created`):
```json
{
  "success": true,
  "data": null,
  "message": "Student kreiran"
}
```

Provjerite i error slučaj (pošaljite bez `ime` polja):
```
POST /api/studenti
Body: {}
```
Očekivani odgovor (`422 Unprocessable Entity`):
```json
{
  "success": false,
  "data": null,
  "message": "Polja ime, prezime, email i username su obavezna"
}
```