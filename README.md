# Asset Tracker

A PHP and MySQL application for tracking company equipment: who has what, who asked for it, and when it's due back. It has a web interface, a JSON API, and four roles.

| Role | Can do |
|---|---|
| Employee | Browse assets, request them, cancel own requests, confirm notices |
| HR | Also manage employees and broadcast notices |
| Manager | Also manage assets, approve and issue requests, see asset history |
| Admin | Everything, including departments, designations and all users |

## How a request moves

`Pending` → `Approved` or `Rejected` → `Issued` → `Returned`. Approving a request assigns the asset, so nobody else can be given it. Returning it makes it available again, and each step notifies the employee.

## Also included

- PDF, Excel and CSV exports, plus invoice and warranty PDFs
- Dashboard with assets by department and monthly activity
- Password reset by email, "remember me", and sign-in rate limiting
- An audit log of sign-ins, password changes and asset movements

## Run it

Needs PHP 8.3+ with `pdo_mysql`, `mbstring`, `gd` and `zip`, Composer, and MySQL 8 or MariaDB 10.4+.

```bash
git clone https://github.com/mdobariya3606-prog/asset-tracker.git
cd asset-tracker
composer install
cp .env.example .env       # then fill in your database details
mysql -u root -p -e "CREATE DATABASE asset_tracker"
mysql -u root -p asset_tracker < database/schema.sql
mysql -u root -p asset_tracker < database/seed.sql
php -S localhost:8000 router.php
```

Open <http://localhost:8000> and sign in with a sample account. The password for all of them is `Demo@2026`.

| Email | Role |
|---|---|
| `admin@example.com` | Admin |
| `hr@example.com` | HR |
| `manager@example.com` | Manager |
| `anjali@example.com` | Employee |

Never import `seed.sql` on a public server: anyone can read these passwords here.

### On Apache

Point a site at the project folder with `mod_rewrite` on and `AllowOverride All`. The included `.htaccess` keeps `.env`, logs and source code private. Check that `/.env` returns "Forbidden" before going live.

## API

See [api/README.md](api/README.md). It uses the same accounts, roles and rate limits as the website.

## Tests

`tests/end-to-end.php` opens the main pages as each role and tries to get around the permissions, on both the website and the API. It runs against MySQL on every push.
