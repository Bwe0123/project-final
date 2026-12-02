# Troubleshooting

Find the message you see, read the cause, do the fix. Technical details of any server error are in the
PHP log (`[Tropa] …`): the terminal running `php -S`, `docker compose logs backend`, or the *Logs* tab of the service on Render.

## Setup and database

| You see | Cause | Fix |
|---|---|---|
| `could not find driver` (PDOException) | PHP has no PostgreSQL driver | Enable `pdo_pgsql`. Check: `php -m \| grep pdo_pgsql`. on Linux `apt install php-pgsql`; XAMPP/MAMP: uncomment `extension=pdo_pgsql` in `php.ini`; Docker image already has it |
| Site shows **"The database is not available right now"** (503) | PostgreSQL is not running, or host/port in `backend/config.local.php` (or `DATABASE_URL` on Render) is wrong | Start PostgreSQL; check `db.host` / `db.port`; for Docker use `localhost:5433` from your machine |
| `password authentication failed for user "tropa_app"` | `backend/config.local.php` password differs from the role's password | Put the password you want in `backend/config.local.php`, run `php backend/database/setup.php` again (it updates the role's password) |
| `Set a password for "tropa_app" in config.local.php` | `setup.php` found an empty password | Copy `backend/config.example.php` to `backend/config.local.php` and set `db.password` |
| `Can't connect as "postgres"` | wrong superuser password | Type the correct one, or `DB_ADMIN_USER` / `DB_ADMIN_PASSWORD` environment variables for another superuser |
| `"my-db" is not a valid name` | database or user name has capitals or special characters | Use lower-case letters, digits and `_` |
| `must be owner of table …` | you tried `DROP`/`ALTER` as `tropa_app` — by design | Run schema changes as `postgres` (or re-run `setup.php`) |
| Data is messy after experiments | — | Admin → *Settings* → *Reset demo data*, or `php backend/database/setup.php` (rebuilds everything), or `docker compose down -v` |
| Docker: port already in use | 8080 or 5433 is taken | Change the left-hand number in `ports:` of `docker-compose.yml` |
| Docker: tables are empty | the volume was created before the SQL files changed | `docker compose down -v && docker compose up --build` |

`setup.php` **drops and recreates all tables** (`schema.sql` starts with `DROP TABLE IF EXISTS …`). Never run it on a database with data you want to keep.

## Running the website

| You see | Cause | Fix |
|---|---|---|
| `Address already in use` | port 8000 is taken | `php -S localhost:8001 dev-router.php` |
| Every page is PHP's own 404, API calls fail | server started without the router | Start in the **project root** with `php -S localhost:8000 dev-router.php` (the `dev-router.php` at the end matters) |
| `/api/...` returns an HTML page, or the website shows *"Can't reach the server"* | the web server doesn't send `/api` to `backend/api/index.php` | Local: use `dev-router.php`. Apache: `mod_rewrite` on and `AllowOverride All`. On Vercel: check the `destination` in `frontend/vercel.json` — it must be your Render address, without a typo |
| Vercel site: every `/api/...` answers 404 or the Vercel error page | `vercel.json` still has `REPLACE-WITH-YOUR-RENDER-SERVICE`, or the Render service is asleep (free plan) | Put the real Render address in `frontend/vercel.json`, push; open `https://<render>/api/lookups` once and wait up to a minute |
| Vercel site: you log in but are logged out on the next page | `/api` is called on another address (not through the Vercel rewrite), so the cookie is not sent | Keep all requests as `/api/...` (relative), forwarded by `vercel.json` |
| `403 Your session has expired. Please reload the page and try again.` | CSRF token missing or wrong: the page was open for a long time, cookies are blocked, or a script forgot `X-CSRF-Token` (the website gets it from `GET /api/csrf-token`) | Reload the page. For scripts see [API.md §2](API.md#2-calling-the-api-from-outside-the-browser-curl-postman-tests) |
| You are logged out unexpectedly | 2 hours without activity | Log in again (`Session::IDLE_TIMEOUT_SECONDS`) |
| `429 Too many failed attempts` | 5 wrong passwords | Wait 5 minutes, or clear the site's cookies (the counter lives in the session), or use *Forgot password* |
| Photo upload fails with *"The data is too big"* (413) / *"The photo is too big"* | profile photo > 500 000 characters, trip photo > 2 000 000, request > 6 MB | Choose a smaller image (the browser shrinks profile photos automatically) |
| *Forgot password* doesn't show a link | `APP_ENV=production` (no mail server exists) | Take the link from the server log: `[Tropa] Password reset link for …` |
| Reset link points to the wrong host (the Render address) | the API only sees the Render host, not the website's address | Set the environment variable `APP_URL` (the address of the website, e.g. `https://tropa.vercel.app`) on Render, or `'app' => ['url' => …]` in `backend/config.local.php` |
| `/config.local.php` or `/database/seed.sql` shows a 404 | **correct** — private files are never served | — |
| A page opens but stays empty or shows only the header | its script failed (open DevTools → *Console*), or a protected page (profile, admin, booking) is waiting for the login check | Read the console error; log in again |

## Accounts and permissions

| You see | Cause | Fix |
|---|---|---|
| No "Admin" in the menu | your account is a normal user | Register, then `php backend/database/make-admin.php your@email.com`, reload the page |
| `There is no account with the email …` | typo, or not registered yet | Register on the website first |
| Can't write a review | reviews need a **Completed** booking of that trip | Log in as `dana@example.com` (Assy star camp) or `timur.s@example.com` (Kok-Zhailau), or let an admin set a past booking to *Completed* |
| Booking: *"This trip doesn't run in …"* | the date's month is outside the trip's season | Pick a month shown in the trip's season bar |
| Booking: *"Only N places are left on this date"* / *fully booked* | places are shared by all bookings of that date | Choose another date or fewer people |
| Can't cancel a booking | it is not Pending/Confirmed, or the trip is in less than 48 hours | Contact the guide (the message says so) |
| Admin: *"You can't change your own role"* | safety rule | Ask another admin, or use `backend/database/make-admin.php` |

## Tests

| You see | Cause | Fix |
|---|---|---|
| `Call to undefined function curl_init()` | PHP has no `curl` extension | Enable `extension=curl` |
| Many failures right away / connection refused | the website is not running | Start `php -S localhost:8000 dev-router.php` in the project root in another terminal; against another address: `php backend/tests/run-tests.php http://localhost:8080` |
| Data changed after the tests | tests create and delete their own user, booking and trip; a crashed run can leave them | Reset demo data (Admin → Settings) |

Expected final line: `Passed: 25, failed: 0`.

## Still stuck?

1. Open the PHP log (Render: *Logs*) and find the last `[Tropa]` line — it names the exception, file and line.
2. Open the browser's DevTools → *Network* → the failing `/api/…` request → *Response*: it contains `{"error": …, "field": …}`.
3. Check [CONFIGURATION.md](CONFIGURATION.md) — which of the five sources set the value you expect?
