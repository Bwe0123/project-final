# Configuration

All settings are read through `Config::get('db.host')` ([`backend/app/Core/Config.php`](../backend/app/Core/Config.php)) from
[`backend/app/config.php`](../backend/app/config.php). These are **backend** settings; the website (`frontend/`) has no secrets — its only setting is the address of the backend in `frontend/vercel.json` (§6). Nothing else in the code reads files or environment variables for settings.

## 1. Where a value comes from

Each step overrides the previous one:

| # | Source | Used for |
|---|---|---|
| 1 | Defaults inside `backend/app/config.php` | works out of the box except for the password |
| 2 | `backend/config.local.php` | your computer; **not in git** (`.gitignore`, `backend/.dockerignore`) |
| 3 | `DATABASE_URL` environment variable | hostings (Render, Neon, Railway…); replaces the whole `db` block |
| 4 | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE` | piece-by-piece overrides of the `db` block (Docker, CI) |
| 5 | `APP_ENV`, `APP_URL` | override `app.env` and `app.url` |

Empty environment variables are ignored.

## 2. All settings

| Key | Default | Environment variable | Meaning |
|---|---|---|---|
| `app.env` | `development` | `APP_ENV` | `production` hides the demo password-reset link in API answers. Error details are never shown to visitors in any mode (they go to the log) |
| `app.timezone` | `Asia/Almaty` | — | PHP time zone **and** the PostgreSQL session time zone, so `CURRENT_DATE` in SQL means the same day as `new DateTimeImmutable('today')` in PHP |
| `app.url` | not set | `APP_URL` | The public address of the **website** (frontend), used in password-reset links: `frontend_url('forgot.html?token=…')` → `https://tropa.vercel.app/forgot.html?token=…`. **Set it on Render**, because the API only sees its own Render address. Without it the address is built from the request (right only when site and API share one address, e.g. `dev-router.php`) |
| `db.host` | `127.0.0.1` | `DB_HOST` | PostgreSQL host |
| `db.port` | `5432` | `DB_PORT` | |
| `db.name` | `tropa` | `DB_NAME` | database name (lower-case letters, digits, `_`) |
| `db.user` | `tropa_app` | `DB_USER` | the application's role — see [DATABASE.md §7](DATABASE.md#7-database-users--least-privilege) |
| `db.password` | empty | `DB_PASSWORD` | **must be set** |
| `db.sslmode` | `prefer` | `DB_SSLMODE` | hosted databases usually need `require`. With `DATABASE_URL` the default becomes `require` unless the URL has `?sslmode=…` |

`DATABASE_URL` format: `postgres://user:password@host:5432/dbname?sslmode=require`
(user and password are URL-decoded, so special characters must be percent-encoded).

## 3. `config.local.php`

```bash
cp backend/config.example.php backend/config.local.php
```

```php
<?php
return [
    'app' => ['env' => 'development'],
    'db'  => [
        'host' => '127.0.0.1',
        'port' => 5432,
        'name' => 'tropa',
        'user' => 'tropa_app',
        'password' => 'choose-a-password',
    ],
];
```

Only the keys you list are overridden (`array_replace_recursive`). `backend/database/setup.php` reads the same file
and creates the role and the database from it, so the password you write here becomes the real one.

## 4. Variables used by scripts (not by the website)

| Variable | Used by | Meaning |
|---|---|---|
| `DB_ADMIN_USER` | `backend/database/setup.php` | PostgreSQL superuser for the one-time setup (default `postgres`) |
| `DB_ADMIN_PASSWORD` | `backend/database/setup.php` | its password; if not set, the script asks in the terminal. It is never saved |
| `PORT` | `backend/Dockerfile` | port Apache listens on (hostings set it; default `80`) |

Docker Compose sets its own values in [`docker-compose.yml`](../docker-compose.yml)
(`DB_HOST=database`, user/password `tropa_app` / `tropa_docker_password`, `APP_ENV=development`, `APP_URL=http://localhost:8080`). On Render the same variables are set in [`render.yaml`](../render.yaml) and the service's *Environment* tab.

## 5. Constants in the code

Values that are rules of the product, not deployment settings, are named constants next to the code that uses them.

| Constant | Value | File |
|---|---|---|
| `BookingService::GEAR_PRICE_PER_PERSON` | 4 000 ₸ | `backend/app/Services/BookingService.php` |
| `BookingService::PICKUP_PRICE_PER_GROUP` | 6 000 ₸ | same |
| `BookingService::FREE_CANCELLATION_DAYS` | 2 | same |
| `BookingService::NOTES_MAX_LENGTH` | 300 | same |
| `AccountService::MAX_FAILED_LOGINS` | 5 | `backend/app/Services/AccountService.php` |
| `AccountService::LOGIN_LOCK_SECONDS` | 300 | same |
| `AccountService::RESET_LINK_LIFETIME` | `+1 hour` | same |
| `Session::IDLE_TIMEOUT_SECONDS` | 7 200 | `backend/app/Core/Session.php` |
| `Request::MAX_BODY_BYTES` | 6 MB | `backend/app/Core/Request.php` |
| `AdventureSearch::DEFAULT_PER_PAGE` / `MAX_PER_PAGE` | 6 / 24 | `backend/app/Repositories/AdventureSearch.php` |
| `Validator::PASSWORD_MIN_LENGTH`, `MIN_AGE`, `MAX_AGE` | 8, 14, 110 | `backend/app/Core/Validator.php` |
| `MIN_MATCH_TO_SHOW` | 45 % | `frontend/js/services/recommendation.js` |
| `SEARCH_DELAY` | 300 ms | `frontend/js/pages/adventures.js` |

Prices of the extras also exist in `frontend/js/data/constants.js` (for the live price). **Change both places together**;
the server's value is the one that counts.

## 6. Web server rules

| File | For | What it does |
|---|---|---|
| `frontend/vercel.json` | Vercel (the website) | `rewrites`: `/api/:path*` → `https://<your-service>.onrender.com/api/:path*`, so the browser sees one address; `headers`: `nosniff`, `X-Frame-Options`, `Referrer-Policy`. **Replace the placeholder address with your Render service** |
| `dev-router.php` | `php -S localhost:8000 dev-router.php` (project root) | `/api/…` → `backend/api/index.php`; everything else is served from `frontend/`; 404 page otherwise |
| `docker/nginx.conf` | `docker compose` | the same split as `vercel.json`: serves `frontend/`, forwards `/api/` to the backend container |
| `backend/router.php` | `cd backend && php -S localhost:8001 router.php` | only the API: `/api/…` → `api/index.php`, JSON 404 otherwise |
| `backend/.htaccess` | Apache (XAMPP, MAMP, hostings, Docker image) | `/api/…` → `api/index.php`; 404 for `app/`, `database/`, `tests/`, `config*.php`, `Dockerfile`, dot-files; `Options -Indexes` |
| `backend/app/.htaccess` | Apache | `Require all denied` for the PHP application |
| `render.yaml` | Render Blueprint | the API service (Docker, `rootDir: backend`) and its PostgreSQL database |

The website uses absolute links (`/pages/details.html?id=5`), so it must be served from the root of its domain.

## 7. Logging

`display_errors` is always off; errors are written to PHP's `error_log` with the prefix `[Tropa]`.
With the built-in server that is the terminal where `php -S` runs; on Docker, `docker compose logs backend`; on Render, the service's *Logs* tab.
Password-reset links are logged there too: `[Tropa] Password reset link for <email>: <link>`.
