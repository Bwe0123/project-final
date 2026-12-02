# Architecture — how Tropa is built

Tropa is written in **plain PHP 8 + PostgreSQL + vanilla JavaScript**, with no frameworks.
The code is split into small layers. Each layer has one job, so every file is short
and easy to explain.

## 1. The big picture

```mermaid
flowchart LR
    B["Browser<br/>HTML · CSS · JS"]

    subgraph PHP["PHP server"]
        P["Page controllers<br/>index.php, pages/*.php"]
        V["Templates<br/>app/Views"]
        F["Front controller<br/>api/index.php + Router"]
        C["Controllers<br/>app/Controllers"]
        S["Services<br/>app/Services"]
        R["Repositories<br/>app/Repositories"]
    end

    DB[("PostgreSQL<br/>13 tables")]

    B -- "page request (GET)" --> P
    P --> V
    V -- "HTML" --> B
    B -- "fetch() AJAX" --> F
    F --> C
    C --> S
    C -. "simple reads" .-> R
    S --> R
    P --> R
    R -- "SQL (PDO, prepared statements)" --> DB
    C -- "JSON" --> B
```

A request is answered in one of two ways:

| | Page request | API request (AJAX) |
|---|---|---|
| Example | `GET /pages/details.php?id=5` | `fetch("/api/adventures/search?q=lake")` |
| Entry file | the page itself (`pages/details.php`) | always `api/index.php` |
| Answer | an HTML page | JSON |
| Used for | the first view of a page, SEO, protected pages | everything that changes without reloading: search, pages, reviews, bookings, admin tables |

## 2. The layers — who does what

| Layer | Where | Its job | It never… |
|---|---|---|---|
| **Page controllers** | `index.php`, `login.php`, `pages/*.php` … | check access, load data from repositories, pick a template | write SQL or HTML |
| **Templates (views)** | `app/Views/layout`, `app/Views/pages`, `app/Views/partials` | HTML; every value is printed through `e()` | query the database, make decisions |
| **Front controller + router** | `api/index.php`, `app/Core/Router.php`, `app/routes.php` | one entry point for the API; find the controller method for `METHOD /path` | contain business rules |
| **Controllers** | `app/Controllers/*Controller.php` | 1) guard (who may call), 2) validate the input, 3) call a service / repository, return data | write SQL |
| **Services** | `app/Services/*Service.php` | business rules and transactions (price, free places, status changes, reviews only after a trip) | know about HTTP, HTML or SQL |
| **Repositories** | `app/Repositories/*Repository.php` | **all SQL of the project**, prepared statements, rows → arrays for the website | make business decisions |
| **Core** | `app/Core` | infrastructure: DB connection, request/response, session, auth, CSRF, validation, errors, views | — |
| **Frontend** | `js/` | DOM, events, `fetch`, live validation, loading / empty / error states | trusted checks — the server repeats every check |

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

### 3.3 MVC: Page Controller + Template View — `pages/*.php` + `app/Views`
Each page file is a small **controller**: it checks access, loads data and calls `View::page()`.
The **view** is a template with only HTML. The header and the footer are shared layouts, so the
menu exists in one place only.

```php
// pages/details.php — the controller
$adventure = $adventures->findById($adventureId)
    ?? throw HttpException::notFound("We couldn't find this adventure.");
View::page('details', ['title' => $adventure['title'] . ' — Tropa', 'css' => 'details'], [
    'adventure' => $adventure,
    'similar' => $adventures->findSimilar($adventure, SIMILAR_TRIPS_COUNT),
]);
```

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
* **One script per page** + shared modules (`js/core`, `js/components`), loaded in a fixed order.
* **Event delegation** — one listener on a table handles every "Edit / Delete" button inside it.
* **Debounce** — the search waits 300 ms after the last key press before asking the server.
* **Ignore late answers** — the catalog numbers its requests and shows only the newest answer.
* **Three states for every AJAX block** — loading / empty / error with "Try again" (`js/components/loader.js`).

## 4. One request from start to finish — booking a trip

1. `pages/booking.php` — `Auth::requireUserOnPage()` sends guests to the login page; the adventure
   is loaded from `AdventureRepository` and the form is rendered by `app/Views/pages/booking.php`.
2. `js/pages/booking.js` — counts the price live and asks
   `GET /api/adventures/4/availability?date=2027-01-09` how many places are left (AJAX).
3. On submit, the browser checks the form (`js/core/validation.js`) and calls `api.createBooking()`
   (`js/core/api.js`), which sends JSON with the `X-CSRF-Token` header.
4. `api/index.php` → `Csrf::verify()` → `Router` → `BookingController::store()`.
5. The controller: `Auth::requireUser()` (401 for guests) → `Validator` checks every field
   (400 with the field name) → `BookingService::createBooking()`.
6. The service opens a **transaction**, locks the trip row (`SELECT … FOR UPDATE`), checks the date
   and the free places, **counts the total itself**, inserts the booking and its first status.
7. `BookingRepository` runs the SQL with placeholders; PostgreSQL checks the constraints again.
8. The JSON answer goes back; the page opens `pages/confirmation.php?id=…&new=1`, which shows the
   booking only to its owner (or an admin).

## 5. Folder map

```
tropa-adventures/
├── index.php, login.php, register.php,     page controllers in the root
│   forgot.php, profile.php, admin.php, 404.php
├── pages/                                  more page controllers (catalog, details, booking…)
├── api/index.php                           the API front controller
├── app/                                    the PHP application (never served to the browser)
│   ├── bootstrap.php                       first file of every request: paths, autoloader, session
│   ├── config.php                          settings (+ config.local.php, + environment variables)
│   ├── helpers.php                         small template helpers: e(), url(), format_price()…
│   ├── routes.php                          all API routes in one list
│   ├── Core/                               Database, Request, Response, Router, Session, Auth,
│   │                                       Csrf, Validator, ErrorHandler, View, Labels, HttpException
│   ├── Controllers/                        Account, Adventure, Booking, Review, Favorite, Admin, Message
│   ├── Services/                           Account, Booking, Adventure, Review (business rules)
│   ├── Repositories/                       all SQL: User, Adventure, Booking, Review, Favorite,
│   │                                       Message, PasswordReset, Lookup, Report + value objects
│   └── Views/                              layout/ (header, footer), pages/, partials/
├── database/
│   ├── schema.sql                          the 13 tables with all constraints
│   ├── seed.sql                            realistic test data
│   ├── queries.sql                         every important query, ready for pgAdmin
│   ├── setup.php                           creates the user, the database, tables and data
│   ├── make-admin.php                      gives an account the admin role (or takes it away)
│   └── Dockerfile                          PostgreSQL image with the tables (for docker compose)
├── js/                                     data/ → core/ → components/ → services/ → pages/
├── css/                                    base → layout → components → pages/<page>.css
├── images/                                 brand, photos, adventures, ui
├── tests/run-tests.php                     24 automated test cases
├── docs/                                   this documentation
├── router.php                              rules for the PHP built-in server
└── .htaccess                               the same rules for Apache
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
| Don't repeat yourself | one layout for all pages, one `request()` for all API calls, one `Validator` for all forms |
| Comments explain *why*, not *what* | `// someone else's booking looks like a missing one (404), so ids can't be probed` |
| Same structure everywhere | every controller method: guard → input → action; every page script: constants → functions → start |

## 7. How to add a new feature — a recipe

Example: "show how many people saved a trip".

1. **SQL** — add `countForAdventure(int $adventureId): int` to `FavoriteRepository`.
2. **API** (if the page needs it without reloading) — add a route in `app/routes.php` and a method
   in `FavoriteController` (guard → validate → call the repository).
3. **Page** — pass the number from the page controller to the template, or call the new endpoint
   from the page script through `js/core/api.js`.
4. **Test** — add a `test('TC-25', …)` block to `tests/run-tests.php` and a row to `docs/TESTING.md`.
