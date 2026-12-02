# Architecture — how Tropa is built

Tropa is written in **plain PHP 8 + PostgreSQL + vanilla JavaScript**, with no frameworks.
It is **two separate projects in one repository**: `frontend/` (static website, deployed to Vercel) and
`backend/` (PHP JSON API, deployed to Render). The code is split into small layers. Each layer has one job, so every file is short
and easy to explain.

## 1. The big picture

```mermaid
flowchart LR
    B["Browser"]

    subgraph FE["Frontend — Vercel (static files)"]
        H["Pages<br/>*.html"]
        J["Scripts<br/>js/ — build the page,<br/>call the API"]
    end

    subgraph BE["Backend — Render (PHP server)"]
        F["Front controller<br/>api/index.php + Router"]
        C["Controllers<br/>app/Controllers"]
        S["Services<br/>app/Services"]
        R["Repositories<br/>app/Repositories"]
    end

    DB[("PostgreSQL<br/>13 tables")]

    B -- "GET page" --> H
    H --> J
    J -- "fetch /api/… (Vercel forwards it to Render)" --> F
    F --> C
    C --> S
    C -. "simple reads" .-> R
    S --> R
    R -- "SQL (PDO, prepared statements)" --> DB
    C -- "JSON" --> J
```

The backend **only speaks JSON**; it does not render any HTML. The website is plain static files: each
page script loads its data with `fetch()` and builds the page in the browser.

`frontend/vercel.json` has one rewrite, `/api/:path*` → `https://<service>.onrender.com/api/:path*`.
For the browser the website and the API therefore share **one address**, so the session cookie is first-party
and no CORS settings are needed. Locally `dev-router.php` (or nginx in Docker) does the same.

| | Page request | API request (AJAX) |
|---|---|---|
| Example | `GET /pages/details.html?id=5` | `fetch("/api/adventures/5")` |
| Answered by | Vercel — the static file `frontend/pages/details.html` | Render — always `backend/api/index.php` |
| Answer | an HTML file (the same for everybody) | JSON |
| Used for | the shell of a page: layout, styles, scripts | all the data and every change: search, pages, reviews, bookings, admin tables |

## 2. The layers — who does what

| Layer | Where | Its job | It never… |
|---|---|---|---|
| **Pages** | `frontend/*.html`, `frontend/pages/*.html` | the static shell of a page: `<head>`, containers, `<script>` tags | contain user data or decisions |
| **Frontend scripts** | `frontend/js/` | DOM, events, `fetch`, live validation, loading / empty / error states, client-side page guards, header and footer (`layout.js`) | trusted checks — the server repeats every check |
| **Front controller + router** | `backend/api/index.php`, `app/Core/Router.php`, `app/routes.php` | one entry point for the API; find the controller method for `METHOD /path` | contain business rules |
| **Controllers** | `backend/app/Controllers/*Controller.php` | 1) guard (who may call), 2) validate the input, 3) call a service / repository, return data | write SQL |
| **Services** | `backend/app/Services/*Service.php` | business rules and transactions (price, free places, status changes, reviews only after a trip) | know about HTTP or SQL |
| **Repositories** | `backend/app/Repositories/*Repository.php` | **all SQL of the project**, prepared statements, rows → arrays for the website | make business decisions |
| **Core** | `backend/app/Core` | infrastructure: DB connection, request/response, session, auth, CSRF, validation, errors | — |

**Rule of thumb:** a simple read goes *Controller → Repository*; anything with rules goes
*Controller → Service → Repository*.

## 3. Design patterns used

### 3.1 Front Controller — `api/index.php`
All API requests go to **one** file. It loads the app, checks the CSRF token, asks the router
for the controller and turns every error into JSON. Nothing is repeated in each endpoint.

```php
try {
    $request = Request::fromGlobals();
    Csrf::verify($request);
    $router = require APP_PATH . '/routes.php';
    Response::json($router->dispatch($request));
} catch (Throwable $error) {
    ErrorHandler::sendApiError($error);
}
```

### 3.2 Router — `app/Core/Router.php` + `app/routes.php`
A table "method + path → controller method". `{id}` matches only digits, so `/adventures/abc` is
automatically a 404, and a path that exists with another method answers **405**.

```php
$router->get('/adventures/{id}', [AdventureController::class, 'show']);
// GET /api/adventures/5  →  (new AdventureController())->show($request, 5)
```

### 3.3 Static pages + API (the website is a client of the API) — `frontend/`
Each page is an HTML shell and one script. The script asks the API for the data and builds the page; the
shared header and footer are built by `js/components/layout.js`. The backend never prints HTML, so there
is no template layer and no page controllers.

```js
// frontend/js/pages/details.js — the page script
const [adventure, similar] = await Promise.all([api.getAdventure(id), api.getSimilar(id)]);
document.title = `${adventure.title} — Tropa`;
main.innerHTML = adventureHtml(adventure, similar);   // every value goes through escapeHtml()
```

Pages that need a login call `requirePageUser()` / `requirePageAdmin()` first (`js/core/auth.js`); they send
guests to `login.html?next=…`. This is for comfort only — the API checks the user again on every request.

### 3.4 Repository — `app/Repositories`
All SQL lives here. The rest of the code calls methods with clear names:
`$bookings->findByUser($userId)`, `$reports->findMonthlyRevenue($period)`.
The base class `Repository` runs every query as a **prepared statement** and binds each value
with its type (`PDO::PARAM_INT`, `PARAM_BOOL`…), so SQL injection is impossible.

### 3.5 Service Layer — `app/Services`
Business rules are in one place and don't depend on HTTP. Example from `BookingService`:

```php
private const ALLOWED_STATUS_CHANGES = [
    'Pending' => ['Confirmed', 'Cancelled'],
    'Confirmed' => ['Completed', 'Cancelled'],
    'Completed' => [],
    'Cancelled' => [],
];
```

### 3.6 Singleton — `Database::connection()`
The whole request shares **one** PDO connection; the first call connects, the next ones reuse it.

### 3.7 Unit of work with transactions — `Database::transaction(callable)`
`BEGIN → work → COMMIT`, or `ROLLBACK` if anything throws. Used by the services wherever several
tables must change together (see [DATABASE.md](DATABASE.md#6-transactions)).

### 3.8 Value Object — `AdventureSearch`, `ReportPeriod`
Instead of passing 8 loose parameters, the controller builds one checked object from the
query string: `AdventureSearch::fromQuery($request->queryParams())`.

### 3.9 Named constructors — `HttpException::notFound()`, `::forbidden()`…
The code reads like a sentence: `throw HttpException::conflict('Only 3 places are left', 'people');`

### 3.10 Guard clauses — `Auth::requireUser()`, `Auth::requireAdmin()`
The first line of every protected controller method. If the check fails, an exception stops the
request — the rest of the method never runs.

### 3.11 Frontend patterns
* **One script per page** + shared modules (`frontend/js/core`, `js/components`), loaded in a fixed order.
* **Event delegation** — one listener on a table handles every "Edit / Delete" button inside it.
* **Debounce** — the search waits 300 ms after the last key press before asking the server.
* **Ignore late answers** — the catalog numbers its requests and shows only the newest answer.
* **Three states for every AJAX block** — loading / empty / error with "Try again" (`frontend/js/components/loader.js`).

## 4. One request from start to finish — booking a trip

1. `pages/booking.html` — an empty shell. `js/pages/booking.js` calls `requirePageUser()` (guests are sent to the
   login page), loads the adventure with `GET /api/adventures/4` and builds the form.
2. The script counts the price live and asks
   `GET /api/adventures/4/availability?date=2027-01-09` how many places are left (AJAX).
3. On submit, the browser checks the form (`js/core/validation.js`) and calls `api.createBooking()`
   (`js/core/api.js`). For the first request that changes data `api.js` fetches the token with
   `GET /api/csrf-token`, then sends JSON with the `X-CSRF-Token` header.
4. Vercel forwards `/api/bookings` to Render: `api/index.php` → `Csrf::verify()` → `Router` → `BookingController::store()`.
5. The controller: `Auth::requireUser()` (401 for guests) → `Validator` checks every field
   (400 with the field name) → `BookingService::createBooking()`.
6. The service opens a **transaction**, locks the trip row (`SELECT … FOR UPDATE`), checks the date
   and the free places, **counts the total itself**, inserts the booking and its first status.
7. `BookingRepository` runs the SQL with placeholders; PostgreSQL checks the constraints again.
8. The JSON answer goes back; the script opens `pages/confirmation.html?id=…&new=1`, which loads
   `GET /api/bookings/…` — the API shows a booking only to its owner (or an admin).

## 5. Folder map

```
tropa-adventures/
├── frontend/                               the website — deployed to Vercel (static, no build)
│   ├── index.html, login.html, register.html,
│   │   forgot.html, profile.html, admin.html, 404.html
│   ├── pages/                              catalog, details, booking, confirmation, quiz, info pages
│   ├── js/                                 data/ → core/ → components/ → services/ → pages/
│   ├── css/                                base → layout → components → pages/<page>.css
│   ├── images/                             brand, photos, adventures, ui
│   └── vercel.json                         forwards /api/... to the Render backend
├── backend/                                the API — deployed to Render (Docker)
│   ├── api/index.php                       the API front controller
│   ├── app/                                the PHP application (never served to the browser)
│   │   ├── bootstrap.php                   first file of every request: paths, autoloader, session
│   │   ├── config.php                      settings (+ config.local.php, + environment variables)
│   │   ├── helpers.php                     frontend_url() — link to a page of the website
│   │   ├── routes.php                      all API routes in one list
│   │   ├── Core/                           Database, Request, Response, Router, Session, Auth,
│   │   │                                   Csrf, Validator, ErrorHandler, Labels, HttpException
│   │   ├── Controllers/                    Account, Adventure, Booking, Review, Favorite, Admin, Message
│   │   ├── Services/                       Account, Booking, Adventure, Review (business rules)
│   │   └── Repositories/                   all SQL: User, Adventure, Booking, Review, Favorite,
│   │                                       Message, PasswordReset, Lookup, Report + value objects
│   ├── database/
│   │   ├── schema.sql                      the 13 tables with all constraints
│   │   ├── seed.sql                        realistic test data
│   │   ├── queries.sql                     every important query, ready for pgAdmin
│   │   ├── setup.php                       creates the user, the database, tables and data
│   │   ├── make-admin.php                  gives an account the admin role (or takes it away)
│   │   └── Dockerfile                      PostgreSQL image with the tables (for docker compose)
│   ├── tests/run-tests.php                 25 automated test cases (they test the API)
│   ├── Dockerfile                          PHP 8.3 + Apache image of the API
│   ├── router.php, .htaccess               rules for the PHP built-in server / Apache (API only)
│   └── config.example.php
├── docs/                                   this documentation
├── docker/nginx.conf, docker-compose.yml   the whole project locally: website + API + database
├── dev-router.php                          website + API on one address for `php -S`
└── render.yaml                             Render Blueprint (API + database)
```

## 6. Clean Code rules followed

The project follows the rules of *Clean Code* (Robert C. Martin):

| Rule | Example in the project |
|---|---|
| Names say what things do | `findAdventuresWithoutBookings()`, `assertEnoughPlaces()`, `isEmailTaken()` |
| Small functions that do one thing | `BookingService::createBooking()` calls `assertValidTripDate()`, `assertEnoughPlaces()`, `calculateTotal()` |
| One level of abstraction per function | controllers read like a recipe: guard → validate → call the service |
| No magic numbers | `FREE_CANCELLATION_DAYS = 2`, `MAX_FAILED_LOGINS = 5`, `SEARCH_DELAY = 300` |
| Errors are exceptions, not codes | `throw HttpException::notFound(...)`; one place turns them into answers (`ErrorHandler`) |
| Don't repeat yourself | one layout script for all pages, one `request()` for all API calls, one `Validator` for all forms |
| Comments explain *why*, not *what* | `// someone else's booking looks like a missing one (404), so ids can't be probed` |
| Same structure everywhere | every controller method: guard → input → action; every page script: constants → functions → start |

## 7. How to add a new feature — a recipe

Example: "show how many people saved a trip".

1. **SQL** — add `countForAdventure(int $adventureId): int` to `FavoriteRepository`.
2. **API** — add a route in `backend/app/routes.php` and a method in `FavoriteController`
   (guard → validate → call the repository).
3. **Page** — add `getFavoriteCount()` to `frontend/js/core/api.js` and show the number from the page script.
4. **Test** — add a `test('TC-26', …)` block to `backend/tests/run-tests.php` and a row to `docs/TESTING.md`.
