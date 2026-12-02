# Testing and error handling

## 1. How to run the automated tests

```bash
php -S localhost:8000 dev-router.php     # terminal 1 (project root): website + API
php backend/tests/run-tests.php          # terminal 2: the tests
```

The script ([`backend/tests/run-tests.php`](../backend/tests/run-tests.php)) sends real HTTP requests, exactly like
the browser, and checks the status code, the message and the form field of each answer. The tests talk to the **API** (the backend); the static pages are checked by hand (§4). A few
checks also look into the database. It creates its own test user, booking and adventure and deletes
them at the end. Last run: **25 passed, 0 failed**.

## 2. Test cases

Type: **V** valid input · **I** invalid input · **M** missing data · **B** boundary case · **P** permissions / security

| ID | Area | What we do | Expected result | Type |
|---|---|---|---|---|
| TC-01 | Register | Register with correct data | 200; role `user`; no password hash in the answer; bcrypt hash `$2y$…` in the database | V |
| TC-02 | Register | Empty form; email `student@`; password `short1`; password without digits; phone `12345`; birth date tomorrow; date `2026-02-30` | 400 each time, with the wrong field named (`firstName`, `email`, `password`, `phone`, `birthDate`) | I, M |
| TC-03 | Register | The same email in CAPITAL letters | 409, field `email` | I |
| TC-04 | Login | Wrong password; unknown email; then the right password | 401 (same message both times), then 200 and `/api/me` returns the user | V, I |
| TC-05 | Catalog | Search "lake" sorted by price; filters hiking + easy + July | 3 results in ascending price; every result matches all three filters | V |
| TC-06 | Catalog | 5 per page, page 3; page 0; sort `drop_table` | right number of pages and items on the last page; 400 `page`; 400 `sort` | V, B, I |
| TC-07 | Security | Search `' OR 1=1; DROP TABLE adventures; --` | 200 with 0 results; the adventures table untouched | P |
| TC-08 | Errors | `/api/adventures/999999`, `/api/adventures/abc`, `/api/adventures/999999/similar`, an unknown API address | 404 everywhere, as JSON `{"error": …}` | I |
| TC-09 | Booking | Book as a guest | 401 | P |
| TC-10 | Booking | Date today; one year + 2 days ahead; `not-a-date`; a month out of season | 400, field `date`, "This trip doesn't run in …" | B, I |
| TC-11 | Booking | People 0; people 2.5; empty phone; terms not ticked; notes of 301 characters | 400 with fields `people`, `people`, `phone`, `agree`, `notes` | B, M |
| TC-12 | Booking | More people than free places on a date | 409, field `people`; **no rows added** to `bookings` and `booking_status_history` (transaction) | B |
| TC-13 | Booking | Valid booking with gear + pickup, and a fake `"total": 1` from the browser | 200; total = price × 2 + 4 000 × 2 + 6 000 (counted by the server); status Pending; first history row written | V, P |
| TC-14 | Booking | Cancel my booking; cancel it again | 200 Cancelled; then 400 | V, B |
| TC-15 | Permissions | Open / cancel someone else's booking; edit / delete someone else's review | 404 each time (ids can't be probed) | P |
| TC-16 | Permissions | Customer calls admin API (stats, reports, delete adventure, change status); guest calls admin API (stats, reports) and `/api/favorites` | 403; 401 | P |
| TC-17 | Reviews | Review a trip I haven't completed | 403 | P |
| TC-18 | Security | Change the profile without the CSRF token | 403 | P |
| TC-19 | Admin CRUD | Create with price 500 / no months / unknown region; create a valid one with `<script>` in the title; read it back; update; delete; read again | 400 with fields; 200 and lists saved; the title comes back unchanged as JSON text (the website shows it with `escapeHtml()`); price and months updated; deleted; 404 | V, I, P |
| TC-20 | Business rules | Admin: Confirmed → Completed for a future trip; Completed → Pending; status `Paid` | 400; 400; 400 field `status` | I |
| TC-21 | Admin | Admin deletes or demotes their own account | 400 both times | B |
| TC-22 | Security | Open `config.local.php`, `database/seed.sql`, `app/Core/Database.php`, `tests/run-tests.php`, `.gitignore` on the site address | 404 for each | P |
| TC-23 | Password reset | Ask for a link; unknown email; weak new password; set a new password; use the link again; log in | 64-char token; same "ok" for unknown email; 400; 200; 400 (works once); login works | V, I, B |
| TC-24 | Security | 5 wrong passwords, then the right one | 429 "Too many failed attempts" | P |
| TC-25 | Website API | `GET /api/home`; `GET /api/adventures/1/similar`; `GET /api/admin/reports` for a period, a reversed period and a bad date | numbers + popular trips + categories; up to 3 trips; all report tables; 400 (field `from`); 400 | V, I |

## 3. Errors and edge cases to demonstrate (and how they are handled)

### 1) Two people want the last places of a departure
*Shymbulak ski day, 9 January 2027: 6 places, 3 already booked.*
* The booking form asks `GET /api/adventures/4/availability?date=2027-01-09` and shows
  **"3 of 6 places left"**; typing 4 people shows "Only 3 places are left on this date".
* If someone sends the request anyway (or two people book at the same second), the server checks
  again **inside a transaction** after `SELECT … FOR UPDATE` locks the trip row, answers **409**, and
  nothing is saved (TC-12). The page then asks for the free places again.

### 2) The admin marks a future trip as Completed
* `BookingService::assertStatusChangeAllowed()` allows only Pending → Confirmed → Completed (or → Cancelled)
  and refuses "Completed" before the trip date: **400 "The trip hasn't happened yet, so it can't be completed"**.
  The toast shows the message and the table goes back to the real status (TC-20).

### 3) A customer changes the booking number in the address
* `GET /api/bookings/10001` for someone else's booking gives the same **404** as a booking
  that doesn't exist, and `pages/confirmation.html?id=10001` shows its "not found" message. Answering 403 would tell the attacker that booking 10001 exists (TC-15).

### 4) Wrong input in a form
* The browser shows the error under the field at once (`frontend/js/core/validation.js`). If the request is sent
  past the browser (console, Postman), the server answers **400 with the field name**, and the page puts
  the message under that field (`showServerError()`) — TC-02, TC-10, TC-11.

### 5) The database is down
* Stop PostgreSQL and open any page: `ErrorHandler` turns the connection error into a **503** with the message
  "The database is not available right now" (as JSON). The page's blocks show it with a **Try again** button.

## 4. Manual checks in the browser

| Check | How |
|---|---|
| Responsive layout | DevTools → device toolbar: 375 px (phone), 768 px (tablet), desktop; burger menu below 900 px |
| Keyboard | Tab through a page: "Skip to content" link appears first, focus is always visible, the star rating can be chosen with Tab + arrow keys |
| AJAX without reload | Catalog filters and pages, reviews (add / edit / delete), ♥ Save, booking availability, admin tables — the address bar doesn't reload the page |
| Loading / empty / error states | Throttle the network to "Slow 3G" (spinner); search "zzzz" (empty state); stop the server and click "Try again" (error state) |
| Protected pages | Log out and open `profile.html`, `admin.html`, `pages/booking.html?id=1`: you are sent to the login page and come back after logging in; as a normal user `admin.html` sends you to `index.html?denied=1` |
| Confirmation dialogs | Cancel a booking, delete a review, delete an adventure / user / message, reset demo data |
