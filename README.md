# Pharmacy Sales and Inventory System

A full-featured web application for managing pharmacy inventory, stock receiving, expiry alerts, suppliers, customers, users, and Point of Sale (POS) transactions. Powered by **PHP 8.2**, **Apache (Docker)**, and **Cloudflare D1 (SQLite)**, ready for deployment on **Render**.

## Features

- **Role-Based Access Control (Admin & Cashier)**
  - Admin: Full access to Dashboard, Inventory, Sales/POS, Receiving, Medicine Categories, Medicine Types, Medicine List, Expired Products, Suppliers, Customers, and User Management.
  - Cashier: Access to Dashboard, Inventory, Sales/POS, and personal account settings.
- **Cloudflare D1 (SQLite) Backend**
  - Custom REST API client (`includes/D1Client.php`) using parameterized `?` bindings, atomic `batch()` writes, `cURL` with TLS `file_get_contents` stream fallback, and `ping()` health checks.
  - Single aggregated inventory queries to minimize HTTP round-trips.
- **Security Hardening**
  - `password_hash()` (bcrypt) & `password_verify()` authentication.
  - CSRF token protection on all state-changing AJAX endpoints (`X-CSRF-Token`).
  - Strict `?page=` allowlist (no LFI) and AJAX action allowlist.
  - Server-side session & role authorization on every page and endpoint.
  - Proxy-aware secure session cookies (`HttpOnly`, `SameSite=Lax`, `Secure` over HTTPS).
  - Output escaping (`htmlspecialchars`) across all views and receipt prints.
  - Upload validation (extension, MIME via `finfo`, size, image verification) and Apache `.htaccess` hardening.
- **POS & Inventory Management**
  - Server-side stock availability checks and authoritative price/total calculation.
  - Printable receipts (`print_sales.php`) with reference tracking.
  - Batch expiry tracking and dashboard alerts for unconfirmed expired stock.
  - Automatic `#preloader` vanilla JS fallback so pages never get stuck on a spinner.

## Default Seeded Accounts

> **Important:** Change default passwords immediately after your first login in production.

| Role    | Username | Password       |
| ------- | -------- | -------------- |
| Admin   | `admin`  | `Admin@2026`   |
| Cashier | `jsmith` | `Cashier@2026` |

## Environment Variables

Copy `.env.example` to `.env` for local development. Both `CF_*` and `CLOUDFLARE_*` prefixes are supported:

```env
CF_ACCOUNT_ID=your_cloudflare_account_id
CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
API_TOKEN=your_cloudflare_d1_api_token
APP_ENV=production
```

Your Cloudflare API token requires **Account → D1 → Edit** permission for creating tables and reading/writing data.

## Database Setup (Cloudflare D1)

Execute `schema.sql` against your Cloudflare D1 database using Wrangler or the Cloudflare D1 REST API / Dashboard Console:

```bash
wrangler d1 execute <your-database-name> --remote --file=schema.sql
```

> `schema.sql` intentionally omits `BEGIN TRANSACTION` / `COMMIT` because Cloudflare D1 manages transactions automatically.

## Local Development

```bash
cp .env.example .env
# Fill in your Cloudflare D1 credentials in .env
php -S 127.0.0.1:8080
```

Open `http://127.0.0.1:8080/health.php` to verify database connectivity, then visit `http://127.0.0.1:8080/login.php`.

## Deploying on Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. On [Render](https://render.com), click **New + → Blueprint** (uses `render.yaml`) or **New + → Web Service** with **Docker** runtime.
3. Configure **Health Check Path** as `/health.php`.
4. Under **Environment**, add your Cloudflare D1 variables (`CF_ACCOUNT_ID`, `CF_D1_DATABASE_ID`, `API_TOKEN`, `APP_ENV=production`).
5. Deploy and verify `https://<your-service>.onrender.com/health.php` returns:
   ```json
   {"status":"ok","database":"connected"}
   ```

## Project Structure

```text
├── includes/
│   ├── env.php           # .env loader (never overwrites Render env vars)
│   ├── D1Client.php      # Cloudflare D1 REST API client
│   └── security.php      # Sessions, CSRF, RBAC, escaping, upload validation
├── assets/               # Frontend CSS, JS, fonts, and vendored libraries
├── schema.sql            # SQLite / Cloudflare D1 schema + seed data
├── health.php            # Health check endpoint (pings D1)
├── index.php             # Authenticated layout & strict allowlist router
├── login.php             # Authentication page
├── ajax.php              # Allowlisted CSRF-protected AJAX router
├── admin_class.php       # Application CRUD & business logic controller
├── Dockerfile            # php:8.2-apache container with inline $PORT binding
├── render.yaml           # Render Blueprint configuration
├── .htaccess             # Blocks .env, schema.sql, includes/, database/
└── .env.example          # Environment variable template
```

## License

Provided for educational and internal pharmacy management use.
