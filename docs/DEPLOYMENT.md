# Deployment

Tropa is **two separate projects** in one repository:

| Part | Folder | Needs | Deployed to |
|---|---|---|---|
| **Frontend** — the website | `frontend/` | nothing: static HTML/CSS/JS, no build | **Vercel** |
| **Backend** — the JSON API | `backend/` | PHP 8.1+ with `pdo_pgsql`, PostgreSQL 14+ | **Render** (Docker) |

The browser opens the website on Vercel. Every `/api/...` request is **forwarded by Vercel to Render**
(`frontend/vercel.json`), so the website and the API look like one address to the browser: the session
cookie and CSRF protection work without any CORS settings.

```
Browser ──▶ https://tropa.vercel.app/…        static pages (Vercel)
Browser ──▶ https://tropa.vercel.app/api/…  ─▶ rewrite ─▶ https://tropa-api.onrender.com/api/…  (PHP + PostgreSQL)
```

## A. On your computer (PHP built-in server)

```bash
cp backend/config.example.php backend/config.local.php   # choose a password for tropa_app inside
php backend/database/setup.php                           # creates the user, the database, tables and test data
php -S localhost:8000 dev-router.php                     # then open http://localhost:8000
```

`dev-router.php` serves `frontend/` and forwards `/api/...` to `backend/api/index.php` — the same split
as on the internet, on one address. To run only the API: `cd backend && php -S localhost:8001 router.php`.

## B. With Docker (website + API + database in one command)

```bash
docker compose up --build
```

* Website: <http://localhost:8080> (nginx serves `frontend/` and forwards `/api/...` to the backend container)
* Database: `localhost:5433`, database `tropa`, user `tropa_app`, password `tropa_docker_password`
  (add it as a new server in pgAdmin to look inside).
* The tables and the test data are created automatically on the first start
  (`backend/database/Dockerfile` copies `schema.sql` and `seed.sql` into the PostgreSQL image).
* Fresh data again: `docker compose down -v`, then `docker compose up`.

## C. On the internet: backend on Render, frontend on Vercel

**Always in this order — the frontend needs the address of the backend.**

### 1. Put the project on GitHub

`git push` the repository (the `backend/config.local.php` file with your password is in `.gitignore`).

### 2. Backend → Render

The repository has a Render Blueprint (`render.yaml`) that creates the API and its database:

1. Render → *New* → *Blueprint* → choose the repository → *Apply*.
   (Or by hand: *New → PostgreSQL*, then *New → Web Service*, *Runtime: Docker*, *Root Directory:* `backend`.)
2. Wait until the database is *Available* and the web service *Live*. Copy the service address,
   e.g. `https://tropa-api.onrender.com`.
3. **Create the tables:** Render → the database → copy its **External Database URL**, then:

   ```bash
   psql "<the External Database URL>" -f backend/database/schema.sql
   psql "<the External Database URL>" -f backend/database/seed.sql
   ```

   (or open the database in pgAdmin and run both files in the Query Tool).
4. Check the API: open `https://tropa-api.onrender.com/api/lookups` — you should see JSON with categories.

Environment variables of the web service (`render.yaml` sets the first two):

| Variable | Example | Meaning |
|---|---|---|
| `DATABASE_URL` | `postgres://user:pass@host:5432/tropa?sslmode=require` | the whole connection in one line (Render fills it) |
| `APP_ENV` | `production` | hides the demo password-reset link and error details |
| `APP_URL` | `https://tropa.vercel.app` | the address of the **website** — used in password reset links. Set it after step 3 |

The free Render plan puts the service to sleep after 15 minutes without requests; the first request after
that takes about a minute.

### 3. Frontend → Vercel

1. Open `frontend/vercel.json` and replace `REPLACE-WITH-YOUR-RENDER-SERVICE.onrender.com` with the address of
   your Render service (without `https://`). Commit and push.
2. Vercel → *Add New → Project* → import the repository → **Root Directory: `frontend`** →
   *Framework Preset: Other* (no build command, no output directory) → *Deploy*.
3. Copy the address Vercel gave you (e.g. `https://tropa.vercel.app`), go back to Render and set
   `APP_URL` to it (*Environment* → save → the service restarts).

Every later `git push` to `main` redeploys both parts automatically.

### Any PHP hosting with Apache (cPanel, etc.) — backend only

1. Upload the contents of `backend/` except `config.local.php` into the web folder.
2. Create a PostgreSQL database in the panel and run `schema.sql` and `seed.sql` (phpPgAdmin / pgAdmin).
3. Create `config.local.php` from `config.example.php` with the hosting's database settings and
   `'env' => 'production'`.
4. `.htaccess` already sends `/api/...` to `api/index.php` and hides the private folders.
5. Point `frontend/vercel.json` at that address (or upload `frontend/` to the same hosting and keep it
   on the same domain).

## Checklist after deploying

* The home page shows the trips (the database connection works) and the menu shows "Log in / Sign up".
* Log in as `admin@tropa.kz` / `admin1234` and **change the admin password** in the profile
  (the demo password is public in the repository).
* In the browser's developer tools → *Application → Cookies*: `TROPA_SESSION` is set for the Vercel address.
* `https://your-site/api/lookups` answers JSON; `https://your-site/backend/config.local.php` and
  `/database/seed.sql` answer 404.
* Run the automated tests against it: `php backend/tests/run-tests.php https://your-site`
  (the database checks need the same environment variables locally).
