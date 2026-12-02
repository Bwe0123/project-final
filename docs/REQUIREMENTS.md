# End-term requirements → where they are in Tropa

Every requirement of the end-term task, where it is implemented and how to show it.

## 1. Website structure and functionality

| Requirement | Where / how to show |
|---|---|
| Complete, fully functional website | 14 pages + 404 page, everything works with the PostgreSQL database |
| At least 8–10 connected pages | Home, Adventures (catalog), Details, Booking, Confirmation, Find my trip, About, Contact, Privacy & terms, Login, Register, Forgot password, My profile, Admin panel (7 sections) |
| Consistent navigation, header, main, footer | one layout for all pages: `app/Views/layout/header.php` and `footer.php` |
| Unified design, responsive layout | `css/base.css` (colours as variables) → `layout.css` → `components.css` → `pages/*.css`; breakpoints 1080 / 900 / 640 px; burger menu |
| Search, filtering, sorting, pagination | Catalog: text search + activity + difficulty + max price + month, 6 sort orders, pages of 6 — done in SQL (`AdventureRepository::search`), shown without reload. Admin: user search, booking search + status filter |
| User and administrator interfaces with different permissions | guest / user / admin menus are built on the server; `profile.php` for users, `admin.php` for admins only; every API call checks the role |

## 2. HTML and CSS

| Requirement | Where / how to show |
|---|---|
| Valid semantic HTML | `header`, `nav`, `main`, `section`, `article`, `aside`, `footer`, `dl`, `fieldset/legend`, `dialog`, `details/summary`, headings in order |
| Consistent, reusable CSS | buttons, cards, forms, badges, tables, panels, loader, pagination in `css/components.css` |
| Responsive design | open DevTools device toolbar; grids collapse to 1 column, the admin side menu becomes a scrollable bar |
| Accessible forms, labels, buttons, navigation | every input has a `<label>`; errors are linked with `aria-invalid`; `role="alert"` / `aria-live` for messages; "Skip to content" link; visible focus outline; `aria-current` in menus; `aria-pressed` on ♥ Save |
| Images, tables, lists | photos with `alt`, `loading="lazy"`; tables in `.table-wrap` (scroll on phones); lists for includes, reviews, saved trips |

## 3. PHP

| Requirement | Where / how to show |
|---|---|
| Registration, login, logout, profile management | `AccountController` + `AccountService`; pages `register.php`, `login.php`, `profile.php` (edit name, email, phone, birth date, photo, password) |
| Server-side validation and error handling | `app/Core/Validator.php` (every field, with the field name in the error); `app/Core/ErrorHandler.php` |
| Dynamic content from the database | Home (numbers, categories, popular trips), Details (trip, similar trips), Catalog filters, Booking summary, Confirmation, Admin reports — rendered by PHP; the rest through the JSON API |
| Complete CRUD for the main entities | **Adventures**: create / read / update / delete (admin). **Bookings**: create, read, cancel, status update. **Reviews**: create / read / update / delete. **Users**: register, read, update profile, change role, delete. **Messages**: create, read, mark read, delete. **Favorites**: add / list / remove |
| Session management and role-based access control | `app/Core/Session.php`, `app/Core/Auth.php` (`requireUser`, `requireAdmin`, page guards) |
| Business logic specific to the project | `BookingService` (price, season, free places per date, status rules, 48-hour cancellation), `ReviewService` (only after a completed trip), the recommendation quiz |
| Invalid requests and database errors | 400 / 401 / 403 / 404 / 405 / 409 / 413 / 429 as JSON; PostgreSQL errors → 409 / 400 / 503 (`ErrorHandler::fromDatabaseError`); error page for pages |

## 4. Database and advanced SQL

| Requirement | Where / how to show |
|---|---|
| At least 8 related tables | **13 tables** — [DATABASE.md](DATABASE.md), ER diagram |
| PK, FK, relationships, integrity constraints | `database/schema.sql`: primary keys, foreign keys with CASCADE / SET NULL / RESTRICT, UNIQUE, CHECK |
| Realistic test data | `database/seed.sql`: 12 users, 13 real routes, 41 bookings over 2026–2027, 25 reviews |
| INSERT, SELECT, UPDATE, DELETE | Part 1 of `database/queries.sql`; all repositories |
| ≥ 8 non-trivial queries (JOIN, LEFT JOIN, subqueries, aggregates, GROUP BY/HAVING, filters, dates, reports) | **14 queries** — [SQL_QUERIES.md](SQL_QUERIES.md) has a coverage table |
| ≥ 3 queries with several tables + aggregates | Q1, Q5, Q7, Q9, Q10, Q11, Q13 |
| Transaction | booking, status change, cancellation, saving an adventure, password reset, demo reset — [DATABASE.md §6](DATABASE.md#6-transactions) |
| Results displayed in the application | Admin → Dashboard and Reports, catalog, details page, admin users table |

## 5. JavaScript, DOM and events

| Requirement | Where / how to show |
|---|---|
| At least 3 functional JavaScript features | 1) catalog search / filters / pages, 2) recommendation quiz, 3) booking form with live price and free places, 4) reviews, 5) ♥ Save, 6) admin CRUD dialog, 7) profile editing with photo resize |
| DOM manipulation | cards, tables, review list, pagination built from JSON; removing a saved trip removes its row; toasts |
| Event handling | `submit`, `input` (debounced search), `change` (selects, checkboxes, status selects), `click` with event delegation, `hashchange` (admin sections), `keydown` (Escape closes the menu) |
| Client-side form validation | `js/core/validation.js` — rules per field, live validation on blur / input, messages under the fields |
| Dynamic search / filter / sort without reload | catalog (`js/pages/adventures.js`), admin users and bookings search |
| Success, error messages, confirmation dialogs | toasts, form alerts, `confirm()` before cancelling / deleting / resetting |
| Works with the real data | everything comes from PostgreSQL through the API |

## 6. AJAX, JSON and web services

| Requirement | Where / how to show |
|---|---|
| ≥ 2 asynchronous operations with Fetch | every API call in `js/core/api.js` uses `fetch` — 39 endpoints |
| Data exchange PHP ↔ JS in JSON | request bodies and answers are JSON (`Request::readJsonBody`, `Response::json`) |
| ≥ 1 PHP endpoint returning structured JSON | e.g. `GET /api/adventures/search` → `{items, total, page, perPage, pages}`; `GET /api/admin/stats`; full list in `app/routes.php` |
| Loading indicators, success, empty results, errors | `js/components/loader.js`: spinner, empty note, error with "Try again" — catalog, reviews, saved trips, admin tables |
| Part of the page updates without reloading | adding a review updates the list and the average; ♥ Save; catalog pages; admin status changes refresh the table and the dashboard |

## 7. Web security

See [SECURITY.md](SECURITY.md) — prepared statements, bcrypt, validation, XSS escaping, CSRF tokens,
server-side permission checks, other users' data → 404, session settings, logout, login throttling,
private files. Tested by TC-07, TC-15, TC-16, TC-18, TC-19, TC-22, TC-24.

## 8. Testing and error handling

See [TESTING.md](TESTING.md) — 24 automated test cases (valid, invalid, missing, boundary, permissions),
5 explained edge cases, a manual checklist. Run: `php tests/run-tests.php`.

## 9. Deployment and submission

| Requirement | Where |
|---|---|
| Complete source code | this folder (PHP, HTML templates, CSS, JS) |
| Database schema, test data, migration scripts | `database/schema.sql`, `database/seed.sql`, `database/setup.php`, `database/queries.sql` |
| Images, assets, libraries | `images/`; fonts from Google Fonts; no other libraries |
| Deployed website + database | instructions in [DEPLOYMENT.md](DEPLOYMENT.md) (Docker / Render / any PHP + PostgreSQL hosting) |
| Setup instructions and test accounts | [README.md](../README.md) |
| Repository / development history | put the folder in a git repository and commit by features (see README) |
