# SQL queries — what, where and why

All queries of the application are in the repositories (`backend/app/Repositories`).
The same queries with example values, ready to run in **pgAdmin → Query Tool**, are in
[`backend/database/queries.sql`](../backend/database/queries.sql). The numbers Q1–Q14 are the same in both files.

Every query is a **prepared statement**: the PHP code (backend) sends the SQL with placeholders
(`:text`, `:from`) and the values separately, so user input can never change the SQL.

## 1. Requirements coverage

| Requirement | Queries |
|---|---|
| INSERT / SELECT / UPDATE / DELETE | Part 1 of `queries.sql`; every repository (`create`, `find…`, `update…`, `delete`) |
| Multi-table JOIN | Q1, Q5, Q7, Q9, Q10, Q12, Q13, Q14 |
| LEFT JOIN | Q1, Q3, Q5, Q6, Q10, Q12, Q13, Q14 |
| Subqueries | Q1 (EXISTS + json_agg), Q9 (rating), Q10 (correlated), Q11 (subquery in HAVING), seed.sql |
| Aggregates COUNT, AVG, SUM, MAX, MIN | Q1, Q3, Q4, Q5, Q6, Q7, Q8, Q9, Q10, Q11, Q13 |
| GROUP BY and HAVING | GROUP BY: Q1, Q3, Q5, Q7–Q11, Q13 · HAVING: Q11 (and the history `UPDATE` in seed.sql) |
| Filtering and sorting with several conditions | Q1 (text + category + difficulty + price + month, 6 sort orders), admin bookings filter (status + text) |
| Date-based queries and statistical reports | Q7 (next 60 days), Q8 (per month), Q9–Q12 (period `BETWEEN :from AND :to`) |
| ≥ 3 queries combining several tables **and** aggregates | Q1, Q5, Q7, Q9, Q10, Q11, Q13 |
| Transaction | Part 3 of `queries.sql`; `BookingService`, `AdventureService`, `AccountService` |
| Results shown in the application | every query below is used on a page of the website (column "Shown on") |

## 2. The queries

| # | What it answers | SQL features | Code | Shown on |
|---|---|---|---|---|
| Q1 | One page of the catalog with filters and sorting | 3 JOINs, LEFT JOIN, AVG, COUNT, `EXISTS` subquery, `json_agg` subqueries, ILIKE, 5 optional conditions, ORDER BY whitelist, LIMIT/OFFSET | `AdventureRepository::search()` | Catalog (`pages/adventures.html` ← `GET /api/adventures/search`) |
| Q2 | How many trips match the filters | JOIN, COUNT, the same WHERE | `AdventureRepository::search()` | "13 adventures" + page buttons |
| Q3 | Every activity with its number of trips | LEFT JOIN, COUNT, GROUP BY | `LookupRepository::findCategoriesWithCounts()` | Home categories (`GET /api/home`), catalog filter "Hiking (6)", quiz chips |
| Q4 | Average rating and stars 5…1 of a trip | AVG, COUNT, `COUNT(*) FILTER (WHERE …)` | `ReviewRepository::findSummary()` | Reviews block on the details page |
| Q5 | Users with number of bookings, money spent, last trip | LEFT JOIN, COUNT, SUM … FILTER, MAX, GROUP BY, ILIKE | `UserRepository::findAllWithBookingStats()` | Admin → Users |
| Q6 | Free places of a trip on a date | SUM, several conditions | `BookingRepository::countBookedPeople()` | Booking form ("3 of 6 places left") and the booking transaction |
| Q7 | Departures in the next 60 days and places left | date range from `CURRENT_DATE`, JOIN, GROUP BY two columns, SUM | `ReportRepository::findUpcomingDepartures()` | Admin → Dashboard (`GET /api/admin/stats`) |
| Q8 | Bookings, travellers and revenue per month | `date_trunc`, GROUP BY, COUNT/SUM/AVG with FILTER, BETWEEN | `ReportRepository::findMonthlyRevenue()` | Admin → Reports (`admin.html` ← `GET /api/admin/reports`) |
| Q9 | Top adventures by revenue | 3 tables, COUNT, SUM, subquery | `ReportRepository::findTopAdventures()` | Admin → Reports |
| Q10 | Every activity: trips, bookings, revenue, % cancelled | LEFT JOIN of 3 tables, COUNT DISTINCT, NULLIF, correlated subquery | `ReportRepository::findCategoryPerformance()` | Admin → Reports |
| Q11 | Customers who spent more than an average customer | GROUP BY, **HAVING** with a nested subquery | `ReportRepository::findTopCustomers()` | Admin → Reports |
| Q12 | Adventures nobody booked in the period | LEFT JOIN + `WHERE b.id IS NULL` | `ReportRepository::findAdventuresWithoutBookings()` | Admin → Reports |
| Q13 | Every region, also the empty ones | LEFT JOIN of 3 tables, COUNT DISTINCT, MIN | `ReportRepository::findRegionSummary()` | Admin → Reports |
| Q14 | Similar adventures | ORDER BY a boolean expression, LEFT JOIN, AVG | `AdventureRepository::findSimilar()` | Details page, "You might also like" (`GET /api/adventures/{id}/similar`) |

## 3. Explanations of the tricky parts

**LEFT JOIN vs JOIN.** `JOIN` keeps only rows that have a match on both sides. `LEFT JOIN` keeps every
row of the left table, and fills the right side with `NULL` when there is no match. That is why Q3
shows a category with `0` trips and Q13 shows "Mangystau region — 0 trips".

**Finding rows without a match (Q12).** `LEFT JOIN bookings … WHERE b.id IS NULL` keeps only the
adventures for which no booking was found. The period conditions are in the `ON` part on purpose:
in `WHERE` they would remove the `NULL` rows we are looking for.

**WHERE vs HAVING (Q11).** `WHERE` filters rows *before* grouping; `HAVING` filters groups *after*
`GROUP BY`, so it can use `SUM(b.total)`. The subquery inside `HAVING` counts the average of all
customers' totals, so the result is "customers above average".

**`FILTER (WHERE …)` (Q4, Q5, Q8, Q10).** Counts only some rows inside one aggregate:
`COUNT(*) FILTER (WHERE status = 'Cancelled')` — so one query gives bookings, cancellations and
revenue at the same time, without three separate queries.

**`NULLIF` (Q10).** `100.0 * cancelled / NULLIF(COUNT(b.id), 0)` — if a category has no bookings,
dividing by `NULL` gives `NULL` (shown as "—") instead of a division-by-zero error.

**Sorting safely (Q1).** The sort name from the browser (`price-asc`) is only used to pick one of the
fixed `ORDER BY` strings in `AdventureRepository::SORT_ORDERS`. A wrong name is refused by
`AdventureSearch::fromQuery()` with 400 before any SQL is built.

**Search text (Q1, Q5).** The text goes in as a parameter; `%` and `_` typed by the user are escaped
(`Repository::containsPattern()`), so "50%" searches for "50%", not for "50 and anything".

**Pagination (Q1 + Q2).** `LIMIT :limit OFFSET :offset` with `offset = (page − 1) × perPage`.
Q2 counts all matches, so the page knows how many page buttons to draw.

**Locking (Q6 in the transaction).** `SELECT … FROM adventures WHERE id = :id FOR UPDATE` locks the
trip row until `COMMIT`. A second booking of the same trip waits, then counts the places again —
the last free places can't be sold twice.
