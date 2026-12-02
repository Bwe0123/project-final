# Frontend guide

Plain HTML, CSS and JavaScript — no build step, no framework, no `npm`. Open a file, change it, reload.
Everything lives in `frontend/` and is deployed to **Vercel** as static files; all data comes from the PHP API
(`backend/`) through `fetch("/api/...")`, which Vercel forwards to Render (`frontend/vercel.json`).

## 1. How a page is assembled

Every page is a static `.html` file with the same skeleton:

1. `<head>`: title, description, fonts, the three shared stylesheets and the page's own stylesheet.
2. `<body data-nav="adventures">` — `data-nav` names the active menu item (`home`, `adventures`, `recommend`,
   `about`, `profile`, `admin`, or empty).
3. `<header class="site-header" id="site-header"></header>` — filled by `js/components/layout.js`: first the menu for a
   guest (so the page doesn't jump), then, when `GET /api/me` answers, the menu for a user or admin.
4. `<main id="main">…</main>` — the page content. Pages with data have empty containers that the page script fills.
   Pages only for logged in users have `<main id="main" hidden>`; `requirePageUser()` / `requirePageAdmin()` unhide it.
5. `<footer class="site-footer" id="site-footer"></footer>` — filled by `layout.js`.
6. The `<script>` tags: **shared scripts first, then the page's own**.

All links are absolute from the site root (`/pages/details.html?id=5`, `/css/base.css`, `/images/…`), so the website
must be served from the root of its domain.

## 2. JavaScript

Scripts are classic `<script>` files, **not ES modules**, so they share one global scope and **the loading order matters**.

### Load order (shared, every page)

| # | File | Provides |
|---|---|---|
| 1 | `js/data/constants.js` | `CATEGORIES`, `DIFFICULTY`, `GROUP_TYPES`, `TRIP_LENGTHS`, `MONTHS`, `BOOKING_STATUSES`, extras' prices |
| 2 | `js/core/utils.js` | `ROOT` (`"/"`), `formatPrice`, `formatDate`, `formatSeason`, `escapeHtml`, `imageSrc`, `getParam`, `resizePhoto` |
| 3 | `js/core/api.js` | `api.*` (one function per endpoint), `ApiError`, `getCsrfToken()` |
| 4 | `js/core/auth.js` | `getCurrentUser()`, `logOut()`, `getPageAfterLogin()`, `requirePageUser()`, `requirePageAdmin()`, `redirectIfLoggedIn()` |
| 5 | `js/core/validation.js` | rule builders (`required()`, `isEmail()`, …), `validateForm`, `enableLiveValidation`, `showServerError` |
| 6–9 | `js/components/` | `avatar.js`, `toast.js`, `loader.js`, `adventure-card.js` |
| 10 | `js/components/layout.js` | builds the header and the footer, burger menu, "Log out" buttons (last of the shared files: it needs `api`, `avatarHtml`, `getCurrentUser`) |

`js/components/page-error.js` (`showPageError(status, message)`, a full-page "not found" block) is added only on the pages
that load one record by `?id=` (details, booking, confirmation). There is no shared list in one place: **each HTML
file lists its scripts**, so when you add a shared file, add it to every page.

### Page scripts

| Page | File | Stylesheet (`css/pages/`) | Scripts (after the shared ones) |
|---|---|---|---|
| Home | `index.html` | `home` | `services/recommendation`, `pages/home` |
| Catalog | `pages/adventures.html` | `catalog` | `pages/adventures` |
| Details | `pages/details.html` | `details` | `components/page-error`, `pages/details` |
| Find my trip | `pages/recommend.html` | `recommend` | `services/recommendation`, `pages/recommend` |
| Booking | `pages/booking.html` | `booking` | `components/page-error`, `pages/booking` |
| Confirmation | `pages/confirmation.html` | `booking` | `components/page-error`, `pages/confirmation` |
| Profile | `profile.html` | `profile` | `pages/profile` |
| Admin | `admin.html` | `admin` | `pages/admin/{dashboard,users,adventures,bookings,messages,reports,admin}` (`admin.js` last: it starts all sections) |
| Login / Register / Forgot | `login.html`, `register.html`, `forgot.html` | `auth` | `pages/login`, `pages/register`, `pages/forgot` |
| Contact | `pages/contact.html` | `info` | `pages/contact` |
| About, Privacy & terms | `pages/about.html`, `pages/legal.html` | `info` | — (static text) |
| Not found | `404.html` | `info` | — |

### Rules every page script follows

* **Structure:** constants → functions → start (`DOMContentLoaded` or immediate).
* **All requests go through `api`** (`js/core/api.js`). For the first non-GET request it fetches the CSRF token with
  `GET /api/csrf-token` and then adds it as the `X-CSRF-Token` header; it turns network failures and bad answers into an
  `ApiError { message, status, field }`, and uses `credentials: "same-origin"` (the API shares the site's address).
* **Pages that need a login** start with `const user = await requirePageUser();` (or `requirePageAdmin()`): a guest is sent to
  `/login.html?next=…`, a normal user who opens the admin panel to `/index.html?denied=1`. Login and register call
  `redirectIfLoggedIn()`. The server checks again on every API call, so this only saves a click.
* **Pages are built in JavaScript:** the data comes from the API, the HTML is built as a template string and every value goes
  through `escapeHtml()`. Set `document.title` when the title depends on the data.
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
  `backend/app/Core/Labels.php`. Keep them in sync; the server's copy is the one that validates.

### Where the logic lives

| Feature | File |
|---|---|
| Match scoring ([BUSINESS_RULES.md §5](BUSINESS_RULES.md#5-recommendation-algorithm-find-my-trip)) | `js/services/recommendation.js` |
| Live booking price and free places | `js/pages/booking.js` |
| Admin sections (`#dashboard`, `#users`, `#adventures`, `#bookings`, `#messages`, `#reports`, `#settings`) | `js/pages/admin/*.js`; the switch is the URL hash. Reports: `js/pages/admin/reports.js` ← `GET /api/admin/reports?from=&to=` |
| Header, footer, menu for guest / user / admin | `js/components/layout.js` |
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

1. `frontend/pages/news.html` — copy a similar page (e.g. `pages/about.html`) for the skeleton: set the `<title>`, description,
   `data-nav`, the page stylesheet and the scripts. For a page only for logged in users put `hidden` on `<main id="main">`.
2. `frontend/css/pages/news.css` — styles of the page (or reuse `info`).
3. `frontend/js/pages/news.js` — if the page needs data or interactivity: `await requirePageUser()` if needed, then `api.*` calls and the
   loader states. Add the function to `js/core/api.js` (and an endpoint to the backend) if the data doesn't exist yet.
4. Add the link to the menu in `js/components/layout.js` (`menuLinksFor()`) and to the footer.
5. Nothing to configure on Vercel: every file in `frontend/` is served as it is.
6. Add a test case for the API if the page needs a new endpoint (see [TESTING.md](TESTING.md)).

## 5. Images

```
images/adventures/   photos of the 13 trips (referenced from adventures.image)
images/brand/        logo
images/patterns/     background patterns
images/ui/           placeholder.svg, avatar-empty.svg
images/photos/       hero and page backgrounds
```

Photos are from [Unsplash](https://unsplash.com). A trip's `image` can be a path (`images/adventures/kolsai.jpg`),
an `https://` link or an uploaded `data:image/…` value; `imageSrc()` handles all three.
