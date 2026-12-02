# Frontend guide

Plain HTML, CSS and JavaScript — no build step, no framework, no `npm`. Open a file, change it, reload.

## 1. How a page is assembled

1. A **page controller** (`index.php`, `pages/*.php`, …) checks access, loads data and calls `View::page()`.
2. `app/Views/layout/header.php` prints `<head>` (title, description, **`<meta name="csrf-token">`**, fonts,
   the three shared stylesheets, the page's stylesheet) and the menu. `<body data-root="…">` carries the
   site's base address for JavaScript.
3. `app/Views/pages/<name>.php` prints the content (every value through `e()`).
4. `app/Views/layout/footer.php` prints the footer and the `<script>` tags: **shared scripts first, then the page's own**.

Assets are linked with `asset('css/base.css')`, which adds `?v=<file modification time>`, so a changed file is never served from the browser cache.

## 2. JavaScript

Scripts are classic `<script>` files, **not ES modules**, so they share one global scope and **the loading order matters**.

### Load order (shared, every page)

| # | File | Provides |
|---|---|---|
| 1 | `js/data/constants.js` | `CATEGORIES`, `DIFFICULTY`, `GROUP_TYPES`, `TRIP_LENGTHS`, `MONTHS`, `BOOKING_STATUSES`, extras' prices |
| 2 | `js/core/utils.js` | `ROOT`, `formatPrice`, `formatDate`, `formatSeason`, `escapeHtml`, `imageSrc`, `getParam`, `resizePhoto` |
| 3 | `js/core/api.js` | `api.*` (one function per endpoint), `ApiError` |
| 4 | `js/core/auth.js` | `getCurrentUser()`, `logOut()`, `getPageAfterLogin()` |
| 5 | `js/core/validation.js` | rule builders (`required()`, `isEmail()`, …), `validateForm`, `enableLiveValidation`, `showServerError` |
| 6–10 | `js/components/` | `avatar.js`, `toast.js`, `loader.js`, `adventure-card.js`, `header.js` |

The list is `$sharedScripts` in `footer.php`. Add a new shared file there, in the right place.

### Page scripts

| Page | Controller | Stylesheet (`css/pages/`) | Scripts |
|---|---|---|---|
| Home | `index.php` | `home` | `services/recommendation`, `pages/home` |
| Catalog | `pages/adventures.php` | `catalog` | `pages/adventures` |
| Details | `pages/details.php` | `details` | `pages/details` |
| Find my trip | `pages/recommend.php` | `recommend` | `pages/recommend`, `services/recommendation` |
| Booking | `pages/booking.php` | `booking` | `pages/booking` |
| Confirmation | `pages/confirmation.php` | `booking` | — (rendered on the server) |
| Profile | `profile.php` | `profile` | `pages/profile` |
| Admin | `admin.php` | `admin` | `pages/admin/{dashboard,users,adventures,bookings,messages,admin}` (`admin.js` last: it starts all sections) |
| Login / Register / Forgot | `login.php`, `register.php`, `forgot.php` | `auth` | `pages/login`, `pages/register`, `pages/forgot` |
| Contact | `pages/contact.php` | `info` | `pages/contact` |
| About, Privacy & terms | `pages/about.php`, `pages/legal.php` | `info` | — |

### Rules every page script follows

* **Structure:** constants → functions → start (`DOMContentLoaded` or immediate).
* **All requests go through `api`** (`js/core/api.js`). It adds the CSRF header for non-GET requests, turns
  network failures and bad answers into an `ApiError { message, status, field }`, and uses `credentials: "same-origin"`.
* **Three states for every block that loads data:** loading → empty → error with "Try again" (`js/components/loader.js`:
  `showLoading`, `showEmpty`, `showError`, and the `showTable*` twins).
* **Forms:** define rules → `enableLiveValidation(form, rules)` → on submit `validateForm()` → send →
  on `ApiError` call `showServerError(form, alertBox, error)`, which puts the message under the field the server named.
  The server repeats every check, so these rules are for speed only.
* **User text in HTML** goes through `escapeHtml()` or `textContent`, never raw `innerHTML` (XSS).
* **Catalog extras:** debounce 300 ms on the search box; request numbering so a late answer to an old search is ignored;
  filters are mirrored into the address bar (`?category=water&page=2`) so a filtered list can be shared.
* **Event delegation** in tables: one listener per table, buttons carry `data-*` attributes.
* **Fixed lists** (categories, difficulty, months) are duplicated in `js/data/constants.js` and
  `app/Core/Labels.php`. Keep them in sync; the server's copy is the one that validates.

### Where the logic lives

| Feature | File |
|---|---|
| Match scoring ([BUSINESS_RULES.md §5](BUSINESS_RULES.md#5-recommendation-algorithm-find-my-trip)) | `js/services/recommendation.js` |
| Live booking price and free places | `js/pages/booking.js` |
| Admin sections (`#dashboard`, `#users`, `#adventures`, `#bookings`, `#messages`, `#reports`, `#settings`) | `js/pages/admin/*.js`; the switch is the URL hash |
| Photo upload (resize in the browser before sending) | `resizePhoto()` in `js/core/utils.js` |

## 3. CSS

Load order = cascade order:

| File | Contains |
|---|---|
| `css/base.css` | CSS variables (colours, `--radius`, `--shadow`, fonts), reset, typography |
| `css/layout.css` | container, header and menu (burger below 900 px), footer, grids |
| `css/components.css` | buttons, cards, forms, badges, tables, panels, loader, pagination, toast |
| `css/pages/<page>.css` | styles of one page only |

Conventions: colours, radius, shadow and fonts come from variables in `base.css` (`--pine`, `--moss`, `--rust`, `--sand`, `--paper`, `--ink`, `--error`, `--success`, `--radius`, `--font-head`, …); use them instead of hard-coded values.
Responsive breakpoints: **1080 px**, **900 px** (menu becomes a burger; the admin side menu becomes a scrollable bar),
**640 px** (grids collapse to one column; tables scroll inside `.table-wrap`).
Fonts: Bitter (headings) and Source Sans 3 (text) from Google Fonts.

### Accessibility checklist for new pages

* Every input has a `<label>`; errors are connected with `aria-invalid` and shown with `role="alert"`.
* Use semantic elements (`header`, `nav`, `main`, `section`, `footer`) and keep headings in order.
* Images have `alt` and `loading="lazy"`; toggles use `aria-pressed`; the current menu item has `aria-current`.
* Everything works with the keyboard; the focus outline stays visible; the "Skip to content" link stays first.

## 4. Adding a new page — a recipe

1. `pages/news.php` — page controller: `require __DIR__ . '/../app/bootstrap.php';`, guard if needed, `View::page('news', ['title' => …, 'css' => 'news', 'nav' => '…', 'scripts' => ['js/pages/news.js']], $data)`.
2. `app/Views/pages/news.php` — HTML only.
3. `css/pages/news.css` — styles of the page (or reuse `info`).
4. `js/pages/news.js` — only if the page needs AJAX or interactivity; use `api.*` and the loader states.
5. Add the link to `app/Views/layout/header.php` (and the footer). `.htaccess` and `router.php` need no change: existing files are served as they are.
6. Add a test case if the page has access rules (see [TESTING.md](TESTING.md)).

## 5. Images

```
images/adventures/   photos of the 13 trips (referenced from adventures.image)
images/brand/        logo
images/patterns/     background patterns
images/ui/           placeholder.svg, avatar-empty.svg
images/photos/       hero and page backgrounds
```

Photos are from [Unsplash](https://unsplash.com). A trip's `image` can be a path (`images/adventures/kolsai.jpg`),
an `https://` link or an uploaded `data:image/…` value; `image_src()` / `imageSrc()` handle all three.
