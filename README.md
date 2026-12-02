# Kiadáskövető (Laravel + MySQL + Chart.js)

[![CI](https://github.com/Laczko77/kiadas/actions/workflows/ci.yml/badge.svg)](https://github.com/Laczko77/kiadas/actions/workflows/ci.yml)

Személyes pénzügyi nyilvántartó, havi költségkeret-figyelő és automatizált ismétlődő tétel-kezelő webalkalmazás pontos, `BIGINT`-alapú pénzkezeléssel, kompozit SQL indexekre építő aggregációkkal és interaktív Chart.js vizualizációkkal.

---

## Dashboard áttekintés

A bejelentkezés utáni főoldal (`/dashboard`) egy adott hónapra fókuszálva mutatja:
- **Hónapválasztó:** előző/következő hónap léptetése vagy közvetlen `ÉÉÉÉ-HH` ugrás.
- **3 KPI kártya:** Havi bevétel, Havi kiadás (előző havi eltéréssel) és kiemelt Nettó egyenleg (megtakarítási rátával).
- **Havi költségkeretek:** kategória-szintű zöld (`< 80%`), sárga (`80%–100%`) és piros (`> 100%` — *„Költségkeret túllépve!”*) állapotjelzők.
- **Chart.js grafikonok:** 12 hónapos bevétel/kiadás trend (oszlop- és vonaldiagram-váltóval, kattintható hónapokkal) és havi kiadások kategóriánként (fánkdiagram az adatbázis hex színeivel és részletező listával).

*(Képernyőkép vagy GIF beillesztéséhez másold a képet pl. `docs/dashboard.png` néven a repóba, és hivatkozd itt.)*

---

## Tech stack

- **Backend:** PHP 8.3, Laravel 13, MySQL 8 (CI-ban SQLite `:memory:`)
- **Frontend:** React 19, Inertia.js, Tailwind CSS v4, Chart.js 4, Vite 8
- **Kódminőség & Tesztelés:** Pest 4, Laravel Pint
- **DevOps:** Multi-stage Docker (`node:22-alpine` + `php:8.3-apache`), Docker Compose, GitHub Actions

---

## Indítás Dockerrel (ajánlott)

A projekt tiszta gépen két konténerrel (`app` + `db` MySQL 8) indítható:

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --seed
```

> Az indító szkript (`docker/entrypoint.sh`) automatikusan létrehozza az `.env` fájlt és az `APP_KEY`-t, ha még nem léteznek, így az alkalmazás az első indítás után azonnal használható.

Ezután nyisd meg böngészőben: **http://localhost:8000**

Leállítás:

```bash
docker compose down
```

---

## Demo belépési adatok és fő útvonalak

A `--seed` parancs létrehoz egy demo felhasználót 12 havi reális tranzakcióval, 3 költségkerettel (köztük túllépett és figyelmeztető állapotúval) és 2 ismétlődő tétellel:

- **E-mail:** `demo@expenses.test`
- **Jelszó:** `password`

### Fő útvonalak

| Útvonal | Leírás |
| :--- | :--- |
| `/login`, `/register` | Hitelesítés és regisztráció |
| `/dashboard` | Havi KPI-k, költségkeret-figyelő, Chart.js grafikonok és legutóbbi tételek |
| `/transactions` | Szűrhető, lapozható tranzakciólista, CRUD és saját kategóriák kezelése |
| `/transactions/export` | Aktív szűrők szerinti streamed `.csv` letöltés formula-injection védelemmel |
| `/transactions/import` | Soronként validált, atomi (`DB::transaction`) `.csv` import |
| `/budgets` | Havi költségkeretek és automatikusan ismétlődő tételek kezelése |

---

## Tesztek, kódformázás és Scheduler futtatása

```bash
# Pest tesztcsomag (SQLite :memory:)
php artisan test

# Laravel Pint kódstílus-ellenőrzés
vendor/bin/pint --test

# Frontend production assetek fordítása
npm run build

# Esedékes ismétlődő tételek manuális feldolgozása
php artisan expenses:process-recurring
```

*(Ha a gépen csak Docker érhető el PHP-hez, a `docker compose exec app php artisan test` vagy a fejlesztői PHP konténer használható.)*

---

## Mit tanultam / SQL és architektúra döntések

### 1. Kompozit index `(user_id, date)` és MySQL 8 `EXPLAIN` elemzés

A `transactions` táblán létrehozott kompozit B-Tree index:

```php
$table->index(['user_id', 'date'], 'idx_transactions_user_date');
```

Minden összesítő lekérdezés (`ExpenseAnalyticsService`, `BudgetStatusService`) szándékosan **`WHERE user_id = ? AND date BETWEEN ? AND ?`** tartományszűrést használ `YEAR(date) = ... AND MONTH(date) = ...` függvényhívások helyett, hogy a MySQL B-Tree indexét ki lehessen használni.

**Valós MySQL 8 `EXPLAIN` és `EXPLAIN ANALYZE` eredmény (85 seedelt rekord mellett):**

1. **Havi kategória-összesítő (`BETWEEN '2026-12-01' AND '2026-12-31'`):**

```text
+----+-------------+--------------+--------+-----------------------------------------------------------------+----------------------------+---------+------------------------------+------+----------+-----------------------------------------------------------+
| id | select_type | table        | type   | possible_keys                                                   | key                        | key_len | ref                          | rows | filtered | Extra                                                     |
+----+-------------+--------------+--------+-----------------------------------------------------------------+----------------------------+---------+------------------------------+------+----------+-----------------------------------------------------------+
|  1 | SIMPLE      | transactions | range  | transactions_category_id_foreign,idx_transactions_user_date     | idx_transactions_user_date | 11      | NULL                         |    8 |    10.00 | Using index condition; Using where; Using temporary; ...  |
|  1 | SIMPLE      | categories   | eq_ref | PRIMARY                                                         | PRIMARY                    | 8       | expenses.transactions.cat... |    1 |   100.00 | NULL                                                      |
+----+-------------+--------------+--------+-----------------------------------------------------------------+----------------------------+---------+------------------------------+------+----------+-----------------------------------------------------------+
```

`EXPLAIN ANALYZE` részlet:
```text
-> Index range scan on transactions using idx_transactions_user_date over (user_id = 1 AND '2026-12-01' <= date <= '2026-12-31'), with index condition: ((transactions.user_id = 1) and (transactions.`date` between '2026-12-01' and '2026-12-31'))  (cost=3.86 rows=8) (actual time=0.129..0.136 rows=8 loops=1)
```

- Látható, hogy a `key = idx_transactions_user_date` (`key_len = 11`: 8 bájt `BIGINT user_id` + 3 bájt `DATE date`) aktív, és csak a **8 érintett sort** olvassa ki.
- Összehasonlításképp ugyanaz a lekérdezés `YEAR(date) = 2026 AND MONTH(date) = 12` feltétellel `type = index` teljes index-bejárásra (`rows = 85`) esett vissza.
- **Éves 12 hónapos trend (`2026-01-01` – `2026-12-31`):** A 85 soros, egyfelhasználós seed adatbázison a költségalapú optimalizáló `ALL`-t választott (mert az összes rekord 100%-a az adott egyetlen user 12 hónapos ablakába esik, így 1 szekvenciális táblaolvasás olcsóbb), viszont a `possible_keys` oszlopban szerepel az `idx_transactions_user_date` — nagyobb, többfelhasználós adatbázisban automatikusan `range` index scan-re vált.

### 2. `BIGINT` minor unit tárolás `FLOAT` / `DOUBLE` helyett

- Minden pénzösszeg (`amount_minor`, `limit_minor`) előjel nélküli `BIGINT` oszlopban, a legkisebb pénzegységben (fillérben, 100-as szorzóval) tárolódik.
- A bemeneti stringek feldolgozása (`"1250.50"`, `"1250,50"`) és a megjelenítés formázása az `App\Support\Money` Value Objectben **tiszta string- és egészszám-aritmetikával** történik, kizárva az IEEE-754 lebegőpontos kerekítési hibákat (pl. `19.99` -> `1999`).
- A költségkeret-küszöbök (`< 80%`, `80%–100%`, `> 100%`) a `BudgetStatusService`-ben pontos egész számos keresztszorzással (`$spentMinor * 100 >= $limitMinor * 80`) értékelődnek ki.

### 3. `expenses:process-recurring` idempotencia biztosítása

- A `RecurringTransaction::dueOn($today)` scope csak az aktív (`is_active = true`), aznapi (`day_of_month = $today->day`) és az adott hónapban még nem futott (`last_run_at IS NULL OR last_run_at < $monthStart`) tételeket választja ki.
- A `ProcessRecurringTransactions` parancs és a Vercel Cron végpont (`GET /cron/process-recurring`) közös `RecurringTransactionProcessor` szolgáltatáson keresztül minden esedékes rekordot külön `DB::transaction()` blokkon belül, `lockForUpdate()` újraellenőrzéssel dolgoz fel: létrehozza a `Transaction` sort és ugyanabban a tranzakcióban frissíti a `last_run_at` dátumot. Ennek köszönhetően akár aznapi többszöri, akár párhuzamos futtatás esetén sem keletkezik duplikátum, és a `routes/console.php`-ban napi rendszerességgel (`daily()`), valamint a `vercel.json`-ban napi Vercel Cronként is ütemezve van.

---

## Élő éles környezet (Vercel + Neon PostgreSQL)

Az alkalmazás élesben fut Vercelen: **https://kiadaskoveto-two.vercel.app**

- **Serverless futtatás:** Vercel (`vercel-php@0.7.4`, PHP 8.3) **Frankfurt (`fra1`)** régióban, a Vite 8 által generált JS/CSS assetek pedig immutable (`max-age=31536000`) CDN cache-ből töltődnek (`vercel.json`, `api/index.php`).
- **Adatbázis:** Neon Serverless PostgreSQL (`aws-eu-central-1` Frankfurt) — a webes kérések poololt kapcsolaton (`DATABASE_URL`, PgBouncer kompatibilis `PDO::ATTR_EMULATE_PREPARES` beállítással), míg a migrációk direkt kapcsolaton (`DATABASE_URL_UNPOOLED` / `pgsql_direct`) futnak.
- **Gyors oldalváltás & session:** Titkosított cookie-alapú session (`SESSION_DRIVER=cookie`) DB-körök nélkül, kombinálva Inertia hover-prefetch-sel és idle JS chunk előtöltéssel.
- **Ismétlődő tételek ütemezése:** Napi Vercel Cron (`00:05 UTC`) hívja a `CRON_SECRET` Bearer tokennel védett `/cron/process-recurring` végpontot.

Távoli migráció vagy kézi újratelepítés szükség esetén:

```bash
# Séma frissítése a direkt (nem poololt) Neon kapcsolaton
php artisan migrate --database=pgsql_direct --force

# Éles telepítés Vercel CLI-vel
vercel --prod
```

---

## Mit tanultam ebből a projektből (egyszerűen összefoglalva)

1. **A szerver és az adatbázis legyen ugyanabban a régióban:** Az első Vercel telepítés után az oldalváltások kicsit „akadoztak”, mert a Vercel függvény az USA keleti partján (`iad1`) futott, miközben a Neon adatbázis Frankfurtban volt — így minden SQL lekérdezés átszelte az Atlanti-óceánt. Miután a Vercel régiót is Frankfurtba (`fra1`) tettem, drasztikusan csökkent a válaszidő.
2. **A serverless környezet másképp működik, mint egy saját szerver:** Vercelen a fájlrendszer csak olvasható (csak a `/tmp` írható), ezért a Laravel gyorsítótárait és a Blade fordított nézeteit `/tmp` alá kell irányítani, a naplózást `stderr`-re kell állítani, és a fájl/SQLite helyett külső adatbázist + cookie sessiont érdemes használni.
3. **Nem mindegy, milyen adatbázis-kapcsolatot használunk:** Serverless PHP-ban a normál kérésekhez a connection pooler (`-pooler`) a jó, hogy ne fogyjanak el a kapcsolatok, viszont adatbázis-migrációkhoz a közvetlen (direct) URL kell.
4. **A felesleges lekérdezések összevonása sokat számít:** A Dashboardon és a CSV exportnál is könnyű észrevétlenül duplikált vagy soronkénti (`N+1`) SQL lekérdezéseket csinálni. Egy-egy `LEFT JOIN` vagy összevont `SUM + COUNT` lekérdezés látványosan gyorsítja az oldalt.
5. **A gyorsaság fele jó UX-trükk:** Attól lesz igazán sima az oldalváltás, hogy az Inertia már akkor előtölti a következő oldalt, amikor az egér a menüpont fölé ér (`prefetch`), közben pedig minden adatmentés után automatikusan törli a régi cache-t, így sosem mutat elavult egyenleget.
