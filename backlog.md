# Fejlesztési Backlog — Kiadáskövető (Laravel + MySQL + Chart.js)

Ez a dokumentum a [PRD.md](./PRD.md) alapján készült fejlesztési terv és feladatlista. A feladatok függőségi sorrendben, két fő fázisra (és azon belül Epic-ekre) bontva követik a megvalósítást.

## Jelmagyarázat
* **Állapot:** `[ ]` Teendő · `[/]` Folyamatban · `[x]` Kész
* **Prioritás:** `P0` Kritikus (alapfeltétel / blokkoló) · `P1` Magas (MVP funkció) · `P2` Közepes (dokumentáció / finomhangolás)

---

## 0. Előzetes technikai döntések (Lezárva)

| Téma | Kiválasztott megoldás | Megjegyzés | Döntés |
| :--- | :--- | :--- | :--- |
| **Frontend stack** | **React + Tailwind CSS (Inertia.js)** | Egy repón és egy Laravel `app` konténeren belüli React frontend session-alapú auth-tal, teljesen kompatibilis a PRD Docker sémájával. | `[x] Eldöntve` |
| **Teszt keretrendszer** | **Pest** | Tömör szintaxis, SQLite `:memory:` támogatás a CI-ban. | `[x] Eldöntve` |
| **Frontend assetek** | **Vite build (`npm run build` + `chart.js`)** | Lokális bundle Node/Vite segítségével; a `Dockerfile`-ba és a `ci.yml`-be bekerül az asset build lépés. | `[x] Eldöntve` |
| **Fejlesztői környezet** | **Docker alapú PHP/Composer + helyi Node (`v26.13.1`)** | A PHP 8.3 és a Composer parancsok Docker konténerből futnak (`Docker 29.9.3`), nincs szükség helyi PHP telepítésre. | `[x] Eldöntve` |
| **Pénznem & egység** | `BIGINT` legkisebb pénzegységben (`amount_minor`) | Pl. `125000` = `1250.00 Ft` (100-as osztó). **Soha nem `FLOAT`/`DOUBLE`!** | `[x] Rögzítve (PRD)` |

---

## Fejlesztési ütemterv (Áttekintő)

| Fázis | Fókuszterület | Epic-ek |
| :--- | :--- | :--- |
| **Fázis 1 (1. nap)** | Projekt alapozás, Auth, Adatbázis séma (`BIGINT`, kompozit index), Seeder, Tranzakció CRUD, SQL aggregációk és aggregációs tesztek | EPIC-1 – EPIC-4 |
| **Fázis 2 (2. nap)** | Dashboard & Chart.js grafikonok, Költségkeretek & figyelmeztetések, Scheduler (`expenses:process-recurring`), CSV Export/Import, Docker, CI, `EXPLAIN` & README | EPIC-5 – EPIC-9 |

---

## FÁZIS 1 — Alapok, Adatbázis, Tranzakció CRUD és SQL Aggregációk

### EPIC-1: Projekt inicializálás, Hitelesítés és Pénzkezelési alapok

- [x] **BL-01: Laravel projekt inicializálása és kódminőség-eszközök** (`P0` · `Fázis 1`)
  * **Előfeltétel:** Fázis 0 döntések lezárva (`[x]`)
  * **Feladat:**
    * Laravel (11.x / 12.x) projekt létrehozása Docker (`composer:2` / `php:8.3`) segítségével, `PRD.md`, `README.md` és `backlog.md` megőrzésével.
    * Inertia.js, React, Tailwind CSS, Vite és Pest csomagok beállítása.
    * `.env.example` ellenőrzése (jelszavak és kulcsok nélkül), `.gitignore` beállítása.
    * Laravel Pint és Pest konfigurálása (`phpunit.xml`-ben `DB_CONNECTION=sqlite` és `DB_DATABASE=:memory:`).
  * **Elfogadási kritérium:**
    * `php artisan test`, `vendor/bin/pint --test` és `npm run build` hiba nélkül lefut alap projekten.

- [x] **BL-02: Felhasználói hitelesítés és React/Inertia alap elrendezés (Layout)** (`P0` · `Fázis 1`)
  * **Előfeltétel:** `BL-01`
  * **Feladat:**
    * Belépés, regisztráció és kijelentkezés kiépítése (Laravel Breeze React/Inertia stack vagy Laravel React starter kit).
    * Közös React Layout és fő navigáció előkészítése: **Dashboard**, **Tranzakciók**, **Költségkeretek & Ismétlődő tételek**.
  * **Elfogadási kritérium:**
    * Nem hitelesített felhasználó a védett útvonalakról a login oldalra irányítódik.
    * A navigációs sávból minden főoldal elérhető.

- [x] **BL-03: Float-mentes pénzkezelő Value Object / Helper** (`P0` · `Fázis 1`)
  * **Előfeltétel:** `BL-01`
  * **Feladat:**
    * Központi helper vagy Value Object (pl. `App\Support\Money`) létrehozása:
      * Felhasználói input (`"1250.50"`, `"1250,50"`, `"1250"`) átalakítása `int` minor egységre string-aritmetikával (lebegőpontos kerekítési hiba elkerülése).
      * `amount_minor` (`int`) formázása megjelenítéshez (`125000` -> `1 250,00 Ft` / CSV-hez `1250.00`).
  * **Elfogadási kritérium:**
    * Unit teszt igazolja, hogy a konverzió során nincs `float` pontatlanság (pl. `19.99` -> `1999`, `0.1 + 0.2` típusú hibák kizárva).

---

### EPIC-2: Adatbázis séma, Modellek és Seed adatok

- [x] **BL-04: Adatbázis migrációk létrehozása** (`P0` · `Fázis 1`)
  * **Előfeltétel:** `BL-01`
  * **Feladat:** A PRD 3. fejezete alapján a 4 új tábla migrációjának megírása (a `users` mellé):
    1. `categories`: `id`, `user_id` (`nullable`, FK -> `users`), `name` (`VARCHAR(100)`), `type` (`income` | `expense`), `color` (`VARCHAR(7)`), `timestamps`.
    2. `transactions`: `id`, `user_id` (FK -> `users`, `cascadeOnDelete`), `category_id` (FK -> `categories`), `type` (`income` | `expense`), `amount_minor` (`unsignedBigInteger`), `date` (`DATE`, `NOT NULL`), `description` (`VARCHAR(255)`, `nullable`), `timestamps`, valamint **kompozit index**: `$table->index(['user_id', 'date'], 'idx_transactions_user_date')`.
    3. `budgets`: `id`, `user_id` (FK -> `users`, `cascadeOnDelete`), `category_id` (FK -> `categories`, `cascadeOnDelete`), `month` (`VARCHAR(7)`, pl. `2026-11`), `limit_minor` (`unsignedBigInteger`), `timestamps`, valamint **egyedi megszorítás**: `$table->unique(['user_id', 'category_id', 'month'])`.
    4. `recurring_transactions`: `id`, `user_id` (FK -> `users`, `cascadeOnDelete`), `category_id` (FK -> `categories`), `type` (`income` | `expense`), `amount_minor` (`unsignedBigInteger`), `description` (`VARCHAR(255)`), `day_of_month` (`unsignedTinyInteger` — `1..28`), `last_run_at` (`DATE`, `nullable`), `is_active` (`boolean`, default `true`), `timestamps`.
  * **Technikai megjegyzés:** Egyetlen oszlop se használjon `FLOAT`, `DOUBLE` vagy `DECIMAL` típust pénzösszeg tárolására.
  * **Elfogadási kritérium:**
    * `php artisan migrate:fresh` hiba nélkül lefut MySQL 8-on és SQLite-on is.
    * Az `idx_transactions_user_date` index és a `budgets` unique constraint jelen van a sémában.

- [x] **BL-05: Eloquent modellek, kapcsolatok és castok** (`P0` · `Fázis 1`)
  * **Előfeltétel:** `BL-04`
  * **Feladat:**
    * `Category`, `Transaction`, `Budget`, `RecurringTransaction` modellek létrehozása.
    * Kapcsolatok definiálása (`User` -> `hasMany`, `belongsTo` kapcsolatok).
    * Típus enum vagy konstansok (`income`, `expense`), dátum castok (`date`, `last_run_at` -> `date`), `amount_minor` / `limit_minor` -> `integer`, `is_active` -> `boolean`.
    * Query scope a felhasználóhoz kötött globális + saját kategóriákhoz (`Category::availableFor($user)`).
  * **Elfogadási kritérium:**
    * Minden modell kapcsolat és cast tisztán használható, a `fillable` mezők definiáltak.

- [x] **BL-06: `DatabaseSeeder` demo adatokkal** (`P1` · `Fázis 1`)
  * **Előfeltétel:** `BL-05`
  * **Feladat:**
    * Demo felhasználó létrehozása: `demo@expenses.test` / `password`.
    * Globális alap kategóriák (`user_id = null`) hex színkódokkal:
      * Bevétel: `Fizetés`
      * Kiadás: `Lakhatás`, `Élelmiszer`, `Közlekedés`, `Szórakozás`, `Rezsi`
    * 50–100 reális tranzakció generálása az elmúlt 6–12 hónapra elosztva (az aktuális hónapra is elegendő adattal).
    * 3 beállított költségkeret az aktuális hónapra, amelyek közül **legalább 1 túllépve van** (>100%), egy másik pedig figyelmeztető sávban (80–100%) vagy normál (<80%) állapotban van.
    * 2 ismétlődő tétel (pl. havi bérleti díj, streaming/internet előfizetés).
  * **Elfogadási kritérium:**
    * `php artisan migrate:fresh --seed` lefut, és belépés után azonnal láthatók a grafikonok, a több hónapos trend és a költségkeret-túllépési figyelmeztetés.

---

### EPIC-3: Jogosultságok és Tranzakció CRUD

- [x] **BL-07: Jogosultságkezelés (Policies & Scoping)** (`P0` · `Fázis 1`)
  * **Előfeltétel:** `BL-05`
  * **Feladat:**
    * Laravel Policy-k létrehozása `Transaction`, `Budget`, `RecurringTransaction` (és opcionálisan `Category`) modellekre.
    * Minden lekérdezés `user_id = auth()->id()` szűréssel fusson; más felhasználó rekordjának módosítása/törlése/megtekintése `403 Forbidden` választ adjon.
  * **Elfogadási kritérium:**
    * Policy teszt vagy feature teszt igazolja, hogy User A nem fér hozzá és nem módosíthatja User B tranzakcióit, kereteit vagy ismétlődő tételeit.

- [x] **BL-08: Tranzakciók lista oldal szűrőkkel és lapozással** (`P1` · `Fázis 1`)
  * **Előfeltétel:** `BL-02`, `BL-07`
  * **Feladat:**
    * Tranzakciók táblázatos megjelenítése (dátum, kategória színes jelvénnyel, típus, összeg formázva, megjegyzés, műveletek).
    * Szűrők: kezdő/záró dátum (`date_from`, `date_to`), kategória (`category_id`), típus (`income` / `expense`).
    * Lapozás (`paginate`) a szűrőparaméterek megőrzésével (`withQueryString()`).
    * "CSV Export" és "CSV Import" gombok helyének kialakítása a fejlécben (működésük az EPIC-8-ban készül el).
  * **Elfogadási kritérium:**
    * A szűrők kombinálva is pontos eredményt adnak, a lapozás megőrzi az aktív szűrőket.

- [x] **BL-09: Tranzakció létrehozása, szerkesztése és törlése** (`P1` · `Fázis 1`)
  * **Előfeltétel:** `BL-03`, `BL-08`
  * **Feladat:**
    * Gyors felviteli modal vagy űrlap, illetve szerkesztési és törlési művelet.
    * Validáció (`FormRequest` osztályok + Inertia hibamegjelenítés):
      * Kategória létezik és elérhető a felhasználónak (`user_id = null` vagy saját), valamint típusa megegyezik a tranzakció típusával.
      * Összeg pozitív, érvényes szám, legfeljebb 2 tizedesjeggyel.
      * Dátum érvényes, megjegyzés max. 255 karakter.
    * Az összeg mentése `amount_minor` mezőbe a `Money` segédosztállyal.
  * **Elfogadási kritérium:**
    * Új tranzakció felvitele, meglévő módosítása és törlése működik, hibás bemenetre érthető magyar hibaüzenet jelenik meg.

- [x] **BL-10: Saját kategóriák kezelése (Opcionális kiegészítés)** (`P2` · `Fázis 1`)
  * **Előfeltétel:** `BL-05`, `BL-07`
  * **Feladat:**
    * Felhasználói saját kategóriák felvétele/szerkesztése/törlése (név, típus, hex színkód).
    * Globális kategóriák (`user_id = null`) csak olvashatók legyenek a felhasználók számára.
    * Törlés védelme vagy kezelése, ha a kategóriához már tartozik tranzakció.
  * **Elfogadási kritérium:**
    * Saját kategória létrehozható és kiválasztható a tranzakcióknál, a globális kategóriák nem módosíthatók.

---

### EPIC-4: SQL Aggregáló lekérdezések és Fázis 1 Tesztek

- [x] **BL-11: Havi KPI és kategória szerinti SQL aggregáló service** (`P0` · `Fázis 1`)
  * **Előfeltétel:** `BL-05`
  * **Feladat:**
    * Dedikált query/service osztály (pl. `App\Services\ExpenseAnalyticsService`) létrehozása.
    * **Havi KPI:** adott `user_id` és hónap (`BETWEEN month_start AND month_end`) összes bevétele, összes kiadása és nettó egyenlege (`income - expense`) `BIGINT` pontossággal.
    * **Havi kategória bontás:** `GROUP BY category_id` és `SUM(amount_minor)` szűréssel (`WHERE user_id = ? AND date BETWEEN ? AND ?` — kifejezetten az `idx_transactions_user_date` indexre támaszkodva!).
  * **Technikai megjegyzés:** Ne használjunk `WHERE YEAR(date) = ... AND MONTH(date) = ...` formulát, mert az megkerüli a `(user_id, date)` B-Tree indexet! Mindig `BETWEEN` / tartomány szűrés (`>=` és `<=`) kell.
  * **Elfogadási kritérium:**
    * Az aggregáció közvetlenül az adatbázisban történik (`SUM`, `GROUP BY`), PHP-ban nincs teljes tábla-bejárásos összegzés.

- [x] **BL-12: Éves (12 hónapos) bevétel vs. kiadás trend lekérdezés** (`P0` · `Fázis 1`)
  * **Előfeltétel:** `BL-11`
  * **Feladat:**
    * Az elmúlt 12 hónap havi bontású bevétel és kiadás összesítése a kiválasztott végdátumhoz/hónaphoz viszonyítva (`BETWEEN` tartomány-szűréssel).
    * Hiányzó (üres) hónapok feltöltése `0` értékkel a teljes 12 hónapos idősorhoz.
  * **Technikai megjegyzés:** MySQL-ben `DATE_FORMAT(date, '%Y-%m')`, míg a CI-ban futó SQLite `:memory:` alatt `strftime('%Y-%m', date)` működik. A lekérdezésben `DB::getDriverName()` alapján biztosítani kell mindkét motor kompatibilitását.
  * **Elfogadási kritérium:**
    * A lekérdezés MySQL 8-on és SQLite `:memory:`-ban is azonos szerkezetű, 12 hónapos adatsort ad vissza.

- [x] **BL-13: Aggregációs és Jogosultsági tesztek (Kritikus)** (`P0` · `Fázis 1`)
  * **Előfeltétel:** `BL-07`, `BL-11`, `BL-12`
  * **Feladat:**
    * Teszt a havi kategória `SUM` pontosságára (egész számú fillér tárolás, kerekítési hiba nélküli összeadás).
    * Teszt a hónaphatárokra (előző/következő hónap tételei nem kerülnek bele).
    * Teszt a felhasználói izolációra (más user tételei nem számítanak bele).
    * Teszt a 12 hónapos trend lekérdezésre (üres hónapok 0-val, bevétel/kiadás szétválasztása).
  * **Elfogadási kritérium:**
    * Minden Fázis 1-es teszt zöld `php artisan test` futtatáskor.

---

## FÁZIS 2 — Grafikonok, Költségkeretek, Automatizálás, CSV és DevOps

### EPIC-5: Dashboard és Chart.js Vizualizáció

- [x] **BL-14: Dashboard felépítése (Hónap választó + 3 KPI kártya)** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-11`
  * **Feladat:**
    * Dashboard nézet/komponens létrehozása.
    * Hónap választó (előző/következő hónap léptető gombok + közvetlen `YYYY-MM` választó).
    * 3 KPI kártya az aktuálisan kiválasztott hónapra: **Havi bevétel**, **Havi kiadás**, **Nettó egyenleg**.
  * **Elfogadási kritérium:**
    * Hónapváltáskor a KPI kártyák, a költségkeret sávok és a grafikonok dinamikusan frissülnek.

- [x] **BL-15: Chart.js grafikonok integrálása (React + Vite)** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-12`, `BL-14`
  * **Feladat:**
    * `chart.js` (és opcionálisan `react-chartjs-2` vagy saját `useRef`/`useEffect` React komponens) telepítése npm-ből és bekötése Vite-tal.
    * **Grafikon 1 — Havi kiadások kategóriánként:** Kör- vagy fánkdiagram (`doughnut` / `pie`), a kategóriák adatbázisban tárolt `color` hex kódjaival, tooltipben formázott összeggel és százalékkal. Üres hónap esetén informatív üres állapot.
    * **Grafikon 2 — Éves bevétel/kiadás trend:** Vonal- vagy oszlopdiagram (`bar` / `line`) az elmúlt 12 hónapra, külön sorozattal a bevételeknek és kiadásoknak.
  * **Elfogadási kritérium:**
    * Mindkét grafikon reszponzívan megjelenik a seedelt adatokkal, és hónapváltáskor tisztán újrarajzolódik (memóriaszivárgás és `Canvas is already in use` hiba nélkül).

---

### EPIC-6: Költségkeretek (Budgets) és Figyelmeztetések

- [x] **BL-16: Költségkeret-kiértékelő üzleti logika** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-11`
  * **Feladat:**
    * Service létrehozása (pl. `App\Services\BudgetStatusService`), amely adott felhasználóra és hónapra összeveti a `budgets` rekordokat az aktuális havi kategória-költéssel (`SUM(amount_minor)`).
    * Százalékos kihasználtság és státusz meghatározása a PRD alapján:
      * `< 80%`: `ok` (Zöld progress bar)
      * `80% – 100%`: `warning` (Sárga figyelmeztetés)
      * `> 100%`: `exceeded` (Piros figyelmeztetés: **„Költségkeret túllépve!”**)
  * **Elfogadási kritérium:**
    * A határértékek pontosan működnek (pl. 79.9% -> zöld, 80.0% -> sárga, 100.0% -> sárga, 100.1% -> piros).

- [x] **BL-17: Költségkeretek kezelő oldal és Dashboard widget** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-14`, `BL-16`
  * **Feladat:**
    * Költségkeretek listázása, új havi limit létrehozása, meglévő szerkesztése és törlése a **Költségkeretek & Ismétlődő tételek** oldalon.
    * `UNIQUE(user_id, category_id, month)` ütközés kezelése validációs üzenettel (vagy meglévő frissítésének lehetőségével).
    * Költségkeret állapotjelző progress barok megjelenítése a Dashboardon a túllépési figyelmeztetésekkel.
  * **Elfogadási kritérium:**
    * A felhasználó be tud állítani havi keretet kiadás típusú kategóriákra, és a Dashboardon azonnal látszik a zöld/sárga/piros visszajelzés.

- [x] **BL-18: Költségkeret tesztek** (`P0` · `Fázis 2`)
  * **Előfeltétel:** `BL-16`
  * **Feladat:**
    * Teszt a `< 80%`, `80%–100%` és `> 100%` állapotokra és az alert flagekre.
    * Teszt a duplikált `(user_id, category_id, month)` rögzítés elutasítására/kezelésére.
    * Teszt arra, hogy másik hónap vagy másik felhasználó költése nem számít bele az aktuális keretbe.
  * **Elfogadási kritérium:**
    * Minden költségkeret teszt hibátlanul lefut.

---

### EPIC-7: Ismétlődő tételek és Laravel Scheduler

- [x] **BL-19: `expenses:process-recurring` Artisan parancs és Scheduler** (`P0` · `Fázis 2`)
  * **Előfeltétel:** `BL-05`
  * **Feladat:**
    * `App\Console\Commands\ProcessRecurringTransactions` parancs létrehozása `expenses:process-recurring` aláírással.
    * Lekérdezi az aktív (`is_active = true`) rekordokat, ahol `day_of_month == ma` ÉS (`last_run_at IS NULL` vagy `last_run_at` korábbi hónapban volt, mint az aktuális hónap).
    * Rekordonként `DB::transaction`-ban létrehozza a megfelelő `Transaction` rekordot (mai dátummal) és frissíti a `last_run_at` mezőt a mai dátumra (idempotencia!).
    * Napi ütemezés regisztrálása (`routes/console.php` vagy `Console\Kernel`): `Schedule::command('expenses:process-recurring')->daily()`.
  * **Elfogadási kritérium:**
    * A parancs manuális futtatása létrehozza az esedékes tranzakciókat, és aznapi második futtatáskor nem hoz létre duplikátumot.

- [x] **BL-20: Ismétlődő tételek kezelő felület** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-17`
  * **Feladat:**
    * A **Költségkeretek & Ismétlődő tételek** oldalon az ismétlődő tételek listázása, létrehozása, szerkesztése, törlése és aktív/inaktív (`is_active`) állapotának kapcsolása.
    * Validáció: `day_of_month` egész szám `1` és `28` között, pozitív összeg, érvényes kategória és típus.
  * **Elfogadási kritérium:**
    * Fix havi tételek (pl. albérlet, előfizetés) felvehetők, szüneteltethetők és törölhetők.

- [x] **BL-21: Scheduler / Artisan parancs tesztek (Idempotencia)** (`P0` · `Fázis 2`)
  * **Előfeltétel:** `BL-19`
  * **Feladat:**
    * `Carbon::setTestNow()` használatával tesztelés:
      * A megfelelő napon az aktív tétel létrehoz egy `Transaction`-t és beállítja a `last_run_at`-ot.
      * A parancs ismételt futtatása ugyanabban a hónapban NEM hoz létre duplikált tranzakciót.
      * Következő hónap azonos napján újra lefut.
      * Inaktív (`is_active = false`) vagy másik napra (`day_of_month != ma`) szóló tételek nem futnak le.
  * **Elfogadási kritérium:**
    * Az idempotencia és a dátum/státusz szűrés minden ága teszttel fedett és zöld.

---

### EPIC-8: CSV Export és Import

- [x] **BL-22: CSV Export (Streamed Download)** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-08`
  * **Feladat:**
    * `response()->streamDownload()` alapú CSV export implementálása a Tranzakciók oldalon aktív szűrők (dátumtartomány, kategória, típus) alapján.
    * Fejléc pontosan a PRD szerint: `date,type,category,amount,description`.
    * `amount` formázása a `amount_minor` értékből (pl. `1250.00`), megfelelő UTF-8 kezelés és CSV formula-injection védelem (`=`, `+`, `-`, `@` prefixek escape-elése).
  * **Elfogadási kritérium:**
    * A "CSV Export" gomb letölt egy érvényes `.csv` fájlt, amely csak a felhasználó szűrt tételeit tartalmazza.

- [x] **BL-23: CSV Import (Soronkénti validáció + DB tranzakció)** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-08`, `BL-03`
  * **Feladat:**
    * `.csv` fájl feltöltése (MIME/méret validációval) és feldolgozása.
    * Elvárt oszlopok: `date,type,category,amount,description`.
    * Soronkénti validáció (dátum formátum `YYYY-MM-DD`, típus `income`|`expense`, kategória név feloldása a felhasználó elérhető kategóriáiból és típus-egyezés ellenőrzése, pozitív összeg float-mentes konverzióval).
    * Mentés `DB::transaction()` blokkban: ha bármelyik sor hibás, a tranzakció görgessen vissza, és a felhasználó kapjon érthető, sorszámmal ellátott hibaüzenet-listát.
  * **Elfogadási kritérium:**
    * Érvényes CSV minden sora mentésre kerül; hibás sor esetén egyetlen félkész rekord sem marad az adatbázisban, és pontos visszajelzés jelenik meg.

- [x] **BL-24: CSV Export és Import tesztek** (`P0` · `Fázis 2`)
  * **Előfeltétel:** `BL-22`, `BL-23`
  * **Feladat:**
    * Export teszt: státuszkód (`200`), headerök, szűrő hatása és a sorok tartalmának ellenőrzése.
    * Import teszt: minta `.csv` sikeres importálása (`UploadedFile::fake()->createWithContent(...)`) és az adatbázisban létrejött `amount_minor` értékek ellenőrzése.
    * Hibás CSV teszt: hibás dátum/kategória/összeg esetén validációs hiba és teljes rollback (`assertDatabaseCount`).
  * **Elfogadási kritérium:**
    * Minden CSV teszt zöld.

---

### EPIC-9: Docker, CI/CD, SQL Optimalizálás Audit és Dokumentáció

- [x] **BL-25: `Dockerfile` és `docker-compose.yml` összeállítása** (`P0` · `Fázis 2`)
  * **Előfeltétel:** `BL-01` (véglegesítve minden dependency és asset build után)
  * **Feladat:**
    * Multi-stage `Dockerfile` létrehozása a PRD 7. fejezete alapján: Node stage (`npm ci && npm run build`) a Vite/React/Chart.js assetek lefordításához, majd `php:8.3-apache` (`pdo_mysql`, `zip`, `a2enmod rewrite`, Composer 2, `APACHE_DOCUMENT_ROOT=/var/www/html/public`, jogosultságok) a lefordított `public/build` bemásolásával.
    * `docker-compose.yml` létrehozása (`app` 8000:80 + `db` `mysql:8` healthcheckkel).
    * Ellenőrzés tiszta indítással: `docker compose up -d --build && docker compose exec app php artisan migrate --seed`.
  * **Elfogadási kritérium:**
    * Tiszta környezetben elindul a konténerpár, az alkalmazás elérhető a `http://localhost:8000` címen, és MySQL 8-cal működik.

- [x] **BL-26: GitHub Actions CI pipeline (`.github/workflows/ci.yml`)** (`P0` · `Fázis 2`)
  * **Előfeltétel:** `BL-01`, `BL-13`, `BL-18`, `BL-21`, `BL-24`
  * **Feladat:**
    * `.github/workflows/ci.yml` létrehozása a PRD 7. fejezete alapján (`push`, `pull_request` trigger, PHP 8.3 `pdo_sqlite`, Node setup + `npm ci && npm run build` a `@vite` manifesthez, `composer install`, `.env` & `key:generate`, `vendor/bin/pint --test`, `php artisan test`).
  * **Elfogadási kritérium:**
    * A `pint --test` és a teljes Pest tesztcsomag hiba nélkül, zölden lefut CI környezetben.

- [x] **BL-27: MySQL `EXPLAIN` elemzés és lekérdezés-ellenőrzés** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-06`, `BL-11`, `BL-25`
  * **Feladat:**
    * A futó MySQL 8 konténeren `EXPLAIN` / `EXPLAIN ANALYZE` futtatása a havi kategória-összesítő (`WHERE user_id = ? AND date BETWEEN ? AND ? GROUP BY category_id`) és az éves trend lekérdezésen.
    * Ellenőrizni, hogy a `key` oszlopban az `idx_transactions_user_date` index szerepel (nem full table scan).
    * A kimenet és a magyarázat elmentése a README-hez.
  * **Elfogadási kritérium:**
    * Dokumentált `EXPLAIN` eredmény bizonyítja a kompozit index használatát.

- [x] **BL-28: `README.md` véglegesítése** (`P1` · `Fázis 2`)
  * **Előfeltétel:** `BL-25`, `BL-26`, `BL-27`
  * **Feladat:** A PRD 9. fejezete alapján minden kötelező elem beillesztése a [README.md](./README.md) fájlba:
    1. Egy mondatos leírás + élő demó link (ha van) + GitHub Actions CI badge.
    2. Képernyőkép vagy GIF a grafikonos dashboardról.
    3. Tech stack összefoglaló.
    4. Indítás lépései (`docker compose up -d && docker compose exec app php artisan migrate --seed`).
    5. Fő útvonalak és demo belépési adatok (`demo@expenses.test` / `password`).
    6. Tesztek és kódformázó futtatása (`php artisan test`, `vendor/bin/pint --test`).
    7. **„Mit tanultam / SQL döntések”** fejezet: kompozit index `(user_id, date)` + `EXPLAIN` tapasztalatok, `BIGINT` minor unit tárolás `FLOAT` helyett, `expenses:process-recurring` idempotencia biztosítása.
  * **Elfogadási kritérium:**
    * A README minden fenti pontot tartalmaz, külső fejlesztő/interjúztató elsőre el tudja indítani vele a projektet.

- [x] **BL-29: Végső készre jelentés és Git higiénia** (`P0` · `Fázis 2`)
  * **Előfeltétel:** `BL-25` – `BL-28`
  * **Feladat:**
    * Ellenőrizni, hogy nem került jelszó, `.env` vagy privát kulcs a repóba.
    * Konvencionális commit üzenetek használata a fejlesztés teljes ideje alatt (`feat:`, `fix:`, `test:`, `docs:`, `ci:`, `chore:`).
    * Az alábbi ellenőrzőlista végigfuttatása.

---

## Készre jelentés ellenőrzőlista (Definition of Done — PRD 9.)

- [x] `docker compose up` tiszta gépen elindítja az alkalmazást és a MySQL adatbázist.
- [ ] A CI zöld (`vendor/bin/pint --test` + `php artisan test`), és a badge a `README.md` tetején van. *(Lokálisan mindkettő zöld, a GitHub Actions futás a push után indul el.)*
- [x] Van automata teszt az összesítésekre (`BIGINT` pontosság + izoláció), a budget túllépésre és a scheduler idempotenciájára, valamint a CSV import/exportra.
- [x] Nincs jelszó vagy kulcs a repóban (`.env.example` van, `.env` nincs commitolva).
- [x] Konvencionális commitok következetesen használva.
- [x] A seed adattal (`migrate --seed`) azonnal láthatók a Dashboard grafikonok és a költségkeret-figyelmeztetés.
