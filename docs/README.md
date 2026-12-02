# Tropa documentation

Start here. Pick the line that matches what you want to do.

## I want to…

| Goal | Read |
|---|---|
| **Run the project** on my computer, in Docker, or deploy it (frontend → Vercel, backend → Render) | [DEPLOYMENT.md](DEPLOYMENT.md) (and the Quick start in the [main README](../README.md)) |
| Fix an error message or a setup problem | [TROUBLESHOOTING.md](TROUBLESHOOTING.md) |
| Understand how the code is organised, find a file, add a feature | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Know **what the product does** and its rules (bookings, prices, roles, match score) | [BUSINESS_RULES.md](BUSINESS_RULES.md) |
| Call the **API** (every endpoint, fields, errors, examples) | [API.md](API.md) |
| Work on the pages, JavaScript or CSS | [FRONTEND.md](FRONTEND.md) |
| Change a setting, an environment variable or a limit | [CONFIGURATION.md](CONFIGURATION.md) |
| See the tables, relations, constraints, transactions | [DATABASE.md](DATABASE.md) |
| See the 14 advanced SQL queries and where they are used | [SQL_QUERIES.md](SQL_QUERIES.md) · runnable: [`backend/database/queries.sql`](../backend/database/queries.sql) |
| See which security measures exist and which test proves each | [SECURITY.md](SECURITY.md) |
| See the test cases and run the tests | [TESTING.md](TESTING.md) |
| Check every course requirement → where it is implemented | [REQUIREMENTS.md](REQUIREMENTS.md) |
| Prepare the defense (in Russian) | [DEFENSE_GUIDE_RU.md](DEFENSE_GUIDE_RU.md) |

## Suggested reading order for a new developer

1. [Main README](../README.md) — what Tropa is, run it, log in with a test account.
2. [BUSINESS_RULES.md](BUSINESS_RULES.md) — what the system is supposed to do.
3. [ARCHITECTURE.md](ARCHITECTURE.md) — the layers and the path of one request (§4 is the best single page).
4. [DATABASE.md](DATABASE.md) and [API.md](API.md) — the data and the contract between browser and server.
5. [FRONTEND.md](FRONTEND.md), [CONFIGURATION.md](CONFIGURATION.md) — when you start changing things.

## The system on one page

```mermaid
flowchart LR
    U["Browser"] -->|"GET page"| FE["Frontend (Vercel)<br/>static *.html + js + css"]
    FE --> U
    U -->|"fetch /api/…<br/>JSON + CSRF header"| RW["vercel.json rewrite<br/>/api/* → Render"]
    RW --> FC["backend/api/index.php<br/>Router"]
    FC --> C["Controllers<br/>guard · validate"]
    C --> S["Services<br/>business rules · transactions"]
    S --> R["Repositories<br/>all SQL (PDO)"]
    C -.->|"simple reads"| R
    R --> DB[("PostgreSQL<br/>13 tables")]
```

| | |
|---|---|
| Language / runtime | PHP 8.1+ (`pdo_pgsql`), no framework, no Composer |
| Database | PostgreSQL 14+ (prepared statements only) |
| Frontend | static HTML, CSS, vanilla JavaScript (no build step), deployed to Vercel |
| Backend | PHP JSON API, deployed to Render (Docker) |
| Auth | PHP session cookie + CSRF token; roles `user` / `admin` |
| Tests | `php backend/tests/run-tests.php` — 25 HTTP test cases against the running API |
| Runs with | `php -S localhost:8000 dev-router.php` · `docker compose up --build` · Vercel + Render |

## Glossary

| Term | Meaning |
|---|---|
| **Adventure / trip** | a product: a route or activity with price per person, days, season, difficulty |
| **Departure / date** | one day a trip runs; places (`group_max`) are counted per departure |
| **Booking** | a user's reservation of a departure for N people; has a status |
| **Status** | `Pending` → `Confirmed` → `Completed`, or `Cancelled` ([BUSINESS_RULES.md §3.3](BUSINESS_RULES.md#33-statuses)) |
| **Quiz / Find my trip** | six questions that produce a ranked list with a match percentage |
| **Lookup** | a small reference table: `regions`, `categories` |
| **Page** | a static file such as `frontend/pages/details.html`; its script loads data from the API and builds the page |
| **Controller / Service / Repository** | HTTP layer / business rules / SQL ([ARCHITECTURE.md §2](ARCHITECTURE.md#2-the-layers--who-does-what)) |
| **₸** | tenge, the currency; all amounts are whole numbers |

## Keeping the documentation true

The code is the source of truth. When you change it, update the matching file:

| You changed… | Update |
|---|---|
| `backend/app/routes.php` or a controller's fields/limits | [API.md](API.md) |
| a booking/review/account rule or the scoring | [BUSINESS_RULES.md](BUSINESS_RULES.md) |
| `backend/database/schema.sql` | [DATABASE.md](DATABASE.md), and `queries.sql` / [SQL_QUERIES.md](SQL_QUERIES.md) if a query changed |
| a setting, environment variable or constant | [CONFIGURATION.md](CONFIGURATION.md) |
| `frontend/` scripts/CSS load order or a page's files | [FRONTEND.md](FRONTEND.md) |
| a test case | [TESTING.md](TESTING.md) |
