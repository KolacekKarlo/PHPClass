<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\Db;
use App\Core\Auth;


class StudentiControllers extends BaseController
{
    public function update(Request $req, Response $res): void
{
    Auth::guard($res); // zaštićen endpoint

    $id = $req->query('id');

    if ($id === null) {
        $res->error('Parametar id je obavezan', 422);
        return;
    }
    if (!ctype_digit($id) || (int)$id < 1) {
        $res->error('Parametar id mora biti pozitivan cijeli broj', 422);
        return;
    }

    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (!str_contains($ct, 'application/json')) {
        $res->error('Content-Type mora biti application/json', 415);
        return;
    }

    $tijelo = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($tijelo)) {
        $res->error('Neispravan JSON', 400);
        return;
    }

    $ime      = trim($tijelo['ime']      ?? '');
    $prezime  = trim($tijelo['prezime']  ?? '');
    $email    = trim($tijelo['email']    ?? '');
    $username = trim($tijelo['username'] ?? '');

    if ($ime      === '') { $res->error('Polje ime je obavezno',      422); return; }
    if ($prezime  === '') { $res->error('Polje prezime je obavezno',  422); return; }
    if ($email    === '') { $res->error('Polje email je obavezno',    422); return; }
    if ($username === '') { $res->error('Polje username je obavezno', 422); return; }

    try {
        $conn  = Db::connect();
        $idInt = (int) $id;

        $sql  = 'UPDATE studenti
                 SET ime = :ime, prezime = :prezime, email = :email, username = :username
                 WHERE id = :id';
        $stmt = oci_parse($conn, $sql);

        oci_bind_by_name($stmt, ':ime',      $ime);
        oci_bind_by_name($stmt, ':prezime',  $prezime);
        oci_bind_by_name($stmt, ':email',    $email);
        oci_bind_by_name($stmt, ':username', $username);
        oci_bind_by_name($stmt, ':id',       $idInt);

        oci_execute($stmt, OCI_NO_AUTO_COMMIT);

        $azurirano = oci_num_rows($stmt);
        oci_free_statement($stmt);

        if ($azurirano === 0) {
            oci_rollback($conn);
            $res->error('Student nije pronađen', 404);
            return;
        }

        oci_commit($conn);
        $res->ok(['id' => $idInt], 'Student ažuriran');

    } catch (\Throwable $e) {
        if (isset($conn)) {
            oci_rollback($conn);
        }
        $poruka = $e->getMessage();
        if (str_contains($poruka, 'ORA-00001')) {
            $res->error('Student s tim emailom ili korisničkim imenom već postoji', 409);
            return;
        }
        error_log($poruka);
        $res->error('Interna greška servera', 500);
    }
    // Dodaj u validacijski blok — grupa_id je opcionalan
    $grupaId = isset($tijelo['grupa_id']) ? $tijelo['grupa_id'] : null;

    if ($grupaId !== null && (!is_int($grupaId) || $grupaId < 1)) {
        $res->error('Polje grupa_id mora biti pozitivan cijeli broj', 422);
        return;
    }

    // U SQL UPDATE dodaj stupac
    $sql = 'UPDATE studenti
            SET ime = :ime, prezime = :prezime, email = :email,
                username = :username, grupa_id = :grupa_id
            WHERE id = :id';

    // U bind_by_name dodaj
    oci_bind_by_name($stmt, ':grupa_id', $grupaId);

    }
    public function show(Request $req, Response $res): void
    {
        $id = $req->query('id');

        if ($id === null || !ctype_digit($id) || (int)$id < 1) {
            $res->error('Parametar id mora biti pozitivan cijeli broj', 422);
            return;
        }

        try {
            $conn  = Db::connect();
            $idInt = (int) $id;

            $sql  = 'SELECT s.id, s.ime, s.prezime, s.email, s.username,
                            g.id    AS grupa_id,
                            g.naziv AS grupa_naziv,
                            g.smjer AS grupa_smjer
                    FROM   studenti s
                    LEFT JOIN grupe g ON s.grupa_id = g.id
                    WHERE  s.id = :id';
            $stmt = oci_parse($conn, $sql);
            oci_bind_by_name($stmt, ':id', $idInt);
            oci_execute($stmt);

            $red = oci_fetch_assoc($stmt);
            oci_free_statement($stmt);

        if (!$red) {
            $res->error('Student nije pronađen', 404);
            return;
        }

        $res->ok([
            'id'       => (int) $red['ID'],
            'ime'      => (string) $red['IME'],
            'prezime'  => (string) $red['PREZIME'],
            'email'    => (string) $red['EMAIL'],
            'username' => (string) $red['USERNAME'],
            'grupa'    => $red['GRUPA_ID'] !== null ? [
                'id'    => (int) $red['GRUPA_ID'],
                'naziv' => (string) $red['GRUPA_NAZIV'],
                'smjer' => (string) $red['GRUPA_SMJER'],
            ] : null,
        ]);

    } catch (\Throwable $e) {
        error_log($e->getMessage());
        $res->error('Interna greška servera', 500);
    }
}


    public function index(Request $req, Response $res): void
{
    $stranica   = max(1, (int) ($req->query('stranica')   ?? 1));
    $poStranici = max(1, min(100, (int) ($req->query('po_stranici') ?? 10)));
    $offset     = ($stranica - 1) * $poStranici;

    $q       = trim($req->query('q') ?? '');
    $qParam  = $q !== '' ? '%' . $q . '%' : '%';

    $dopusteniSort = ['id', 'ime', 'prezime', 'email', 'username'];
    $sort  = in_array($req->query('sort') ?? '', $dopusteniSort, true)
                 ? $req->query('sort')
                 : 'id';

    $smjer = strtolower($req->query('smjer') ?? '') === 'desc' ? 'DESC' : 'ASC';

    try {
        $conn = Db::connect();

        // Ukupan broj
        $sqlBroj = 'SELECT COUNT(*) AS ukupno FROM studenti
                   WHERE (UPPER(ime) LIKE UPPER(:q) OR UPPER(prezime) LIKE UPPER(:q2))';
        $stmtBroj = oci_parse($conn, $sqlBroj);
        oci_bind_by_name($stmtBroj, ':q',  $qParam);
        oci_bind_by_name($stmtBroj, ':q2', $qParam);
        oci_execute($stmtBroj);
        $redBroj = oci_fetch_assoc($stmtBroj);
        oci_free_statement($stmtBroj);
        $ukupno = (int) $redBroj['UKUPNO'];

        // Paginirana lista s JOIN-om
        $sql  = 'SELECT s.id, s.ime, s.prezime, s.email, s.username,
                        g.id    AS grupa_id,
                        g.naziv AS grupa_naziv,
                        g.smjer AS grupa_smjer
                 FROM   studenti s
                 LEFT JOIN grupe g ON s.grupa_id = g.id
                 WHERE (UPPER(s.ime) LIKE UPPER(:q) OR UPPER(s.prezime) LIKE UPPER(:q2))
                 ORDER BY s.' . $sort . ' ' . $smjer . '
                 OFFSET :offset ROWS FETCH NEXT :limit ROWS ONLY';
        $stmt = oci_parse($conn, $sql);
        oci_bind_by_name($stmt, ':offset', $offset);
        oci_bind_by_name($stmt, ':limit',  $poStranici);
        oci_bind_by_name($stmt, ':q',  $qParam);
        oci_bind_by_name($stmt, ':q2', $qParam);
        oci_execute($stmt);

        $studenti = [];
        while ($red = oci_fetch_assoc($stmt)) {
            $studenti[] = [
                'id'       => (int) $red['ID'],
                'ime'      => (string) $red['IME'],
                'prezime'  => (string) $red['PREZIME'],
                'email'    => (string) $red['EMAIL'],
                'username' => (string) $red['USERNAME'],
                'grupa'    => $red['GRUPA_ID'] !== null ? [
                    'id'    => (int) $red['GRUPA_ID'],
                    'naziv' => (string) $red['GRUPA_NAZIV'],
                    'smjer' => (string) $red['GRUPA_SMJER'],
                ] : null,
            ];
        }
        oci_free_statement($stmt);

        $res->ok([
            'studenti'    => $studenti,
            'paginacija'  => [
                'stranica'    => $stranica,
                'po_stranici' => $poStranici,
                'ukupno'      => $ukupno,
                'stranica_od' => (int) ceil($ukupno / $poStranici),
            ],
        ]);

    } catch (\Throwable $e) {
        error_log($e->getMessage());
        $res->error('Interna greška servera', 500);
    }
}

    public function store(Request $req, Response $res): void
{
     // 1. Autentifikacija — mora biti prva
    try {
        $korisnik = Auth::guard();
    } catch (\RuntimeException $e) {
        $res->error($e->getMessage(), 401);
        return;
    }

    // 2. Validacija ulaza
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (!str_contains($ct, 'application/json')) {
        $res->error('Content-Type mora biti application/json', 415);
        return;
    }
     try {
        $conn = Db::connect();
        // ...
    } catch (\Throwable $e) {
        error_log($e->getMessage());
        $res->error('Interna greška servera', 500);
    }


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

}
