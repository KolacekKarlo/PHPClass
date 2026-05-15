# Upravljanje Git repozitorijem — kloniranje, praćenje promjena i objava na udaljeni repozitorij

## 1. Preduvjeti

### 1.1. Kloniranje repozitorija

Stvorite direktorij {{username}} unutar C:\xampp\htdocs i pozicionirajte se unutar C:\xampp\htdocs\{{username}} u Visul Studio Codeu

Otvoreite Terminal

Prije početka rada potrebno je preuzeti kopiju udaljenog repozitorija na lokalno računalo. To se postiže naredbom `git clone`:

```bash
git clone https://gitlab.com/php1525815/labosi.git
cd labosi
```

Navedena naredba stvara direktorij `labosi` koji sadržava cjelokupnu povijest repozitorija te automatski konfigurira udaljeni repozitorij pod nazivom `origin`.


---

## 2. Praćenje i bilježenje promjena

### 2.1. Dodavanje datoteka u indeks

Nakon što su promjene napravljene, potrebno ih je dodati u Git indeks (tzv. *staging area*) kako bi bile uključene u sljedeći zapis promjena:

```bash
# Dodavanje svih promjena u trenutnom direktoriju
git add .

# Dodavanje pojedinačne datoteke
git add naziv_datoteke.php
```

### 2.2. Bilježenje promjena (commit)

Zapis promjena stvara se naredbom `git commit`. Obavezno je navesti opisnu poruku koja objašnjava svrhu promjena:

```bash
git commit -m "Opis napravljenih promjena"
```

---

## 3. Objava promjena na drugi repozitorij kao drugi korisnik

U situaciji kada je potrebno promjene objaviti na drugi udaljeni repozitorij pod drugim korisničkim računom, potrebno je provesti sljedeće korake:

```bash
# 1. Dodavanje novog udaljenog repozitorija pod nazivom "student"
git remote add student https://{{username}}@gitlab.com/php1525815/studenti/{{username}}.git

# 2. Postavljanje lokalnog korisničkog identiteta za ovaj repozitorij
git config user.name "username"
git config user.email "vaš email"

# 3. Objava grane na novi udaljeni repozitorij
git push student lab01-start
```

> **Napomena:** Naredba `git remote add` dodaje novi udaljeni repozitorij bez izmjene postojećeg (`origin`). Naredba `git config` bez zastavice `--global` mijenja konfiguraciju isključivo za trenutni repozitorij.

---

## 4. Korisne dijagnostičke naredbe

| Naredba | Opis |
|---|---|
| `git remote -v` | Prikaz svih konfiguriranih udaljenih repozitorija |
| `git config --local --list` | Prikaz lokalne konfiguracije repozitorija |
| `git status` | Prikaz trenutnog stanja radnog stabla i indeksa |
| `git log --oneline` | Sažeti prikaz povijesti zapisa promjena |
