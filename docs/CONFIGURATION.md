# Configuration

All settings are read through `Config::get('db.host')` ([`app/Core/Config.php`](../app/Core/Config.php)) from
[`app/config.php`](../app/config.php). Nothing else in the code reads files or environment variables for settings.

## 1. Where a value comes from

Each step overrides the previous one:

| # | Source | Used for |
|---|---|---|
| 1 | Defaults inside `app/config.php` | works out of the box except for the password |
| 2 | `config.local.php` in the project root | your computer; **not in git** (`.gitignore`, `.dockerignore`) |
| 3 | `DATABASE_URL` environment variable | hostings (Render, Neon, Railway…); replaces the whole `db` block |
| 4 | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE` | piece-by-piece overrides of the `db` block (Docker, CI) |
| 5 | `APP_ENV` | overrides `app.env` |

Empty environment variables are ignored.

## 2. All settings

| Key | Default | Environment variable | Meaning |
|---|---|---|---|
| `app.env` | `development` | `APP_ENV` | `production` hides the demo password-reset link in API answers. Error details are never shown to visitors in any mode (they go to the log) |
| `app.timezone` | `Asia/Almaty` | — | PHP time zone **and** the PostgreSQL session time zone, so `CURRENT_DATE` in SQL means the same day as `new DateTimeImmutable('today')` in PHP |
| `app.url` | not set | — | Optional. Public address used in password-reset links, e.g. `'https://tropa.example.com'`. Without it the address is built from the request (`Host` header, `http`/`https`). Set it if the site is behind a proxy that rewrites the host |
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
cp config.example.php config.local.php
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

Only the keys you list are overridden (`array_replace_recursive`). `database/setup.php` reads the same file
and creates the role and the database from it, so the password you write here becomes the real one.

## 4. Variables used by scripts (not by the website)

| Variable | Used by | Meaning |
|---|---|---|
| `DB_ADMIN_USER` | `database/setup.php` | PostgreSQL superuser for the one-time setup (default `postgres`) |
| `DB_ADMIN_PASSWORD` | `database/setup.php` | its password; if not set, the script asks in the terminal. It is never saved |
| `PORT` | `Dockerfile` | port Apache listens on (hostings set it; default `80`) |

Docker Compose sets its own values in [`docker-compose.yml`](../docker-compose.yml)
(`DB_HOST=database`, user/password `tropa_app` / `tropa_docker_password`, `APP_ENV=development`).

## 5. Constants in the code

Values that are rules of the product, not deployment settings, are named constants next to the code that uses them.

| Constant | Value | File |
|---|---|---|
| `BookingService::GEAR_PRICE_PER_PERSON` | 4 000 ₸ | `app/Services/BookingService.php` |
| `BookingService::PICKUP_PRICE_PER_GROUP` | 6 000 ₸ | same |
| `BookingService::FREE_CANCELLATION_DAYS` | 2 | same |
| `BookingService::NOTES_MAX_LENGTH` | 300 | same |
| `AccountService::MAX_FAILED_LOGINS` | 5 | `app/Services/AccountService.php` |
| `AccountService::LOGIN_LOCK_SECONDS` | 300 | same |
| `AccountService::RESET_LINK_LIFETIME` | `+1 hour` | same |
| `Session::IDLE_TIMEOUT_SECONDS` | 7 200 | `app/Core/Session.php` |
| `Request::MAX_BODY_BYTES` | 6 MB | `app/Core/Request.php` |
| `AdventureSearch::DEFAULT_PER_PAGE` / `MAX_PER_PAGE` | 6 / 24 | `app/Repositories/AdventureSearch.php` |
| `Validator::PASSWORD_MIN_LENGTH`, `MIN_AGE`, `MAX_AGE` | 8, 14, 110 | `app/Core/Validator.php` |
| `MIN_MATCH_TO_SHOW` | 45 % | `js/services/recommendation.js` |
| `SEARCH_DELAY` | 300 ms | `js/pages/adventures.js` |

Prices of the extras also exist in `js/data/constants.js` (for the live price). **Change both places together**;
the server's value is the one that counts.

## 6. Web server rules

| File | For | What it does |
|---|---|---|
| `router.php` | `php -S localhost:8000 router.php` | `/api/…` → `api/index.php`; 404 for `app/`, `database/`, `tests/`, `docs/`, `config*.php`, `Dockerfile`, dot-files; serves real files; 404 page otherwise |
| `.htaccess` | Apache (XAMPP, MAMP, hostings, Docker image) | the same rules; `Options -Indexes`; `ErrorDocument 404 /404.php` |
| `app/.htaccess` | Apache | `Require all denied` for the PHP application |

If the site lives in a sub-folder on Apache, change `ErrorDocument 404 /404.php` to `/your-folder/404.php`.
Everything else (links, API address, assets) adapts to the folder automatically (`base_url()` in `app/helpers.php`,
`data-root` on `<body>` for JavaScript).

## 7. Logging

`display_errors` is always off; errors are written to PHP's `error_log` with the prefix `[Tropa]`.
With the built-in server that is the terminal where `php -S` runs; on Docker, `docker compose logs website`.
Password-reset links are logged there too: `[Tropa] Password reset link for <email>: <link>`.
