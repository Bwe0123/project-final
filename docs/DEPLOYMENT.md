# Deployment

Tropa needs **PHP 8.1+ with the `pdo_pgsql` extension** and **PostgreSQL 14+**.
There are three ways to run it.

## A. On your computer (PHP built-in server)

```bash
cp config.example.php config.local.php   # choose a password for tropa_app inside
php database/setup.php                   # creates the user, the database, tables and test data
php -S localhost:8000 router.php         # then open http://localhost:8000
```

## B. With Docker (website + database in one command)

```bash
docker compose up --build
```

* Website: <http://localhost:8080>
* Database: `localhost:5433`, database `tropa`, user `tropa_app`, password `tropa_docker_password`
  (add it as a new server in pgAdmin to look inside).
* The tables and the test data are created automatically on the first start
  (`database/Dockerfile` copies `schema.sql` and `seed.sql` into the PostgreSQL image).
* Fresh data again: `docker compose down -v`, then `docker compose up`.

## C. On a hosting (a public website)

The application reads its settings from **environment variables**, so no file has to be edited
on the server (see `app/config.php`):

| Variable | Example | Meaning |
|---|---|---|
| `DATABASE_URL` | `postgres://user:pass@host:5432/tropa?sslmode=require` | the whole connection in one line (Render, Neon, Railway give you this) |
| or `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE` | | the same, piece by piece |
| `APP_ENV` | `production` | hides the demo password-reset link and error details |

### Example: Render (free) + a PostgreSQL database

1. Put the project on GitHub (see the README).
2. Create the database: Render → *New* → *PostgreSQL* (or use Neon / Supabase). Copy its
   **External Database URL**.
3. Create the tables: open the database in pgAdmin (*Register → Server* with the host, user and
   password from the URL) and run `database/schema.sql`, then `database/seed.sql` in the Query Tool.
   You can also use `psql "<the URL>" -f database/schema.sql`.
4. Create the website: Render → *New* → *Web Service* → your repository → *Runtime: Docker*.
   Render builds the `Dockerfile` of the project.
5. In *Environment* add `DATABASE_URL` (the **Internal** URL if the database is on Render) and
   `APP_ENV=production`. Deploy.

### Any PHP hosting with Apache (cPanel, etc.)

1. Upload all files except `config.local.php` into the web folder.
2. Create a PostgreSQL database in the panel and run `schema.sql` and `seed.sql` (phpPgAdmin / pgAdmin).
3. Create `config.local.php` from `config.example.php` with the hosting's database settings and
   `'env' => 'production'`.
4. `.htaccess` already sends `/api/...` to `api/index.php` and hides the private folders.
   If the site is in a sub-folder, change `ErrorDocument 404 /404.php` to `/your-folder/404.php`.

## Checklist after deploying

* Home page shows the trips (the database connection works).
* Log in as `admin@tropa.kz` / `admin1234` and **change the admin password** in the profile.
* `https://your-site/config.local.php` and `/database/seed.sql` answer 404.
* Run the automated tests against it: `php tests/run-tests.php https://your-site`
  (the database checks need the same `config.local.php` / environment variables locally).
