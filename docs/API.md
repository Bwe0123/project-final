# API reference

Everything the website does after the page has loaded goes through this JSON API.
The routes are defined in [`backend/app/routes.php`](../backend/app/routes.php); every example response below was
taken from the running application. The API is the **backend** (PHP, Render); the website (`frontend/`, Vercel) is its client and
reaches it through the Vercel rewrite `/api/*` → Render, so it calls the same `/api/...` address as the pages.

## 1. Conventions

| | |
|---|---|
| **Base URL** | `/api` — e.g. `http://localhost:8000/api/adventures` locally, `https://<site>.vercel.app/api/adventures` (forwarded to Render) or `https://<service>.onrender.com/api/adventures` directly |
| **Format** | JSON in, JSON out. Send `Content-Type: application/json` with a body. Responses use UTF-8, `Cache-Control: no-store` |
| **Authentication** | PHP session cookie `TROPA_SESSION` (HttpOnly, SameSite=Lax). Log in with `POST /login`; the cookie is set automatically |
| **CSRF** | Every `POST`, `PUT`, `PATCH`, `DELETE` must send the header `X-CSRF-Token`. `GET` needs no token. See §2 |
| **Ids** | `{id}` in a path matches digits only; `/adventures/abc` is a 404 |
| **Names** | JSON fields are `camelCase` (`groupMax`), database columns are `snake_case` (`group_max`) |
| **Dates** | Input: `YYYY-MM-DD` (real calendar dates only; `2026-02-30` is rejected). Output: `date` fields as `YYYY-MM-DD`, timestamps as ISO 8601 with offset (`2026-03-10T18:30:00+05:00`) |
| **Money** | Whole tenge (₸), integers. No decimals anywhere |
| **Max body** | 6 MB (photos are sent as `data:image/...;base64,...` text). Larger → `413` |

**Who may call** (column "Access" in the tables below):

| Value | Meaning | If not satisfied |
|---|---|---|
| anyone | no login needed | — |
| user | logged in | `401 Please log in first` |
| owner | the user the record belongs to | someone else's record answers `404` (not 403), so ids can't be probed |
| admin | role `admin` | `403 Only administrators can do this` |

## 2. Calling the API from outside the browser (curl, Postman, tests)

The website itself does the same: `js/core/api.js` asks `GET /api/csrf-token` once, before its first request that changes data. A script does it by hand:

```bash
JAR=/tmp/tropa.cookies

# 1. get a token (this also creates the session cookie)
TOKEN=$(curl -s -c $JAR -b $JAR http://localhost:8000/api/csrf-token | php -r 'echo json_decode(stream_get_contents(STDIN))->csrfToken;')

# 2. log in
curl -s -c $JAR -b $JAR -X POST http://localhost:8000/api/login \
  -H "X-CSRF-Token: $TOKEN" -H 'Content-Type: application/json' \
  -d '{"email":"dana@example.com","password":"hiking2026"}'

# 3. call anything
curl -s -b $JAR http://localhost:8000/api/bookings/mine
```

The token belongs to the session and survives the login (the session id is regenerated, its data is kept).
`backend/tests/run-tests.php` does exactly this in its `Browser` class, and asks for a fresh token after logging in to be safe.

## 3. Errors

Every error has the same shape:

```json
{ "error": "Please enter a valid email, like name@mail.com", "field": "email" }
```

`error` is a message safe to show to a person. `field` is the name of the wrong request field
(the website puts the message under that input) or `null`.

| Status | When |
|---|---|
| `400` | wrong or missing input (`field` names it); a rule is broken (past date, bad status change) |
| `401` | not logged in; wrong email or password |
| `403` | missing/wrong CSRF token; logged in but not an admin; review without a completed trip |
| `404` | no such record, unknown API address, or somebody else's booking/review |
| `405` | the address exists but not with this method |
| `409` | conflict with existing data: email taken, date fully booked, review already written, DB unique/foreign-key violation |
| `413` | request body bigger than 6 MB |
| `429` | 5 wrong passwords in a row — login locked for 5 minutes |
| `500` | unexpected error (details only in the server log) |
| `503` | the database is not reachable |

## 4. Objects

**User** (`/me`, `/login`, `/register`; never contains the password hash)

```json
{
  "id": 1, "firstName": "Admin", "lastName": "Tropa", "email": "admin@tropa.kz",
  "phone": "", "birthDate": "", "photo": "", "role": "admin",
  "preferences": null, "createdAt": "2026-01-10T09:00:00+05:00"
}
```

`photo` is `""`, a site path or a `data:image/...` URL. `preferences` is `null` or the quiz answers
(see `PUT /me/preferences`).

**Adventure** (`/adventures`, `/adventures/{id}`, items of `/adventures/search`)

```json
{
  "id": 4, "title": "Shymbulak ski day with instructor", "location": "Shymbulak resort",
  "regionId": 1, "region": "Almaty city",
  "category": "snow", "categoryName": "Snow",
  "difficulty": "moderate", "days": 1, "price": 38000, "groupMax": 6,
  "months": [1, 2, 3, 12],
  "groupTypes": ["solo", "couple", "friends", "family"],
  "includes": ["Full day gondola and lift pass", "Skis or snowboard, boots, helmet"],
  "rating": 4.5, "reviewsCount": 2, "bookingsCount": 6,
  "image": "images/adventures/shymbulak.jpg",
  "short": "Full day lift pass, rental gear and two hours with an instructor.",
  "description": "We meet at the Medeu gondola at 9:00. ..."
}
```

`rating` is `null` while there are no reviews. `bookingsCount` ignores cancelled bookings.
`price` is per person, `groupMax` is the number of places on one departure date.

**Booking**

```json
{
  "id": 10001, "userId": 11, "adventureId": 4, "title": "Shymbulak ski day with instructor",
  "date": "2026-02-14", "people": 2, "gear": true, "pickup": false,
  "phone": "+7 705 771 03 92", "notes": "",
  "pricePerPerson": 38000, "total": 84000, "status": "Completed",
  "createdAt": "2026-02-01T16:30:00+05:00",
  "customerName": "Daniyar Tulegenov", "customerEmail": "daniyar.t@example.com",
  "hasReview": true
}
```

`adventureId` is `null` if the trip was deleted later; `title` and `pricePerPerson` are copies taken at
booking time. `GET /bookings/{id}` adds `history`:

```json
"history": [{ "oldStatus": null, "newStatus": "Pending", "changedAt": "2026-02-01T16:30:00+05:00",
              "changedBy": "Daniyar Tulegenov", "changedByRole": "user" }]
```

**Review**

```json
{ "id": 3, "userId": 12, "adventureId": 4, "rating": 4, "comment": "Good instructor ...",
  "createdAt": "2026-03-10T18:30:00+05:00", "updatedAt": null,
  "authorName": "Saule M.", "authorPhoto": "" }
```

## 5. Endpoints

### 5.1 Account

| Method & path | Access | Purpose |
|---|---|---|
| `GET /me` | anyone | the current user, or `null` for guests (this is **not** an error, status 200) |
| `GET /csrf-token` | anyone | `{ "csrfToken": "…" }` for non-browser clients |
| `POST /register` | anyone | create an account |
| `POST /login` | anyone | start a session |
| `POST /logout` | user | destroy the session |
| `PATCH /me` | user | edit the profile |
| `PUT /me/preferences` | user | save the quiz answers |
| `POST /password-reset` | anyone | ask for a reset link |
| `POST /password-reset/confirm` | anyone | set a new password with the link's token |

**`POST /register`** — returns the new **User** (does *not* log in; the website then sends the person to the login page).

| Field | Rule |
|---|---|
| `firstName`, `lastName` | required, ≤ 40 characters |
| `email` | required, valid format, ≤ 254; stored lower-case; must be unused (any letter case) → `409` |
| `password` | ≥ 8 characters, at least one letter and one digit (spaces count, not trimmed) |
| `phone` | optional; Kazakhstan mobile `+7 7xx xxx xx xx` or `8 7xx …`, spaces/dashes/brackets ignored |
| `birthDate` | optional; real date, age 14–110 |
| `photo` | optional; `data:image/(jpeg\|png\|webp\|gif);base64,…`, `images/…` or `https://…`; ≤ 500 000 characters |

**`POST /login`** — `{ "email", "password" }` → **User**. Wrong email *or* password → `401`
`"The email or the password is wrong"` (same text for both). Five failures lock login for 5 minutes (`429`).

**`PATCH /me`** — same fields as register, except `password` is optional (empty = keep the old one).
`photo`: key missing = keep the current photo, `""` = remove it, a value = replace it. Returns the **User**.

**`PUT /me/preferences`** — answers of the "Find my trip" quiz. Returns the **User**.

| Field | Rule |
|---|---|
| `interests` | non-empty list of category codes (`hiking`, `water`, `snow`, `horse`, `cycling`, `camping`, `roadtrip`) |
| `level` | `easy` \| `moderate` \| `hard` |
| `budget` | integer 5 000 – 120 000 |
| `length` | `day` \| `weekend` \| `long` |
| `month` | integer 1 – 12 |
| `company` | `solo` \| `couple` \| `friends` \| `family` |

**`POST /password-reset`** — `{ "email" }` → `{ "ok": true, "demoResetLink": "…" | null }`.
The answer is identical whether or not the email exists. The link is written to the server log;
`demoResetLink` contains it **only when `app.env` is not `production`** (there is no mail server).

**`POST /password-reset/confirm`** — `{ "token", "password" }` → `{ "email": "…" }`. The token is the
64-character value from the link (`forgot.html?token=…` on the website, built from the `APP_URL` setting); valid 1 hour, works once. Wrong/expired → `400`.

### 5.2 Adventures

| Method & path | Access | Purpose |
|---|---|---|
| `GET /lookups` | anyone | categories (with number of trips) and regions, for filters and forms |
| `GET /adventures` | anyone | all adventures (array of **Adventure**) |
| `GET /adventures/search` | anyone | one page of the catalog |
| `GET /home` | anyone | everything the home page shows: `numbers`, `categories`, `popular` |
| `GET /adventures/{id}` | anyone | one **Adventure** |
| `GET /adventures/{id}/similar` | anyone | up to 3 similar **Adventure**s ("You might also like"); `404` if the trip doesn't exist |
| `GET /adventures/{id}/availability?date=` | anyone | free places on a date |
| `POST /adventures` | admin | create |
| `PUT /adventures/{id}` | admin | replace all fields |
| `DELETE /adventures/{id}` | admin | delete (bookings stay with `adventureId: null`) |

**`GET /home`**

```json
{ "numbers":    { "trips": 13, "cheapest": 9000, "longest": 3 },
  "categories": [{ "code": "hiking", "name": "Hiking", "description": "lakes, canyons, glaciers", "count": 6 }],
  "popular":    [ /* 6 Adventure, best rated first */ ] }
```

**`GET /adventures/{id}/similar`** → an array of **Adventure** (the same category first, then the best rated; the trip itself is not included).

**`GET /lookups`**

```json
{ "categories": [{ "code": "hiking", "name": "Hiking", "description": "lakes, canyons, glaciers", "count": 6 }],
  "regions":    [{ "id": 3, "name": "Akmola region" }] }
```

**`GET /adventures/search`** — all parameters optional:

| Parameter | Values | Default |
|---|---|---|
| `q` | text, ≤ 100; matches title, location, region, category, short description (case-insensitive) | — |
| `category` | category code | any |
| `difficulty` | `easy` \| `moderate` \| `hard` | any |
| `maxPrice` | integer 0 – 1 000 000 (0 = any) | any |
| `month` | 1 – 12 (0 = any); trip must run that month | any |
| `sort` | `rating` \| `price-asc` \| `price-desc` \| `days` \| `popular` \| `newest` | `rating` |
| `page` | 1 – 1000 | `1` |
| `perPage` | 1 – 24 | `6` |

Filters are combined with AND. Unknown values → `400` naming the parameter.

```json
{ "items": [ /* Adventure, … */ ], "total": 13, "page": 1, "perPage": 6, "pages": 3 }
```

**`GET /adventures/{id}/availability?date=2027-01-09`**

```json
{ "date": "2027-01-09", "runsThatMonth": true, "groupMax": 6, "booked": 3, "placesLeft": 3 }
```

**`POST /adventures`, `PUT /adventures/{id}`** — body (all fields required) → **Adventure**:

| Field | Rule |
|---|---|
| `title` | 4 – 60 characters |
| `location` | ≤ 200 |
| `regionId` | id of an existing region |
| `category` | an existing category **code** (not id) |
| `difficulty` | `easy` \| `moderate` \| `hard` |
| `days` | integer 1 – 14 |
| `price` | integer 1 000 – 1 000 000 |
| `groupMax` | integer 1 – 40 |
| `months` | non-empty list of 1 – 12 |
| `groupTypes` | non-empty list of `solo` / `couple` / `friends` / `family` |
| `short` | ≤ 160 characters |
| `description` | 40 – 3 000 characters |
| `includes` | list of texts, each ≤ 200, at most 15; empty lines are dropped (may be empty) |
| `image` | link (`images/…`, `https://…`) or `data:image/…;base64,…`, ≤ 2 000 000 characters |

The four tables of a trip are saved in one transaction.

### 5.3 Reviews

| Method & path | Access | Purpose |
|---|---|---|
| `GET /adventures/{id}/reviews` | anyone | reviews, summary and what the caller may do |
| `POST /adventures/{id}/reviews` | user (completed this trip) | add a review |
| `PUT /reviews/{id}` | owner | edit own review |
| `DELETE /reviews/{id}` | owner, admin | delete |

**`GET /adventures/{id}/reviews`**

```json
{ "summary": { "average": 4.5, "total": 2, "byStars": { "5": 1, "4": 1, "3": 0, "2": 0, "1": 0 } },
  "reviews": [ /* Review, … */ ],
  "canReview": false, "currentUserId": null, "isAdmin": false }
```

`canReview` is `true` only for a logged-in user who has a **Completed** booking of this trip and has not reviewed it yet.

**`POST` / `PUT`** body: `rating` integer 1 – 5; `comment` 10 – 1 000 characters. Returns the **Review**.
Errors: `403` no completed trip · `409` already reviewed · `404` unknown trip or someone else's review.

### 5.4 Saved trips

| Method & path | Access | Purpose |
|---|---|---|
| `GET /favorites` | user | my saved trips, newest first: `[{ id, title, image, price, days, region, savedAt }]` |
| `POST /favorites/{adventureId}` | user | save → `{ "adventureId": 4, "isFavorite": true }`; saving twice is fine |
| `DELETE /favorites/{adventureId}` | user | remove → `{ "adventureId": 4, "isFavorite": false }` |

### 5.5 Bookings

| Method & path | Access | Purpose |
|---|---|---|
| `POST /bookings` | user | create a booking |
| `GET /bookings/mine` | user | my bookings (array of **Booking**) |
| `GET /bookings/{id}` | owner, admin | one **Booking** with `history` |
| `POST /bookings/{id}/cancel` | owner | cancel my booking |
| `GET /bookings?status=&q=` | admin | all bookings; `status` one of the four statuses, `q` ≤ 100 characters, matches booking id, trip title, customer name or email |
| `PATCH /bookings/{id}/status` | admin | change status: `{ "status": "Confirmed" }` |

**`POST /bookings`** → **Booking** (status `Pending`).

| Field | Rule |
|---|---|
| `adventureId` | existing trip (else `404`) |
| `date` | tomorrow … today + 1 year, in a month when the trip runs |
| `people` | integer 1 – 40 and ≤ places left on that date (else `409`, field `people`; fully booked → `409`, field `date`) |
| `gear` | boolean, `true` adds 4 000 ₸ per person |
| `pickup` | boolean, `true` adds 6 000 ₸ per group |
| `phone` | required, Kazakhstan mobile format |
| `notes` | optional, ≤ 300 characters |
| `agree` | must be `true` (cancellation rules), else `400` field `agree` |

A `total` or `price` sent by the client is **ignored**: the server counts
`price × people + gear × 4000 × people + pickup × 6000`.

**`POST /bookings/{id}/cancel`** — only for `Pending`/`Confirmed` bookings, at least 48 hours before the trip.

**`PATCH /bookings/{id}/status`** — allowed moves: `Pending → Confirmed | Cancelled`,
`Confirmed → Completed | Cancelled`. `Completed` and `Cancelled` are final; a trip can be completed
only on or after its date. Anything else → `400`. Every change is stored in the booking's `history`.

See [BUSINESS_RULES.md](BUSINESS_RULES.md) for the reasoning behind these rules.

### 5.6 Admin panel (all admin only)

| Method & path | Purpose |
|---|---|
| `GET /admin/stats` | dashboard numbers |
| `GET /admin/reports?from=&to=` | the analytical reports for a period (default: the current year); `400` with field `from` if the period is reversed, or the date is wrong |
| `GET /admin/users?q=` | users with booking statistics; `q` searches name and email |
| `PATCH /admin/users/{id}` | `{ "role": "user" \| "admin" }`; you can't change your own role (`400`) |
| `DELETE /admin/users/{id}` | delete a user with their bookings, reviews and favorites (cascade); you can't delete yourself (`400`) |
| `GET /admin/messages` | contact-form messages: unread first, then newest first |
| `PATCH /admin/messages/{id}` | `{ "isRead": true }` |
| `DELETE /admin/messages/{id}` | delete a message |
| `POST /admin/reset` | restore the original demo data (runs `backend/database/seed.sql`; **all changes are lost**) |

**`GET /admin/stats`**

```json
{ "totals":   { "users": 13, "adventures": 13, "bookings": 42, "revenue": 3021000, "unreadMessages": 2 },
  "byStatus": [{ "status": "Cancelled", "count": 4 }],
  "latest":   [ /* last 5 Booking, … */ ],
  "upcoming": [{ "date": "2026-12-12", "adventureId": 13, "title": "Kok-Zhailau meadow walk",
                 "groupMax": 15, "bookings": 1, "people": 2, "placesLeft": 13 }] }
```

`upcoming` = departures in the next 60 days. `revenue` is the sum of `total` of **Confirmed** and **Completed** bookings (Pending and Cancelled are not money yet).

**`GET /admin/reports?from=2026-01-01&to=2026-12-31`**

```json
{ "from": "2026-01-01", "to": "2026-12-31",
  "monthlyRevenue": [ /* Q8: one row per month: bookings, travellers, revenue … */ ],
  "topAdventures": [ /* Q9: top 5 by revenue */ ],
  "categoryPerformance": [ /* Q10 */ ], "topCustomers": [ /* Q11 */ ],
  "adventuresWithoutBookings": [ /* Q12 */ ], "regionSummary": [ /* Q13 (not limited by the period) */ ] }
```

See [SQL_QUERIES.md](SQL_QUERIES.md) for what each list contains. The Reports section of `admin.html` shows them (`js/pages/admin/reports.js`).

**`GET /admin/users`** item:

```json
{ "id": 1, "firstName": "Admin", "lastName": "Tropa", "email": "admin@tropa.kz", "phone": "",
  "photo": "", "role": "admin", "createdAt": "2026-01-10T09:00:00+05:00",
  "bookingsCount": 0, "totalSpent": 0, "lastTripDate": null }
```

**`GET /admin/messages`** item:

```json
{ "id": 5, "userId": null, "name": "Elena P.", "email": "elena.p@gmail.com", "topic": "I'm a guide",
  "message": "…", "isRead": false, "sentAt": "2026-11-21T11:30:00+05:00" }
```

### 5.7 Contact form

**`POST /messages`** (anyone) → `{ "ok": true }`. If the sender is logged in, the message is linked to their account.

| Field | Rule |
|---|---|
| `name` | 2 – 80 characters |
| `email` | valid email |
| `topic` | `Question about a booking` \| `Suggest a new route` \| `I'm a guide` \| `Something else` |
| `message` | 20 – 1 000 characters |

## 6. Where each endpoint is used

The JavaScript client is [`frontend/js/core/api.js`](../frontend/js/core/api.js): one function per endpoint
(`api.searchAdventures()`, `api.createBooking()`, `api.getHome()`, `api.getSimilar()`, `api.getReports()`, …). Pages never call `fetch` themselves.
