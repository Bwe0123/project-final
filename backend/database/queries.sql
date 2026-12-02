-- =====================================================================
--  Tropa — the SQL queries of the application, ready to run in pgAdmin
--
--  Open pgAdmin → database "tropa" → Query Tool, paste a query, press F5.
--  In the PHP code the same queries use placeholders (:text, :from ...);
--  here they have example values instead, marked with  -- ← parameter.
--
--  Where each query lives in the code and what it shows on the website:
--  see docs/SQL_QUERIES.md (the numbers Q1 ... are the same).
-- =====================================================================


-- =====================================================================
--  Part 1. Basic operations: INSERT, SELECT, UPDATE, DELETE
-- =====================================================================

-- INSERT — a new customer registers (UserRepository::create)
INSERT INTO users (first_name, last_name, email, password_hash, phone)
VALUES ('Demo', 'Student', 'demo.student@example.com',
        '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '')
RETURNING id;

-- SELECT — log in: find the account by email in any letter case (UserRepository::findByEmailWithPasswordHash)
SELECT id, first_name, role, password_hash
FROM users
WHERE lower(email) = lower('DEMO.student@example.com');          -- ← parameter

-- UPDATE — the customer edits the profile (UserRepository::updateProfile)
UPDATE users
SET phone = '+7 701 111 22 33'
WHERE email = 'demo.student@example.com';

-- DELETE — the admin deletes the account; bookings, reviews and favorites go too (ON DELETE CASCADE)
DELETE FROM users WHERE email = 'demo.student@example.com';


-- =====================================================================
--  Part 2. The non-trivial queries used by the website
-- =====================================================================

-- Q1. Catalog search: filters + sorting + one page of results          (AdventureRepository::search)
--     JOIN regions, categories · LEFT JOIN reviews · AVG, COUNT · subqueries · several conditions · LIMIT/OFFSET
SELECT a.id, a.title, r.name AS region, c.name AS category, a.difficulty, a.price,
       ROUND(AVG(rv.rating), 1) AS rating,
       COUNT(rv.id)             AS reviews_count,
       (SELECT json_agg(m.month ORDER BY m.month)
          FROM adventure_months m WHERE m.adventure_id = a.id) AS months
FROM adventures a
JOIN regions r       ON r.id = a.region_id
JOIN categories c    ON c.id = a.category_id
LEFT JOIN reviews rv ON rv.adventure_id = a.id
WHERE concat_ws(' ', a.title, a.location, r.name, c.name, a.short_description) ILIKE '%lake%'   -- ← search text
  AND a.price <= 60000                                                                          -- ← max price
  AND EXISTS (SELECT 1 FROM adventure_months m WHERE m.adventure_id = a.id AND m.month = 7)     -- ← month
GROUP BY a.id, r.id, c.id
ORDER BY rating DESC NULLS LAST, reviews_count DESC
LIMIT 6 OFFSET 0;                                                                               -- ← page 1

-- Q2. How many trips match the same filters (for "13 adventures" and the page buttons)
SELECT COUNT(*)
FROM adventures a
JOIN regions r    ON r.id = a.region_id
JOIN categories c ON c.id = a.category_id
WHERE a.difficulty = 'easy'                                                                     -- ← difficulty
  AND EXISTS (SELECT 1 FROM adventure_months m WHERE m.adventure_id = a.id AND m.month = 7);

-- Q3. Every activity with the number of its trips — also the ones with 0     (LookupRepository::findCategoriesWithCounts)
--     LEFT JOIN · COUNT · GROUP BY
SELECT c.code, c.name, COUNT(a.id) AS adventures_count
FROM categories c
LEFT JOIN adventures a ON a.category_id = c.id
GROUP BY c.id
ORDER BY c.id;

-- Q4. Rating summary of one trip: average and stars 5…1                   (ReviewRepository::findSummary)
--     AVG · COUNT · COUNT(*) FILTER (WHERE …)
SELECT ROUND(AVG(rating), 1)              AS average,
       COUNT(*)                           AS total,
       COUNT(*) FILTER (WHERE rating = 5) AS stars_5,
       COUNT(*) FILTER (WHERE rating = 4) AS stars_4,
       COUNT(*) FILTER (WHERE rating <= 3) AS stars_3_or_less
FROM reviews
WHERE adventure_id = 1;                                                 -- ← adventure

-- Q5. Admin → Users: every user with booking statistics                   (UserRepository::findAllWithBookingStats)
--     LEFT JOIN · COUNT · SUM … FILTER · MAX · GROUP BY · search with ILIKE
SELECT u.id, u.first_name || ' ' || u.last_name AS name, u.email, u.role,
       COUNT(b.id)                                                                     AS bookings_count,
       COALESCE(SUM(b.total) FILTER (WHERE b.status IN ('Confirmed', 'Completed')), 0) AS total_spent,
       MAX(b.trip_date)                                                                AS last_trip_date
FROM users u
LEFT JOIN bookings b ON b.user_id = u.id
WHERE concat_ws(' ', u.first_name, u.last_name, u.email) ILIKE '%%'     -- ← search ('' = everybody)
GROUP BY u.id
ORDER BY u.id;

-- Q6. Free places of a trip on a date                                     (BookingRepository::countBookedPeople)
--     SUM · several conditions
SELECT a.group_max,
       COALESCE(SUM(b.people), 0)               AS booked,
       a.group_max - COALESCE(SUM(b.people), 0) AS places_left
FROM adventures a
LEFT JOIN bookings b ON b.adventure_id = a.id
                    AND b.trip_date = DATE '2027-01-09'                -- ← date
                    AND b.status IN ('Pending', 'Confirmed')
WHERE a.id = 4                                                          -- ← adventure
GROUP BY a.id;

-- Q7. Dashboard: departures in the next 60 days                           (ReportRepository::findUpcomingDepartures)
--     date-based · JOIN · GROUP BY two columns · SUM
SELECT b.trip_date, a.title, a.group_max,
       COUNT(b.id)                 AS bookings,
       SUM(b.people)               AS people,
       a.group_max - SUM(b.people) AS places_left
FROM bookings b
JOIN adventures a ON a.id = b.adventure_id
WHERE b.status IN ('Pending', 'Confirmed')
  AND b.trip_date BETWEEN CURRENT_DATE AND CURRENT_DATE + 60            -- ← days
GROUP BY b.trip_date, a.id
ORDER BY b.trip_date;

-- Q8. Report: bookings and revenue per month                             (ReportRepository::findMonthlyRevenue)
--     date_trunc · GROUP BY · COUNT, SUM, AVG with FILTER · BETWEEN dates
SELECT to_char(date_trunc('month', trip_date), 'YYYY-MM')                          AS month,
       COUNT(*)                                                                    AS bookings,
       COUNT(*) FILTER (WHERE status = 'Cancelled')                                AS cancelled,
       COALESCE(SUM(people) FILTER (WHERE status <> 'Cancelled'), 0)               AS travellers,
       COALESCE(SUM(total) FILTER (WHERE status IN ('Confirmed', 'Completed')), 0) AS revenue,
       ROUND(AVG(total) FILTER (WHERE status <> 'Cancelled'))                      AS average_booking
FROM bookings
WHERE trip_date BETWEEN DATE '2026-01-01' AND DATE '2026-12-31'        -- ← period
GROUP BY date_trunc('month', trip_date)
ORDER BY date_trunc('month', trip_date);

-- Q9. Report: top adventures by revenue                                  (ReportRepository::findTopAdventures)
--     3 tables · COUNT, SUM · subquery for the rating
SELECT a.title, c.name AS category,
       COUNT(b.id)   AS bookings,
       SUM(b.people) AS travellers,
       SUM(b.total)  AS revenue,
       (SELECT ROUND(AVG(rv.rating), 1) FROM reviews rv WHERE rv.adventure_id = a.id) AS rating
FROM adventures a
JOIN categories c ON c.id = a.category_id
JOIN bookings b   ON b.adventure_id = a.id
WHERE b.status IN ('Confirmed', 'Completed')
  AND b.trip_date BETWEEN DATE '2026-01-01' AND DATE '2026-12-31'      -- ← period
GROUP BY a.id, c.name
ORDER BY revenue DESC
LIMIT 5;

-- Q10. Report: every activity — trips, bookings, revenue, % cancelled     (ReportRepository::findCategoryPerformance)
--      LEFT JOIN of 3 tables · COUNT DISTINCT · percentage with NULLIF · correlated subquery
SELECT c.name AS category,
       COUNT(DISTINCT a.id)                                                                   AS adventures,
       COUNT(b.id)                                                                            AS bookings,
       COALESCE(SUM(b.total) FILTER (WHERE b.status IN ('Confirmed', 'Completed')), 0)        AS revenue,
       ROUND(100.0 * COUNT(b.id) FILTER (WHERE b.status = 'Cancelled') / NULLIF(COUNT(b.id), 0), 1) AS cancel_rate,
       (SELECT ROUND(AVG(price)) FROM adventures WHERE category_id = c.id)                    AS average_price
FROM categories c
LEFT JOIN adventures a ON a.category_id = c.id
LEFT JOIN bookings b   ON b.adventure_id = a.id
                      AND b.trip_date BETWEEN DATE '2026-01-01' AND DATE '2026-12-31'  -- ← period
GROUP BY c.id, c.name
ORDER BY revenue DESC;

-- Q11. Report: customers who spent more than an average customer          (ReportRepository::findTopCustomers)
--      GROUP BY · HAVING with a subquery inside a subquery
SELECT u.first_name || ' ' || u.last_name AS customer,
       COUNT(b.id)      AS trips,
       SUM(b.total)     AS spent,
       MAX(b.trip_date) AS last_trip
FROM users u
JOIN bookings b ON b.user_id = u.id
WHERE b.status IN ('Confirmed', 'Completed')
GROUP BY u.id
HAVING SUM(b.total) > (
    SELECT AVG(customer_total)
    FROM (SELECT SUM(total) AS customer_total
          FROM bookings
          WHERE status IN ('Confirmed', 'Completed')
          GROUP BY user_id) AS totals_per_customer
)
ORDER BY spent DESC;

-- Q12. Report: adventures nobody booked in the period                     (ReportRepository::findAdventuresWithoutBookings)
--      LEFT JOIN + WHERE … IS NULL ("rows without a match")
SELECT a.title, r.name AS region, a.price
FROM adventures a
JOIN regions r ON r.id = a.region_id
LEFT JOIN bookings b ON b.adventure_id = a.id
                    AND b.status <> 'Cancelled'
                    AND b.trip_date BETWEEN DATE '2026-01-01' AND DATE '2026-03-31'   -- ← period
WHERE b.id IS NULL
ORDER BY a.title;

-- Q13. Report: every region, also the ones without trips                  (ReportRepository::findRegionSummary)
--      LEFT JOIN of 3 tables · COUNT DISTINCT · MIN
SELECT r.name AS region,
       COUNT(DISTINCT a.id) AS adventures,
       MIN(a.price)         AS cheapest,
       COUNT(b.id)          AS bookings
FROM regions r
LEFT JOIN adventures a ON a.region_id = r.id
LEFT JOIN bookings b   ON b.adventure_id = a.id AND b.status <> 'Cancelled'
GROUP BY r.id, r.name
ORDER BY adventures DESC, r.name;

-- Q14. "Similar adventures": the same activity first, then the best rated (AdventureRepository::findSimilar)
--      ORDER BY a true/false expression · LEFT JOIN · AVG
SELECT a.title, c.code AS category, ROUND(AVG(rv.rating), 1) AS rating
FROM adventures a
JOIN categories c    ON c.id = a.category_id
LEFT JOIN reviews rv ON rv.adventure_id = a.id
WHERE a.id <> 1                                                         -- ← current adventure
GROUP BY a.id, c.code
ORDER BY (c.code = 'hiking') DESC, rating DESC NULLS LAST              -- ← its activity
LIMIT 3;


-- =====================================================================
--  Part 3. A transaction: booking a trip (BookingService::createBooking)
--  Either every statement is saved, or none of them.
-- =====================================================================

BEGIN;

-- 1. lock the trip row: a second booking of the same trip waits here until we finish
SELECT id, title, price, group_max FROM adventures WHERE id = 13 FOR UPDATE;

-- 2. count the places that are already taken on that date
SELECT COALESCE(SUM(people), 0) FROM bookings
WHERE adventure_id = 13 AND trip_date = DATE '2027-03-13' AND status IN ('Pending', 'Confirmed');

-- 3. save the booking (the PHP code counts the total: 9 000 × 2) and its first status
INSERT INTO bookings (user_id, adventure_id, title, trip_date, people, phone, price_per_person, total)
VALUES (2, 13, 'Kok-Zhailau meadow walk', DATE '2027-03-13', 2, '+7 701 555 12 34', 9000, 18000);

INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by)
VALUES (currval(pg_get_serial_sequence('bookings', 'id')), NULL, 'Pending', 2);

-- ROLLBACK = "undo everything" (the demo data stays clean); the application runs COMMIT here
ROLLBACK;
