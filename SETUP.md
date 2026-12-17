# MDMS: Local Setup (XAMPP + Windows)

Motorcycle Delivery Management System, Laravel 13 backend + Blade web UI.
This guide covers **Phase 1**: project setup, database and run instructions.

## 1. Requirements

| Tool | Version | Check |
|---|---|---|
| XAMPP (Apache + MySQL/MariaDB) | PHP 8.2+, MariaDB 10.4+ / MySQL 8 | XAMPP Control Panel |
| Composer | 2.x | `composer -V` |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, **`zip`**, **`intl`** | `php -m` |

In `C:\xampp\php\php.ini`, make sure these lines are **not** commented out (no leading `;`):

```ini
extension=zip
extension=intl
```

Restart Apache from the XAMPP Control Panel after editing `php.ini`.

## 2. Install

```powershell
cd "C:\xampp\htdocs\motorcycle app"
composer install
copy .env.example .env        # skip if .env already exists
php artisan key:generate
```

Edit `.env` if your MySQL root user has a password (`DB_PASSWORD=`), and set the
first admin's details (`MDMS_ADMIN_*`) **before** seeding.

## 3. Create the database

Start **MySQL** in the XAMPP Control Panel, then either:

- **phpMyAdmin** → http://localhost/phpmyadmin → *SQL* tab → paste `database/sql/00_create_database.sql` → *Go*, or
- **Terminal:**
  ```powershell
  C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS motorcycle_delivery_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  ```

Then build all tables and seed the reference data:

```powershell
php artisan migrate --seed
```

This creates the 19 MDMS tables from `motorcycle.sql` (with foreign keys, indexes and
CHECK constraints) plus Laravel's `sessions`, `cache`, `jobs` and `password_reset_tokens`,
then seeds the 4 default delivery fee rules and the first admin account.

> **Do not import `motorcycle.sql` directly.** It is the design reference; migrations are
> the source of truth. Importing both would fail with "table already exists".

Reset everything (deletes all data): `php artisan migrate:fresh --seed`

## 4. Run

### Option A: Laravel dev server (simplest)

```powershell
php artisan serve
```

Open http://127.0.0.1:8000

### Option B: XAMPP Apache

Works out of the box (mod_rewrite is enabled in XAMPP):
http://localhost/motorcycle%20app/public/

For a clean URL, add a virtual host:

1. `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:
   ```apache
   <VirtualHost *:80>
       ServerName mdms.test
       DocumentRoot "C:/xampp/htdocs/motorcycle app/public"
       <Directory "C:/xampp/htdocs/motorcycle app/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
2. As Administrator, add `127.0.0.1  mdms.test` to `C:\Windows\System32\drivers\etc\hosts`.
3. Set `APP_URL=http://mdms.test` in `.env`, restart Apache, and open http://mdms.test

Always point Apache at the **`public/`** folder, never the project root, so `.env` and source files are not web-accessible.

## 5. Verify

The home page has a **System status** panel showing the database connection, whether all MDMS
tables exist, and the integration status. The **Delivery pricing** table is read live from
`delivery_fee_rules`.

```powershell
php artisan migrate:status      # all migrations "Ran"
php artisan test                # test suite
```

## 6. Environment variables

| Variable | Required | Default / fallback |
|---|---|---|
| `DB_*` | yes | XAMPP defaults: `root`, no password, `motorcycle_delivery_db` |
| `MDMS_ADMIN_*` | for seeding | `+252900000000` / `ChangeMe@2026`, **change it** |
| `GOOGLE_MAPS_API_KEY` | no | Empty → coordinates + OpenStreetMap links instead of embedded maps |
| `SMS_DRIVER` | no | `log` → SMS written to `storage/logs/laravel.log` |
| `MDMS_MOCK_PAYMENTS` | no | `false`; set `true` only for local payment-flow testing. The mock never transfers real money and is blocked outside local/testing |
| `EVC_PLUS_*`, `EDAHAB_*`, `GOLIS_*` | no | Automatic provider payments remain disabled until official credentials and integration are configured |
| `MDMS_DEFAULT_LAT/LNG` | no | Bosaso city centre (11.2842, 49.1816) |
| `MDMS_MAX_DELIVERY_KM` | no | `25`; deliveries beyond this radius are rejected |
| `MDMS_CURRENCY` | no | `USD` |

## 7. Troubleshooting

| Problem | Fix |
|---|---|
| `could not find driver` | Enable `extension=pdo_mysql` in `php.ini` |
| `SQLSTATE[HY000] [2002]` | MySQL is not running; start it in XAMPP |
| `Unknown database 'motorcycle_delivery_db'` | Run step 3 |
| Composer: "zip extension and unzip/7z commands are both missing" | Enable `extension=zip` |
| Composer: "Failed to open stream: Permission denied" on `tmp-*.zip` | Antivirus is locking downloads; rerun `composer install` (finished packages are kept) |
| 404 on every page under Apache | Point Apache at `public/` and use `AllowOverride All` |
| CSS/icons missing | Bootstrap, Bootstrap Icons and Poppins load from CDNs, so you need an internet connection |

## 8. REST API

The versioned API is available at `http://127.0.0.1:8000/api/v1`.

Key endpoints:

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/auth/register` | Register customer, driver or merchant |
| POST | `/auth/login` | Return a Sanctum bearer token |
| POST | `/auth/logout` | Revoke the current token |
| GET | `/auth/me` | Return the signed-in profile |
| GET | `/catalog/merchants` | List approved merchants |
| GET | `/customer/orders` | List the customer's orders |
| POST | `/customer/orders/delivery-request` | Create a parcel or personal-pickup order |
| GET | `/customer/orders/{order}/tracking` | Return live tracking data |
| GET | `/driver/deliveries` | List the driver's deliveries |
| POST | `/driver/location` | Publish a GPS position |
| PATCH | `/driver/deliveries/{delivery}/{action}` | Advance or reject a delivery |
| GET | `/merchant/orders` | List merchant orders |
| PATCH | `/merchant/orders/{order}/{action}` | Confirm, prepare, ready or reject an order |

Send `Authorization: Bearer <token>` and `Accept: application/json` on protected endpoints.

## 9. Flutter mobile app

The mobile source is in [mobile/](mobile/).

```powershell
cd "C:\xampp\htdocs\motorcycle app"
php artisan serve

cd mobile
flutter pub get
flutter run
```

Edit `mobile/lib/config.dart` for the API host:

- Android emulator: `http://10.0.2.2:8000/api/v1`
- iOS simulator: `http://127.0.0.1:8000/api/v1`
- Physical phone: `http://<computer-lan-ip>:8000/api/v1`

Use HTTPS and a real app signing configuration before production deployment.
