# Što je Composer?

Composer je **upravljač ovisnostima za PHP** — isto što npm radi za JavaScript ili pip za Python.

---

## Što Composer radi?

Composer čita datoteku `composer.json` u kojoj su navedene knjižnice (paketi) koje projekt koristi,
preuzima ih s interneta i sprema ih u direktorij `vendor/`.

Uz to generira autoloader koji PHP-u automatski "pokazuje" gdje se koji razred (class) nalazi,
pa ne moramo ručno pisati `require` za svaki fajl.

---

## Zašto je `vendor/` već u repozitoriju?

U ovom projektu `vendor/` je namjerno committan u repo.

**Prednosti:** kloniraš repo → odmah radi, bez interneta i instaliranja.

**Napomena:** u "pravim" projektima `vendor/` se **ne committa** jer je velik i generiran.
Tada je u `.gitignore` i svaki developer pokreće `composer install` lokalno.

---

## Kada bih trebao/la pokrenuti `composer install`?

Jedino u slučajevima:
- Ako bi se dodao novi paket u `composer.json`
- Ako si obrisao/la `vendor/` direktorij
- Ako radiš clean clone na računalu koje nema `vendor/`

Za ovaj kolegij to **nije potrebno** — sve je već pripremljeno.

---

## Kratki podsjetnik naredbi

| Naredba | Što radi |
|---------|----------|
| `composer install` | Instalira pakete iz `composer.lock` (reproducibilno) |
| `composer require ime/paketa` | Dodaje novi paket |
| `composer update` | Ažurira pakete na novije verzije |
