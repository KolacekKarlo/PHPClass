<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\Db;
use App\Core\Auth;
use App\Core\Jwt;

final class KorisniciController extends BaseController
{
    public function register(Request $req, Response $res): void
    {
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

        $ime     = trim($tijelo['ime']     ?? '');
        $email   = trim($tijelo['email']   ?? '');
        $lozinka =      $tijelo['lozinka'] ?? '';

        if ($ime     === '') { $res->error('Polje ime je obavezno',     422); return; }
        if ($email   === '') { $res->error('Polje email je obavezno',   422); return; }
        if ($lozinka === '') { $res->error('Polje lozinka je obavezno', 422); return; }

        if (mb_strlen($lozinka) < 8) {
            $res->error('Lozinka mora imati najmanje 8 znakova', 422);
            return;
        }

        $hash = password_hash($lozinka, PASSWORD_BCRYPT);

        try {
            $conn   = Db::connect();
            $sql    = 'INSERT INTO korisnici (ime, email, lozinka)
                    VALUES (:ime, :email, :lozinka)
                    RETURNING id INTO :novi_id';
            $stmt   = oci_parse($conn, $sql);
            $noviId = 0;

            oci_bind_by_name($stmt, ':ime',     $ime);
            oci_bind_by_name($stmt, ':email',   $email);
            oci_bind_by_name($stmt, ':lozinka', $hash);
            oci_bind_by_name($stmt, ':novi_id', $noviId, 10, SQLT_INT);

            oci_execute($stmt);
            oci_free_statement($stmt);

            $res->ok(['id' => $noviId], 'Korisnik registriran', 201);

        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'ORA-00001')) {
                $res->error('Email adresa već postoji', 409);
                return;
            }
            error_log($e->getMessage()); // greška ostaje na serveru
            $res->error('Greška pri registraciji', 500);
        }
    }


        public function login(Request $req, Response $res): void
    {
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (!str_contains($ct, 'application/json')) {
            $res->error('Content-Type mora biti application/json', 415);
            return;
        }

        $tijelo  = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($tijelo)) {
            $res->error('Neispravan JSON', 400);
            return;
        }

        $email   = trim($tijelo['email']   ?? '');
        $lozinka =      $tijelo['lozinka'] ?? '';

        if ($email   === '') { $res->error('Polje email je obavezno',   422); return; }
        if ($lozinka === '') { $res->error('Polje lozinka je obavezno', 422); return; }

        try {
            $conn = Db::connect();
            $sql  = 'SELECT id, ime, email, lozinka FROM korisnici WHERE email = :email';
            $stmt = oci_parse($conn, $sql);
            oci_bind_by_name($stmt, ':email', $email);
            oci_execute($stmt);
            $red = oci_fetch_assoc($stmt);
            oci_free_statement($stmt);

        // Namjerno ista poruka za "korisnik ne postoji" i "kriva lozinka"
        // — ne otkrivamo napadaču koje emailove imamo u bazi
            if (!$red || !password_verify($lozinka, (string) $red['LOZINKA'])) {
                $res->error('Neispravan email ili lozinka', 401);
                return;
            }

        // Pokreni sesiju i pohrani identitet korisnika
            $token = Jwt::encode([
                'id'  => (int) $red['ID'],
                'ime' => (string) $red['IME'],
                'exp' => time() + 3600, // token vrijedi 1 sat
                    ]);
                    $res->ok(['token' => $token], 'Uspješna prijava');

            $res->ok([
                'id'  => (int) $red['ID'],
                'ime' => (string) $red['IME'],
            ], 'Uspješna prijava');

        } catch (\Throwable $e) {
            error_log($e->getMessage()); // greška ostaje na serveru
            $res->error('Greška pri prijavi', 500);
        }
    }
}

