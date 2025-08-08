## Xero Invoices + RFM Demo (Laravel)

Minimal Laravel app that authenticates with Xero (OAuth 2.0 + PKCE), lists invoices, syncs the last 12 months of invoice data into a local DB, and computes client RFM scores.

### Requirements

- PHP 8.2+
- Composer
- A Xero developer app with redirect URI: `http://localhost:8000/xero/callback`

### Install

1) Install dependencies

```
composer install
```

2) Environment

Add to `.env` (fill client/secret):

```
APP_URL=http://localhost:8000
APP_TIMEZONE=UTC  # or your zone (e.g., Europe/London)

DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
SESSION_DRIVER=file

XERO_CLIENT_ID=your_client_id
XERO_CLIENT_SECRET=your_client_secret
XERO_REDIRECT_URI=http://localhost:8000/xero/callback
XERO_SCOPES=openid profile email accounting.transactions.read offline_access
```

3) Prepare DB

```
# create SQLite file if missing
mkdir -p database && type NUL > database\\database.sqlite  # Windows PowerShell: ni database/database.sqlite -ItemType File
php artisan migrate
```

4) Run

Start the built-in PHP server:

```
php -S localhost:8000 -t public
```

Visit `http://localhost:8000`, click "Connect to Xero", authorize.

If you choose a different port, update `XERO_REDIRECT_URI` and your Xero app redirect.

### App overview

- Home (`/`): connect to Xero; links to Invoices, RFM, and Debug.
- Debug (`/xero/debug`): shows tenant, token expiry (in your local timezone), and Disconnect.
- Invoices (`/xero/invoices`): live view from Xero with filters (statuses/date/page). Does not affect DB.
- RFM (`/rfm`):
  - "Resync DB (last 12 months)": imports ALL invoices for the last 12 months into the local DB (replaces the snapshot)
  - "RFM filters": choose which statuses from the local DB to include in the RFM calculation

### Key files

- `config/services.php` → Xero credentials from env
- `routes/web.php` → `/`, `/xero/connect`, `/xero/callback`, `/xero/invoices`, `/xero/debug`, `/xero/import-12m`, `/rfm`
- `app/Services/XeroService.php` → Auth URL (PKCE), token exchange/refresh, tenant lookup, HTTP client with timeouts
- `app/Http/Controllers/XeroController.php` → OAuth, debug, invoices, and DB resync controller
- `app/Http/Controllers/RfmController.php` → RFM computation from local DB
- `app/Models/Client.php`, `app/Models/XeroInvoice.php` → Eloquent models
- `database/migrations/*create_clients_table.php`, `*create_xero_invoices_table.php`
- Views under `resources/views/`:
  - `layouts/app.blade.php` (layout + navbar)
  - `home.blade.php`, `partials/home-content.blade.php`
  - `xero-debug.blade.php`, `partials/xero-debug-content.blade.php`
  - `xero.blade.php`, `partials/invoices-content.blade.php`
  - `rfm.blade.php`, `partials/rfm-content.blade.php`

### Notes

- Tokens are stored in session for this demo; for production, persist tokens in a secure DB table.
- Scopes default to read-only invoices + offline refresh: `openid profile email accounting.transactions.read offline_access`.
- Invoices page is a live preview; RFM uses the synced DB snapshot.
- Time display on Debug uses your system timezone label (e.g., BST).

### SDK Reference

- Official SDK: `xeroapi/xero-php-oauth2` ([GitHub](https://github.com/XeroAPI/xero-php-oauth2))
