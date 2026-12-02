# Tropa — adventure recommendation and booking system

Web Programming course project — **PHP 8 · PostgreSQL · HTML/CSS · vanilla JavaScript**, no frameworks.

Tropa ("тропа" = *trail*) recommends trips and outdoor activities around Kazakhstan — hiking,
rafting, skiing, horse riding, camping — based on what the user likes. The user answers six
questions (activity, fitness, budget, month, trip length, who is going) and every trip gets a match
score with the reasons ("fits your budget", "doesn't run in July"). Then the user books a date with
a live price and free places, follows the booking in the profile, saves trips and writes reviews
after the trip. The administrator manages trips, bookings, users and messages and sees reports.

## Quick start

You need **PHP 8.1+** with `pdo_pgsql` and **PostgreSQL 14+** (pgAdmin is handy to look inside).

```bash
cp backend/config.example.php backend/config.local.php   # 1. choose a password for the app user "tropa_app" inside
php backend/database/setup.php                           # 2. asks for the "postgres" password, creates everything
php -S localhost:8000 dev-router.php                     # 3. start the website + API on one address
```

Open **<http://localhost:8000>**. Or run everything in Docker: `docker compose up --build` →
<http://localhost:8080>. More options (pgAdmin by hand, deploying Vercel + Render): [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

The project is **two separate parts**, deployed separately:

| Part | Folder | What it is | Goes to |
|---|---|---|---|
| Frontend | [`frontend/`](frontend) | static HTML + CSS + JavaScript, no build step | **Vercel** |
| Backend | [`backend/`](backend) | PHP JSON API + PostgreSQL schema | **Render** |

### Test accounts

| Role | Email | Password | Good for |
|---|---|---|---|
| Admin | `admin@tropa.kz` | `admin1234` | admin panel, reports, CRUD |
| User | `dana@example.com` | `hiking2026` | bookings, quiz answers saved, **can write a review** for the Assy star camp |
| User | `arman.bekov@example.com` | `snowboard1` | a pending ski booking |
| User | `aliya.n@example.com` | `rafting22` | completed trips with reviews |
| User | `timur.s@example.com` | `tropa2026` | the best customer in the reports; can review Kok-Zhailau |

All other `@example.com` users have the password `tropa2026`. Admin → *Settings* → *Reset demo data*
puts the original data back.

**Make your own account an admin** (register on the site first, then reload the page after it):

```bash
php backend/database/make-admin.php your@email.com          # → admin
php backend/database/make-admin.php your@email.com user     # → back to a normal user
```

### Tests

```bash
php backend/tests/run-tests.php   # 25 automated test cases, the site (dev-router.php) must be running
```

## Documentation

Start with **[docs/README.md](docs/README.md)** — it tells you which file to read for your goal.

| File | What's inside |
|---|---|
| [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md) | roles and permissions, booking rules and price formula, statuses, reviews, the match-score algorithm, limits |
| [docs/API.md](docs/API.md) | every API endpoint: access, fields and limits, responses, errors, curl examples |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | layers, design patterns, the path of one request, folder map, clean code rules |
| [docs/DATABASE.md](docs/DATABASE.md) | ER diagram, the 13 tables, constraints, transactions, least privilege |
| [docs/SQL_QUERIES.md](docs/SQL_QUERIES.md) | the 14 advanced queries: features, code, page; ready to run: [backend/database/queries.sql](backend/database/queries.sql) |
| [docs/FRONTEND.md](docs/FRONTEND.md) | page assembly, script load order, JavaScript and CSS conventions, how to add a page |
| [docs/CONFIGURATION.md](docs/CONFIGURATION.md) | settings, environment variables, constants, web server rules, logging |
| [docs/FEATURES_RU.md](docs/FEATURES_RU.md) | что есть в проекте: функционал фронтенда и бэкенда (на русском) |
| [docs/DEPLOY_GUIDE_RU.md](docs/DEPLOY_GUIDE_RU.md) | пошаговый гайд деплоя: Render + Vercel (на русском) |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | local, Docker, and deploying the frontend (Vercel) and the backend (Render) |
| [docs/TROUBLESHOOTING.md](docs/TROUBLESHOOTING.md) | error messages and their fixes |
| [docs/SECURITY.md](docs/SECURITY.md) | each security measure, its code and its test |
| [docs/TESTING.md](docs/TESTING.md) | 25 test cases, 5 explained edge cases, manual checklist |
| [docs/REQUIREMENTS.md](docs/REQUIREMENTS.md) | every end-term requirement → where it is and how to show it |
| [docs/DEFENSE_GUIDE_RU.md](docs/DEFENSE_GUIDE_RU.md) | шпаргалка для защиты на русском: что показать и что сказать |

## How it works (short)

```
Browser ──page──▶ frontend/*.html (static files, Vercel) ── scripts fetch /api/… ──▶
        ──/api/…──▶ Vercel rewrite ──▶ backend/api/index.php (Render)
                    ─▶ Router ─▶ Controller ─▶ Service ─▶ Repository ─▶ PostgreSQL
        ◀────────────────────────────────── JSON ◀────────────────────────────────┘
```

* The **frontend** is plain static files: every page is an `.html` file, the page script loads its data
  from the API and builds the page. The header and footer come from `js/components/layout.js`.
* `frontend/vercel.json` forwards every `/api/...` request to the Render backend, so for the browser
  the website and the API share **one address** — the session cookie and CSRF protection work as usual.
* **Controllers** check who is calling and validate the input; **services** hold the business rules
  and transactions; **repositories** hold all the SQL (prepared statements only).
* Every block that loads data shows loading / empty / error states.

## Pages (all in `frontend/`)

| Page | File | What it does |
|---|---|---|
| Home | `index.html` | hero with numbers from the database, activities with counts, popular trips; for users: greeting, next trip, personal picks |
| Adventures | `pages/adventures.html` | catalog: search, 4 filters, 6 sort orders, pagination — all without reloading |
| Details | `pages/details.html?id=…` | trip, season bar, what's included, ♥ Save, reviews (add / edit / delete), similar trips |
| Find my trip | `pages/recommend.html` | the quiz and ranked results with reasons (main feature) |
| Booking | `pages/booking.html?id=…` | date, people, extras, live price, free places on the date |
| Confirmation | `pages/confirmation.html?id=…` | booking details and status history (owner or admin only) |
| Profile | `profile.html` | edit profile and photo, quiz answers, saved trips, bookings (cancel, write a review) |
| Admin | `admin.html` | dashboard, users, adventures CRUD, bookings, messages, reports, demo reset |
| About, Contact, Privacy & terms | `pages/about.html`, `pages/contact.html`, `pages/legal.html` | info pages, contact form saved to the database |
| Log in, Register, Forgot password | `login.html`, `register.html`, `forgot.html` | accounts, one-time reset link |

## Project structure

```
frontend/              the website — deployed to Vercel
  index.html  *.html  pages/*.html     the pages
  js/  css/  images/                   scripts, styles, pictures
  vercel.json                          forwards /api/... to the backend
backend/               the API — deployed to Render
  api/index.php        the API front controller (all /api/... requests)
  app/                 the PHP application: Core, Controllers, Services, Repositories
  database/            schema.sql, seed.sql, queries.sql, setup.php
  tests/run-tests.php  automated tests
  Dockerfile  .htaccess  router.php
docs/                  documentation
docker-compose.yml     whole project locally: website + API + database
dev-router.php         website + API on one address for `php -S`
render.yaml            Render blueprint (API + database)
```

## Development notes

`backend/config.local.php` is in `.gitignore`, so the database password stays on your computer.
The code is the source of truth: when you change a route, rule, setting or table, update the matching
file in `docs/` (the table is at the end of [docs/README.md](docs/README.md)).

## Credits

Routes and places are real; prices, guides and people are made up. Photos from
[Unsplash](https://unsplash.com). Fonts: Bitter and Source Sans 3 (Google Fonts).
