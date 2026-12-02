# Business rules

The rules of the product in one place: who can do what, how a booking works, how the match score is
counted. Each rule says **where it is enforced**, because the browser is never trusted: every rule
lives on the server, and the JavaScript only repeats it to give a faster answer.

## 1. Roles and permissions

There are three kinds of visitor. The role is stored in `users.role` (`user` / `admin`) and read from
the database on **every** request, so a changed role works immediately.

| Action | Guest | User | Admin |
|---|:---:|:---:|:---:|
| Browse the catalog, trip details, reviews, About, Contact | ✓ | ✓ | ✓ |
| Take the "Find my trip" quiz (results shown instantly) | ✓ | ✓ | ✓ |
| Send a message through the contact form | ✓ | ✓ | ✓ |
| Register, log in, reset a password | ✓ | — | — |
| Save the quiz answers to the profile | — | ✓ | ✓ |
| Save trips (♥), edit own profile | — | ✓ | ✓ |
| Book a trip, see and cancel **own** bookings | — | ✓ | ✓ |
| Write / edit / delete **own** review (after a completed trip) | — | ✓ | ✓ |
| See **any** booking | — | — | ✓ |
| Delete **any** review (moderation; admins cannot edit reviews) | — | — | ✓ |
| Create / edit / delete trips | — | — | ✓ |
| Change booking status, manage users and messages, see reports, reset demo data | — | — | ✓ |

**Enforcement:** `Auth::requireUser()` (401) and `Auth::requireAdmin()` (403) are the first line of
each protected controller method of the API. The static pages also send guests away (`requirePageUser()` / `requirePageAdmin()` in
`frontend/js/core/auth.js`) and the menu is built per role, but hiding a link is never the protection.
**Tests:** TC-09, TC-15, TC-16.

Two safety rules for administrators: an admin **cannot change the role** or **delete the account of
themselves** (so the last admin can't lock everyone out) — TC-21. To make the first admin use
`php backend/database/make-admin.php <email>`.

## 2. Accounts

| Rule | Value | Where |
|---|---|---|
| Email | unique in any letter case; stored lower-case | `users_email_unique ON lower(email)`, `Validator::email()` |
| Password | ≥ 8 characters, letters **and** digits; stored as a bcrypt hash | `Validator::password()`, `AccountService` |
| Phone | Kazakhstan mobile: `+7 7xx xxx xx xx` or `8 7xx …` | `Validator::optionalPhone()` |
| Age | 14 – 110 years, if a birth date is given | `Validator::optionalBirthDate()` |
| Wrong password | 5 in a row → login locked for 5 minutes (per session) | `AccountService` (`MAX_FAILED_LOGINS`, `LOGIN_LOCK_SECONDS`) |
| Session | forgotten after 2 hours without activity | `Session::IDLE_TIMEOUT_SECONDS` |
| Password reset | one-time link, valid 1 hour; the same answer for known and unknown emails | `AccountService` |
| Deleting a user | removes their bookings, reviews, favorites, reset links; keeps their messages | foreign keys, [DATABASE.md §4](DATABASE.md#4-what-happens-on-delete-foreign-key-rules) |

## 3. Bookings

### 3.1 Creating a booking

A booking is **a date of a trip for a number of people**. Rules, checked in this order by
`BookingService::createBooking()` inside one transaction:

1. The trip exists (else `404`).
2. **Date:** tomorrow or later; at most one year ahead; the date's month is one of the months the trip runs.
3. **Places:** every trip has `group_max` places per departure date, shared by all bookings of that
   date (Pending, Confirmed and Completed count; Cancelled do not). `people` must not exceed what is left.
4. The booking is saved with status `Pending`, and the first line of the status history is written.
5. The phone is stored in the profile if the profile has none yet.

Two people booking the last places at the same moment are served one after another: the trip row is
locked with `SELECT … FOR UPDATE`. If any step fails, **nothing** is saved (TC-12).

### 3.2 Price

```
total = price × people
      + (gear   ? 4 000 × people : 0)      // equipment rental, per person
      + (pickup ? 6 000          : 0)      // transfer from the city, per group
```

All amounts are tenge. The server counts the total itself (`BookingService::calculateTotal`);
a price sent by the browser is ignored (TC-13). The trip's title and price are **copied** into the
booking, so later price changes or deleting the trip don't change old bookings.
The JavaScript shows the same formula live (`frontend/js/pages/booking.js`, constants in `frontend/js/data/constants.js`).

### 3.3 Statuses

```mermaid
stateDiagram-v2
    [*] --> Pending : customer books
    Pending --> Confirmed : admin confirms
    Pending --> Cancelled : customer or admin
    Confirmed --> Completed : admin, on/after the trip date
    Confirmed --> Cancelled : customer or admin
    Completed --> [*]
    Cancelled --> [*]
```

| Rule | Detail |
|---|---|
| Moves only forward | `Completed` and `Cancelled` are final (TC-20) |
| `Completed` | only on or after the trip date |
| Who | the **customer** can only cancel; the **admin** makes every other change |
| Customer cancellation | own booking, status `Pending` or `Confirmed`, **at least 48 hours** before the trip (`FREE_CANCELLATION_DAYS = 2`). Later: "Please call the guide" |
| History | each change is written to `booking_status_history` (old status, new status, who, when) **in the same transaction** |
| Money in reports | revenue counts only `Confirmed` and `Completed` bookings |

## 4. Reviews

* You can review a trip **only after you completed it** (a `Completed` booking of that trip) → otherwise `403` (TC-17).
* One review per person per trip (`UNIQUE (user_id, adventure_id)`) → a second one is `409`; edit instead.
* Rating 1 – 5 stars, comment 10 – 1 000 characters.
* Author: edit and delete. Admin: delete only. Someone else's review answers `404`.
* A trip's `rating` is the average of its reviews, rounded to one decimal; `null` without reviews.

## 5. Recommendation algorithm ("Find my trip")

The main feature. It runs **in the browser** ([`frontend/js/services/recommendation.js`](../frontend/js/services/recommendation.js)):
the quiz page loads all adventures once (`GET /adventures`), scores every one of them and shows the
results at once, without a request per answer. The pure logic has no HTML.

### 5.1 The quiz

| Question | Field | Values |
|---|---|---|
| Which activities do you like? | `interests` | one or more of the 7 categories |
| Your fitness level | `level` | `easy` · `moderate` · `hard` |
| Budget per person | `budget` | 5 000 – 120 000 ₸ |
| How long? | `length` | `day` (1 day) · `weekend` (2–3 days) · `long` (3+ days) |
| When? | `month` | 1 – 12 |
| Who is going? | `company` | `solo` · `couple` · `friends` · `family` |

Logged-in users' answers are saved (`PUT /api/me/preferences`) and used on the home page for
"personal picks" and to pre-fill the quiz next time.

### 5.2 Scoring — 100 points

Each trip is checked against the answers. Every check gives points and a short reason shown on the card.

| Check | Condition | Points |
|---|---|---:|
| **Activity** (max 35) | trip's category is among the picked ones | 35 |
| | otherwise | 0 |
| **Difficulty** (max 20) | same as the user's level | 20 |
| | easier than the user's level | 13 |
| | one step harder | 6 |
| | two steps harder | 0 |
| **Budget** (max 20) | price ≤ budget | 20 |
| | over budget by up to 15 % of the budget | 8 |
| | over by more | 0 |
| **Trip length** (max 10) | days inside the chosen range | 10 |
| | one day outside the range | 5 |
| | further away | 0 |
| **Season** (max 10) | trip runs in the chosen month | 10 |
| | trip does **not** run that month | **−30** |
| **Group** (max 5) | trip suits the chosen group | 5 |
| | otherwise | 0 |

`percent = clamp(sum of points, 0, 100)`. Trips are sorted by `percent`, ties by rating (higher first).
The season penalty is deliberately harsh: a trip you cannot go on in your month sinks to the bottom.

Reasons are sorted good → ok → bad and printed on the card ("Fits your budget", "Doesn't run in July
(Dec–Mar)"). Labels: **≥ 80 %** "Great match" · **≥ 60 %** "Good match" · otherwise "Worth a look".
The quiz result page shows only trips with `MIN_MATCH_TO_SHOW = 45` % or more (best first, at most 6; the home page shows the top 3 as personal picks).
If **nothing** reaches 45 %, it says "Nothing fits perfectly" and shows the 3 closest trips anyway.

**Worked example.** Answers: hiking, moderate, 20 000 ₸, weekend, July, friends. Trip: *Big Almaty Lake
sunrise hike* (trip id 3) — hiking, moderate, 14 000 ₸, 1 day, runs May–October, suits solo, couple and friends.
Activity 35 + difficulty 20 + budget 20 + length 0 (1 day is outside 2–3) + season 10 + group 5 = **90 % — Great match**.

## 6. Search, filtering and sorting (catalog)

Done by the server in SQL (`AdventureRepository::search`), shown without reloading the page.
Parameters and their limits: [API.md §5.2](API.md#52-adventures). The six sort orders:

| `sort` | Order |
|---|---|
| `rating` | best average rating, then most reviews |
| `price-asc` / `price-desc` | cheapest / most expensive first |
| `days` | shortest first, then cheapest |
| `popular` | most non-cancelled bookings first |
| `newest` | most recently added first |

The sort name picks one of **fixed** ORDER BY texts from a list; the browser's value is never glued into the SQL.
"Similar trips" on the details page: the same category first, then the best rated.

## 7. Admin reports

Loaded from `GET /api/admin/reports` and shown in the Reports section of `admin.html` for a chosen period (`?from=YYYY-MM-DD&to=YYYY-MM-DD`, default:
the current year; start after end → error message). Every report is one SQL query — see
[SQL_QUERIES.md](SQL_QUERIES.md): monthly bookings and revenue (Q8), top trips by revenue (Q9),
performance per activity with % cancelled (Q10), customers who spent more than the average (Q11),
trips nobody booked (Q12), regions including empty ones (Q13).

## 8. Limits at a glance

| What | Limit |
|---|---|
| People per booking | 1 – 40 |
| Places per departure | 1 – 40 per trip (`group_max`) |
| Trip length | 1 – 14 days |
| Trip price | 1 000 – 1 000 000 ₸ per person |
| Booking horizon | tomorrow … 1 year |
| Booking notes | 300 characters |
| Review comment | 10 – 1 000 characters |
| Contact message | 20 – 1 000 characters |
| Included items per trip | 15, each ≤ 200 characters |
| Profile photo | 500 000 characters of `data:` URL (the browser shrinks it first) |
| Trip photo | 2 000 000 characters |
| Catalog page size | 6 (default), up to 24 |
