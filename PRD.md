# PRD: Kiadáskövető kategóriákkal és grafikonokkal (Laravel + MySQL + Chart.js)

## 1. Projekt áttekintés és cél
Egy pénzügyi nyilvántartó és költségkeret-kezelő alkalmazás, amely kifejezetten az **SQL, MySQL adatbázis-tervezési és lekérdezés-optimalizálási tudást** mutatja be. Kiemelt figyelmet kap a pontos pénzkezelés (egész számként / fillérben vagy legkisebb pénzegységben tárolás `float` helyett), a kompozit indexek használata `(user_id, date)`, az aggregáló lekérdezések (`GROUP BY`, `SUM`), a Laravel Scheduler ismétlődő tételekhez, valamint a CSV import/export.

---

## 2. Technológiai stack és könyvtárszerkezet
* **Backend:** PHP 8.3, aktuális Laravel (11.x / 12.x), MySQL 8
* **Frontend:** Blade + Livewire (gyors fejlesztés) VAGY React + Tailwind CSS
* **Grafikonok:** Chart.js (havi kategória megoszlás + éves trend)
* **Kódminőség & Teszt:** Pest vagy PHPUnit (SQLite `:memory:` CI-hoz), Laravel Pint
* **DevOps:** Docker (PHP 8.3 Apache), Docker Compose, GitHub Actions (CI)

---

## 3. Adatbázis séma és lekérdezés-optimalizálás

### Kritikus adatbázis-tervezési szabályok
1. **Pénzösszeg tárolása:** SOHA ne használj `FLOAT` vagy `DOUBLE` típust! Tárold az összegeket **`BIGINT` (egész szám, pl. fillér / cent)** formátumban (pl. `125000` = `1250.00 Ft`), és csak a megjelenítéskor oszd el 100-zal (vagy használj Value Object / Accessor-t).
2. **Kompozit index:** A `transactions` táblán kötelező létrehozni egy összetett indexet a `(user_id, date)` oszlopokra (`$table->index(['user_id', 'date']);`), mert minden havi és éves összesítő felhasználóra és dátumtartományra szűr.

### Táblák és migrációk
1. **`users`**: Standard Laravel user tábla.
2. **`categories`**:
   * `id`, `user_id` (FK -> `users`, nullable globális alapértelmezett kategóriákhoz)
   * `name` (VARCHAR(100))
   * `type` (enum/string: `income`, `expense`)
   * `color` (VARCHAR(7) — hex színkód a grafikonhoz, pl. `#ef4444`)
3. **`transactions`**:
   * `id`, `user_id` (FK -> `users`, cascadeOnDelete)
   * `category_id` (FK -> `categories`)
   * `type` (enum/string: `income`, `expense`)
   * `amount_minor` (BIGINT, UNSIGNED — összeg fillérben/centben)
   * `date` (DATE, NOT NULL)
   * `description` (VARCHAR(255), nullable)
   * `timestamps`
   * **Index:** `INDEX idx_transactions_user_date (user_id, date)`
4. **`budgets`** (Havi költségkeret kategóriánként):
   * `id`, `user_id` (FK -> `users`, cascadeOnDelete)
   * `category_id` (FK -> `categories`, cascadeOnDelete)
   * `month` (VARCHAR(7) — pl. `2026-11`)
   * `limit_minor` (BIGINT, UNSIGNED)
   * **Unique constraint:** `UNIQUE(user_id, category_id, month)`
5. **`recurring_transactions`** (Ismétlődő tételek):
   * `id`, `user_id` (FK), `category_id` (FK)
   * `type` (`income` / `expense`)
   * `amount_minor` (BIGINT, UNSIGNED)
   * `description` (VARCHAR(255))
   * `day_of_month` (TINYINT — 1..28)
   * `last_run_at` (DATE, nullable)
   * `is_active` (BOOLEAN, default: `true`)

### Seed adatok (`DatabaseSeeder`)
* 1 demo felhasználó (`demo@expenses.test` / `password`).
* Alap kategóriák: Fizetés (bevétel), Lakhatás, Élelmiszer, Közlekedés, Szórakozás, Rezsi (kiadások).
* Az elmúlt 6–12 hónapra kiterjedő 50–100 reális tranzakció, hogy az éves trend grafikon és a havi összesítők azonnal működjenek.
* 3 beállított költségkeret (egyik legyen túllépve, hogy a figyelmeztetés látszódjon) és 2 ismétlődő tétel (pl. havi bérleti díj).

---

## 4. Funkcionális követelmények és üzleti szabályok

### 4.1. Bevételek és kiadások kezelése (CRUD)
* Tranzakció felvitele, szerkesztése, törlése (kategória, típus, összeg, dátum, megjegyzés).
* Szűrés dátumtartományra, kategóriára és típusra, lapozással.
* Jogosultság: minden felhasználó kizárólag a saját tranzakcióit, kereteit és ismétlődő tételeit láthatja/módosíthatja.

### 4.2. Összesítések és grafikonok (SQL aggregációk)
* **Havi összesítő kategóriánként:** SQL `GROUP BY category_id` és `SUM(amount_minor)` az adott hónapra (`WHERE user_id = ? AND date BETWEEN ? AND ?`). Megjelenítés kör- vagy fánkdiagramon (Chart.js).
* **Éves trend:** Havi bontású bevétel vs. kiadás összehasonlítás az elmúlt 12 hónapra (`DATE_FORMAT(date, '%Y-%m')` MySQL-ben / kompatibilis aggregáció). Megjelenítés vonal- vagy oszlopdiagramon (Chart.js).
* **Egyenleg kártyák:** Havi összes bevétel, havi összes kiadás, nettó egyenleg.

### 4.3. Költségkeret (Budget) és figyelmeztetés
* Kategóriánkénti havi limit beállítása.
* A rendszer összehasonlítja a kategória aktuális havi költését a `limit_minor` értékkel:
  * `< 80%`: Zöld progress bar.
  * `80% - 100%`: Sárga figyelmeztetés.
  * `> 100%`: Piros figyelmeztetés ("Költségkeret túllépve!").

### 4.4. CSV Export és Import
* **CSV Export:** A szűrt (vagy havi) tranzakciók letöltése `.csv` fájlként (streamed response `response()->streamDownload()` nagy adatmennyiséghez). Oszlopok: `date,type,category,amount,description`.
* **CSV Import:** `.csv` fájl feltöltése, soronkénti validációval, tranzakcióban (`DB::transaction`) mentve. Hibás soroknál érthető visszajelzés.

### 4.5. Ismétlődő tételek (Laravel Scheduler)
* Egy egyedi Artisan parancs: `php artisan expenses:process-recurring`.
* Megkeresi az aktív `recurring_transactions` rekordokat, ahol `day_of_month == ma` és a mai hónapban még nem futott (`last_run_at` null vagy korábbi hónap).
* Létrehozza a megfelelő `Transaction` rekordot és frissíti a `last_run_at` mezőt.
* Beütemezve a Laravel Schedulerben napi futtatásra (`Schedule::command('expenses:process-recurring')->daily()`).

---

## 5. Felhasználói felület (Blade + Livewire vagy React)
1. **Dashboard:**
   * Hónap választó (előző/következő hónap).
   * 3 KPI kártya (Bevétel, Kiadás, Egyenleg).
   * Költségkeret állapotjelző sávok túllépés figyelmeztetéssel.
   * Chart.js grafikonok: Havi kiadások kategóriánként + Éves bevétel/kiadás trend.
2. **Tranzakciók oldal:** Táblázat szűrőkkel, gyors felvitel modal/űrlap, "CSV Export" és "CSV Import" gombok.
3. **Költségkeretek & Ismétlődő tételek oldal:** Havi limitek beállítása, havi fix tételek (pl. albérlet, előfizetések) kezelése.

---

## 6. Tesztelési követelmények (Pest / PHPUnit)
* **Összesítő lekérdezések tesztelése (kritikus):**
  * Havi kategória szerinti `SUM` pontossága (kerekítési hiba nélkül, egész számú tárolással).
  * Csak az adott felhasználó és az adott hónap tételeit számolja bele.
* **Költségkeret teszt:** Túllépés helyes detektálása (százalékos számítás és alert flag).
* **Scheduler / Command teszt:** `artisan('expenses:process-recurring')` létrehozza a tételt a megfelelő napon, és ismételt futtatáskor NEM duplikálja azt (idempotencia).
* **CSV Export & Import teszt:** Letölthető CSV tartalmának ellenőrzése és minta CSV sikeres importálása.

---

## 7. DevOps, Docker és CI/CD

### `Dockerfile`
```dockerfile
FROM php:8.3-apache
RUN apt-get update && apt-get install -y libzip-dev unzip git \
    && docker-php-ext-install pdo_mysql zip \
    && a2enmod rewrite
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache
```

### `docker-compose.yml`
```yaml
services:
  app:
    build: .
    ports:
      - "8000:80"
    env_file: .env
    depends_on:
      db:
        condition: service_healthy

  db:
    image: mysql:8
    environment:
      MYSQL_DATABASE: expenses
      MYSQL_USER: app
      MYSQL_PASSWORD: app
      MYSQL_ROOT_PASSWORD: root
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "localhost"]
      interval: 5s
      retries: 10
```
*(Első indítás után: `docker compose exec app php artisan migrate --seed`.)*

### `.github/workflows/ci.yml`
```yaml
name: CI
on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: pdo_sqlite
          coverage: none
      - run: composer install --no-interaction --prefer-dist
      - run: cp .env.example .env && php artisan key:generate
      - run: vendor/bin/pint --test
      - run: php artisan test
```

---

## 8. Megvalósítási ütemterv (Antigravity fázisok)
1. **Fázis 1 (1. nap):** Adatbázis migrációk (`BIGINT` összegek, `(user_id, date)` index), modellek, seeder, tranzakció CRUD, havi/éves összesítő lekérdezések (`GROUP BY`, `SUM`), tesztek az összesítésekre.
2. **Fázis 2 (2. nap):** Chart.js grafikonok, költségkeret-logika és figyelmeztetések, `expenses:process-recurring` Artisan parancs + Scheduler, CSV export/import, Docker, CI, README.

---

## 9. README sablon, Ellenőrzőlista és Interjú fókuszpontok

### README kötelező elemei
1. Egy mondatos leírás + élő demó link + CI badge.
2. Képernyőkép vagy GIF a grafikonos dashboardról.
3. Tech stack.
4. Indítás (`docker compose up -d && docker compose exec app php artisan migrate --seed`).
5. Fő útvonalak / demo belépési adatok.
6. Tesztek futtatása (`php artisan test`).
7. **Mit tanultam / SQL döntések:** Miért raktam kompozit indexet a `(user_id, date)` oszlopokra és mit mutatott az `EXPLAIN`, miért tárolom a pénzösszeget egész számként (`BIGINT` fillérben) `FLOAT` helyett, hogyan biztosítottam az ismétlődő tételek idempotenciáját.

### Készre jelentés ellenőrzőlista
- [ ] `docker compose up` tiszta gépen elindítja.
- [ ] A CI zöld (Pint + tesztek), és a badge a README tetején van.
- [ ] Vannak tesztek az összesítésekre, budget túllépésre és a scheduler idempotenciájára.
- [ ] Nincs jelszó vagy kulcs a repóban (`.env.example` van).
- [ ] Konvencionális commitok.
- [ ] A seed adattal azonnal láthatók a grafikonok és a költségkeret-figyelmeztetés.