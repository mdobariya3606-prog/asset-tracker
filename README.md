# Asset Tracker

Asset Tracker is a PHP-based application for managing organizational assets, employee requests, departments, designations, users, and notices.

## Features

- User authentication and role-based access
- Asset registration and inventory management
- Employee asset requests
- Department and designation management
- User and role administration
- Notice management
- CSV, Excel, and PDF exports
- Email notifications

## Tech Stack

- PHP
- Composer
- MySQL/MariaDB
- HTML, CSS, and JavaScript
- PHPMailer
- Dompdf
- PhpSpreadsheet
- PHP dotenv

## Project Structure

```text
app/
├── Config/
├── Controllers/
├── Middleware/
├── Models/
├── Services/
├── Validators/
├── bootstrap/
└── helpers/
api/
database/
resources/
routes/
storage/
composer.json
index.php
api.php
```

## Requirements

- PHP 7.4 or later
- Composer
- MySQL or MariaDB
- PHP PDO extension
- A compatible web server such as Apache or Nginx

## Installation

1. Clone the repository:

```bash
git clone https://github.com/mdobariya3606-prog/asset-tracker.git
cd asset-tracker
```

2. Install PHP dependencies:

```bash
composer install
```

3. Create a MySQL database.

4. Import the SQL files:

```bash
mysql -u root -p asset_tracker < database/roles_and_users.sql
mysql -u root -p asset_tracker < database/seed.sql
```

Alternatively, create seed users using:

```bash
php database/seed_users.php
```

5. Configure your database and application environment variables. Create a `.env` file in the project root when required.

Example:

```env
DB_HOST=localhost
DB_NAME=asset_tracker
DB_USER=root
DB_PASSWORD=
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-email@example.com
MAIL_PASSWORD=your-password
```

6. Configure the web server document root to the project directory.

7. Start a local PHP server:

```bash
php -S localhost:8000
```

Then open `http://localhost:8000`.

## Available Routes

The application routes are organized under the `routes` directory:

- `auth.php` — Authentication
- `assets.php` — Asset management
- `asset_requests.php` — Asset requests
- `departments.php` — Department management
- `designations.php` — Designation management
- `users.php` — User management
- `notices.php` — Notice management
- `exports.php` — Report exports
- `home.php` — Dashboard and home pages
- `web.php` — Main web routes
- `api.php` — API entry point

## API

The root `api.php` file and the `api` directory provide API functionality. Review the API routes and controllers before integrating the application with another system.

## Development

Common development tasks:

```bash
composer install
php -S localhost:8000
```

Keep credentials out of source control and add environment-specific values to `.env`.

## License

No license has currently been specified for this repository.
