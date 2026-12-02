# Database — PostgreSQL

* **DBMS:** PostgreSQL 14 or newer (developed on PostgreSQL 19).
* **Database:** `tropa`, **13 related tables**.
* **Files:** [`backend/database/schema.sql`](../backend/database/schema.sql) (tables and constraints),
  [`backend/database/seed.sql`](../backend/database/seed.sql) (test data),
  [`backend/database/queries.sql`](../backend/database/queries.sql) (the queries of the app, ready for pgAdmin),
  [`backend/database/setup.php`](../backend/database/setup.php) (creates everything in one command).

## 1. ER diagram

```mermaid
erDiagram
    users ||--o{ bookings : "makes"
    users ||--o{ reviews : "writes"
    users ||--o{ favorites : "saves"
    users ||--o{ messages : "sends (optional)"
    users ||--o{ password_resets : "requests"
    users ||--o{ booking_status_history : "changes (optional)"
    regions ||--o{ adventures : "has"
    categories ||--o{ adventures : "groups"
    adventures ||--o{ adventure_months : "runs in"
    adventures ||--o{ adventure_group_types : "suits"
    adventures ||--o{ adventure_includes : "includes"
    adventures ||--o{ bookings : "is booked (SET NULL on delete)"
    adventures ||--o{ reviews : "gets"
    adventures ||--o{ favorites : "is saved"
    bookings ||--o{ booking_status_history : "has"

    users {
        int id PK
        varchar email UK "unique in any letter case"
        varchar password_hash "bcrypt"
        varchar role "user | admin"
        jsonb preferences "quiz answers"
    }
    adventures {
        int id PK
        int region_id FK
        int category_id FK
        varchar difficulty "easy | moderate | hard"
        smallint days "1-14"
        int price "1000-1000000"
        smallint group_max "places per date"
    }
    bookings {
        int id PK "starts at 10001"
        int user_id FK
        int adventure_id FK "NULL if the trip was deleted"
        date trip_date
        smallint people
        int price_per_person
        int total "counted by the server"
        varchar status "Pending | Confirmed | Completed | Cancelled"
    }
    reviews {
        int id PK
        int user_id FK
        int adventure_id FK
        smallint rating "1-5"
    }
    favorites {
        int user_id PK, FK
        int adventure_id PK, FK
    }
```

## 2. The tables

| # | Table | What it keeps | Key constraints |
|---|---|---|---|
| 1 | `users` | accounts of customers and administrators | `UNIQUE (lower(email))`, `CHECK role IN ('user','admin')`, `CHECK` non-empty names |
| 2 | `regions` | regions of Kazakhstan (lookup) | `UNIQUE (name)` |
| 3 | `categories` | activity types: hiking, water, snow… (lookup) | `UNIQUE (code)`, `CHECK code ~ '^[a-z]+$'` |
| 4 | `adventures` | the trips | FK → regions, categories (`RESTRICT`); `CHECK` days 1–14, price 1 000–1 000 000, group 1–40, difficulty |
| 5 | `adventure_months` | months when a trip runs (one row per month) | PK `(adventure_id, month)`, `CHECK month BETWEEN 1 AND 12`, FK `CASCADE` |
| 6 | `adventure_group_types` | who a trip suits: solo, couple, friends, family | PK `(adventure_id, group_type)`, `CHECK` allowed values |
| 7 | `adventure_includes` | "what's included" list in order | `UNIQUE (adventure_id, position)` |
| 8 | `bookings` | bookings of trips | FK → users (`CASCADE`), adventures (`SET NULL`); `CHECK` people 1–40, `total >= price_per_person * people`, status values |
| 9 | `booking_status_history` | every status change, who made it and when | FK → bookings (`CASCADE`), users (`SET NULL`); `CHECK old_status IS DISTINCT FROM new_status` |
| 10 | `reviews` | ratings and comments | `UNIQUE (user_id, adventure_id)` — one review per trip; `CHECK rating 1–5`, comment ≥ 10 chars |
| 11 | `favorites` | saved trips (many-to-many users ↔ adventures) | PK `(user_id, adventure_id)` |
| 12 | `messages` | contact form | FK → users (`SET NULL`, optional), `CHECK` message ≥ 20 chars |
| 13 | `password_resets` | one-time reset links | PK = SHA-256 of the token; `used_at`, `expires_at` |

## 3. Relationships and normalization

* **One-to-many (1:N):** a region has many adventures; a user has many bookings; a booking has
  many status changes; an adventure has many months, group types, included items and reviews.
* **Many-to-many (M:N):** users ↔ adventures through `favorites` (and through `reviews`, which also
  carries data: the rating and the comment).
* **Normalization (3NF):** lists are not stored as text like `"5,6,7"` — every month, group type and
  included item is its own row (`adventure_months`, `adventure_group_types`, `adventure_includes`).
  Region and category names are stored once, in lookup tables, and adventures point to them by id.
* **Deliberate copies:** `bookings.title` and `bookings.price_per_person` copy the trip's title and price
  at the moment of booking. If the admin later changes the price or deletes the trip, old bookings
  still show what the customer agreed to.

## 4. What happens on delete (foreign key rules)

| When this is deleted… | …this happens | Why |
|---|---|---|
| a **user** | their bookings, reviews, favorites, reset links are deleted (`CASCADE`); their messages and history entries stay with `NULL` (`SET NULL`) | personal data goes with the account |
| an **adventure** | months, group types, includes, reviews, favorites are deleted (`CASCADE`); **bookings stay** with `adventure_id = NULL` (`SET NULL`) | the booking history and the revenue reports must not change |
| a **region / category** | refused while adventures use it (`RESTRICT`) | a trip can't lose its region |

## 5. Indexes

Besides the primary keys and unique constraints (which are indexes too):

| Index | Speeds up |
|---|---|
| `users_email_unique ON users (lower(email))` | login and "is this email taken?" in any letter case |
| `adventures (category_id)`, `(region_id)`, `(price)` | catalog filters and reports |
| `adventure_months (month)` | "trips in July" |
| `bookings (adventure_id, trip_date)` | counting free places on a date |
| `bookings (user_id)`, `(status)`, `(trip_date)` | "my bookings", admin filters, date reports |
| `reviews (adventure_id)`, `booking_status_history (booking_id)` | the details page and the booking page |

## 6. Transactions

`Database::transaction()` runs `BEGIN … COMMIT`, or `ROLLBACK` if anything throws.

| Operation | Tables changed together | Extra protection |
|---|---|---|
| Create a booking (`BookingService::createBooking`) | `bookings`, `booking_status_history`, `users.phone` | `SELECT … FOR UPDATE` locks the trip row, so two people can't take the last places at the same moment |
| Cancel a booking (`cancelByCustomer`) / change its status (`changeStatus`) | `bookings`, `booking_status_history` | `SELECT … FOR UPDATE` on the booking row |
| Save an adventure (`AdventureService::create` / `update`) | `adventures`, `adventure_months`, `adventure_group_types`, `adventure_includes` | a trip is never saved without its months |
| Reset a password (`AccountService::resetPassword`) | `users.password_hash`, `password_resets.used_at` | the link can't be used twice |
| Reset demo data (`seed.sql`) | all tables | the file has its own `BEGIN … COMMIT` |

A test proves it: **TC-12** tries to book more people than there are places and checks that the
number of rows in `bookings` and `booking_status_history` did not change.

## 7. Database users — least privilege

`backend/database/setup.php` creates two kinds of access:

| User | Used by | Rights |
|---|---|---|
| `postgres` (superuser) | only `setup.php`, once | creates the role, the database and the tables |
| `tropa_app` | the API (`backend/config.local.php`, or `DATABASE_URL` on Render) | `SELECT, INSERT, UPDATE, DELETE, TRUNCATE` on the tables, `USAGE, UPDATE` on the id sequences — **cannot drop or alter tables** |

So even a bug in the website could never drop a table. You can check it:
`DROP TABLE messages;` as `tropa_app` → `ERROR: must be owner of table messages`.

## 8. Test data (`seed.sql`)

| Table | Rows | Notes |
|---|---|---|
| users | 12 | 1 admin, 11 customers; one customer (Kamila) has no bookings |
| regions / categories | 6 / 7 | two regions without trips (for LEFT JOIN reports) |
| adventures | 13 | real routes around Kazakhstan, real photos |
| adventure_months / group_types / includes | 72 / 44 / 51 | |
| bookings | 41 | February 2026 – June 2027: completed, confirmed, pending and cancelled |
| booking_status_history | 102 | built from the bookings with `INSERT … SELECT` |
| reviews | 25 | every reviewer really completed that trip |
| favorites / messages | 14 / 5 | |

The bookings' titles, prices and totals are **not typed by hand**: `seed.sql` takes them from the
adventures with a `JOIN`, using the same formula as the application.

## 9. Setting it up

**Automatic (recommended):**
```bash
cp backend/config.example.php backend/config.local.php    # then choose a password for tropa_app inside
php backend/database/setup.php                    # asks for the password of "postgres"
```

**Manual, in pgAdmin:**
1. Right-click *Databases* → *Create* → *Database…* → name `tropa`.
2. Select `tropa` → *Tools* → *Query Tool* → open `backend/database/schema.sql` → run (F5).
3. Do the same with `backend/database/seed.sql`.
4. In `backend/config.local.php` set `'user' => 'postgres'` and your postgres password.
