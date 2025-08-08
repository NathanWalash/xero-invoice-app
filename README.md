## Xero Invoice Demo (Laravel)

Minimal Laravel app that authenticates with Xero (OAuth 2.0 + PKCE) and lists invoices using the official PHP SDK.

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
XERO_CLIENT_ID=your_client_id
XERO_CLIENT_SECRET=your_client_secret
XERO_REDIRECT_URI=http://localhost:8000/xero/callback
XERO_SCOPES="openid profile email accounting.transactions.read offline_access"
```

3) Run

Start the built-in PHP server:

```
php -S localhost:8000 -t public
```

Visit `http://localhost:8000`, click "Connect to Xero", authorize, and invoices will display.

If you choose a different port, update `XERO_REDIRECT_URI` and your Xero app redirect.

### What’s included

- `config/services.php` → reads Xero credentials from env
- `routes/web.php` → `/`, `/xero/connect`, `/xero/callback`, `/xero/invoices`
- `app/Services/XeroService.php` → Auth URL (PKCE), token exchange/refresh, tenant lookup, SDK client
- `app/Http/Controllers/XeroController.php` → starts OAuth, handles callback, renders invoices
- `resources/views/xero.blade.php` → minimal UI for connect and invoice table

### Notes

- Tokens are stored in session for this demo. For production, persist in DB and encrypt secrets.
- Scopes default to read-only invoices + offline refresh: `openid profile email accounting.transactions.read offline_access`.
- On Windows, if you see network stalls, try a different port or IPv4-only; this app uses short HTTP timeouts and IPv4 preference.

### SDK Reference

- Official SDK: `xeroapi/xero-php-oauth2` ([GitHub](https://github.com/XeroAPI/xero-php-oauth2))
