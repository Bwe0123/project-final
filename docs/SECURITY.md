# Web security

Every row: the threat, how Tropa protects against it, where the code is, and which automated
test proves it (see [TESTING.md](TESTING.md)).

| Requirement | How it is done | Code | Test |
|---|---|---|---|
| **Prepared statements** | Every query has placeholders (`:email`); values are bound separately with their type. No user text is ever glued into SQL. Sort orders come from a fixed list. | `app/Repositories/Repository.php` (`run()`, `pdoType()`), `AdventureRepository::SORT_ORDERS` | TC-07 |
| **SQL injection** | Follows from the above. `' OR 1=1; DROP TABLE adventures; --` in the search is just text that matches nothing. | same | TC-07 |
| **Password hashing** | `password_hash()` (bcrypt with a random salt) on register / profile change / reset; `password_verify()` on login. The hash is selected only by `findByEmailWithPasswordHash()` and never sent to the browser. | `AccountService`, `UserRepository` | TC-01 |
| **XSS (cross-site scripting)** | PHP templates print every value with `e()` (`htmlspecialchars`). JavaScript puts user text into the page only through `escapeHtml()` or `textContent`. Uploaded photos must be a complete `data:image/…;base64,…` value. Data for scripts is passed with `json_for_script()`. | `app/helpers.php`, `js/core/utils.js`, `Validator::optionalImage()` | TC-19 |
| **CSRF (cross-site request forgery)** | A random token per session in `<meta name="csrf-token">`; `api.js` sends it in `X-CSRF-Token`; every POST/PUT/PATCH/DELETE without the right token gets 403. Compared with `hash_equals()`. | `app/Core/Csrf.php`, `js/core/api.js` | TC-18 |
| **Server-side validation** | Every field is checked again on the server (`Validator`), whatever the browser did. Errors name the field (`{"error": "...", "field": "email"}`). | `app/Core/Validator.php`, all controllers | TC-02, TC-10, TC-11 |
| **Permissions checked on the server** | Guards at the top of every protected method: `Auth::requireUser()` → 401, `Auth::requireAdmin()` → 403. Pages: `requireUserOnPage()` / `requireAdminOnPage()` redirect. Hiding a menu link is never the only protection. | `app/Core/Auth.php`, controllers, `admin.php`, `profile.php` | TC-09, TC-16 |
| **Other users' data** | A booking / review is loaded and then checked: owner or admin only. Someone else's record answers **404 (not 403)**, so nobody can find out which ids exist. | `BookingService::findVisibleBooking()`, `cancelByCustomer()`, `ReviewService` | TC-15 |
| **Business rules on the server** | The total price is counted on the server (a price sent by the browser is ignored); free places, season and status changes are checked in `BookingService`. | `BookingService` | TC-12, TC-13, TC-20 |
| **Session management** | HttpOnly + SameSite=Lax cookie (Secure on HTTPS), strict mode, new session id after login (stops session fixation), forgotten after 2 hours without activity. The user is re-read from the database on every request, so a deleted account or a changed role works at once. | `app/Core/Session.php`, `Auth::logIn()` | TC-04 |
| **Logout** | Deletes the session data on the server and the cookie in the browser. | `Session::destroy()`, `AccountController::logOut()` | — |
| **Password guessing** | 5 wrong passwords → login locked for 5 minutes (429). The same message for "no such email" and "wrong password", so emails can't be checked one by one. | `AccountService::logIn()` | TC-04, TC-24 |
| **Password reset** | Random 64-character token, only its SHA-256 hash is stored, valid 1 hour, works once. The answer is the same whether the email exists or not. | `AccountService`, `PasswordResetRepository` | TC-23 |
| **Open redirect** | `?next=` after login accepts only pages of this site (no `//`, `:` or leading `/`). | `next_page_after_login()`, `js/core/auth.js` | — |
| **Private files** | `router.php` / `.htaccess` answer 404 for `app/`, `database/`, `tests/`, `docs/`, `config.local.php`, dot-files. | `router.php`, `.htaccess`, `app/.htaccess` | TC-22 |
| **Secrets** | The database password is in `config.local.php` (in `.gitignore`) or in environment variables on a hosting, never in the code. | `app/config.php` | — |
| **Least privilege** | The website connects as `tropa_app`, which can change rows but can't drop or alter tables. | `database/setup.php` | see DATABASE.md §7 |
| **Error details** | Visitors get a short message; the technical details go to the server log. `display_errors` is off. | `app/Core/ErrorHandler.php` | TC-08 |
| **Database errors** | Wrong data that reaches PostgreSQL (unique / check / foreign key violations) becomes 409 / 400 with a clear message; a database that is down shows a 503 page. | `ErrorHandler::fromDatabaseError()` | — |

## Known limits (good to mention honestly)

* The login lock is kept in the session, so a bot that throws away its cookie can keep trying.
  A real website would also count attempts per IP address in the database.
* In development mode the password reset link is shown on the page (there is no mail server).
  With `'env' => 'production'` it is only written to the server log.
* HTTPS is the job of the hosting; the session cookie becomes `Secure` automatically on HTTPS.
