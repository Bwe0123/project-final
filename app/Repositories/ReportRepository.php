<?php
/**
 * Statistics for the admin panel: the dashboard and the "Reports" section.
 *
 * These are the "advanced SQL" queries of the project: several tables joined
 * together, aggregate functions (COUNT, SUM, AVG, MIN, MAX), GROUP BY / HAVING,
 * subqueries and date ranges. Each one is explained in docs/SQL_QUERIES.md.
 *
 * "Revenue" everywhere = the sum of Confirmed and Completed bookings
 * (pending ones are not sure yet, cancelled ones bring no money).
 */

declare(strict_types=1);

final class ReportRepository extends Repository
{
    /** Numbers on top of the dashboard — five independent subqueries in one SELECT. */
    public function findTotals(): array
    {
        $row = $this->fetchOne(
            "SELECT (SELECT COUNT(*) FROM users)                       AS users,
                    (SELECT COUNT(*) FROM adventures)                  AS adventures,
                    (SELECT COUNT(*) FROM bookings)                    AS bookings,
                    (SELECT COALESCE(SUM(total), 0) FROM bookings
                      WHERE status IN ('Confirmed', 'Completed'))      AS revenue,
                    (SELECT COUNT(*) FROM messages WHERE NOT is_read)  AS unread_messages"
        );
        return [
            'users' => (int) $row['users'],
            'adventures' => (int) $row['adventures'],
            'bookings' => (int) $row['bookings'],
            'revenue' => (int) $row['revenue'],
            'unreadMessages' => (int) $row['unread_messages'],
        ];
    }

    /** [{status: "Pending", count: 9}, ...] — GROUP BY with COUNT. */
    public function countBookingsByStatus(): array
    {
        $rows = $this->fetchAll('SELECT status, COUNT(*) AS count FROM bookings GROUP BY status ORDER BY status');
        return array_map(fn (array $row): array => ['status' => $row['status'], 'count' => (int) $row['count']], $rows);
    }

    /**
     * Departures in the next $days days: how many places are taken and how many are left.
     * Date-based query + JOIN + GROUP BY over two columns.
     */
    public function findUpcomingDepartures(int $days): array
    {
        $rows = $this->fetchAll(
            "SELECT b.trip_date, a.id AS adventure_id, a.title, a.group_max,
                    COUNT(b.id)                 AS bookings,
                    SUM(b.people)               AS people,
                    a.group_max - SUM(b.people) AS places_left
             FROM bookings b
             JOIN adventures a ON a.id = b.adventure_id
             WHERE b.status IN ('Pending', 'Confirmed')
               AND b.trip_date BETWEEN CURRENT_DATE AND CURRENT_DATE + CAST(:days AS integer)
             GROUP BY b.trip_date, a.id
             ORDER BY b.trip_date, a.title",
            ['days' => $days]
        );

        return array_map(fn (array $row): array => [
            'date' => $row['trip_date'],
            'adventureId' => (int) $row['adventure_id'],
            'title' => $row['title'],
            'groupMax' => (int) $row['group_max'],
            'bookings' => (int) $row['bookings'],
            'people' => (int) $row['people'],
            'placesLeft' => (int) $row['places_left'],
        ], $rows);
    }

    /**
     * Report 1 — bookings and revenue per month of the trip date.
     * date_trunc('month', ...) groups all dates of a month together;
     * FILTER (WHERE ...) lets one query count different statuses separately.
     */
    public function findMonthlyRevenue(ReportPeriod $period): array
    {
        $rows = $this->fetchAll(
            "SELECT to_char(date_trunc('month', b.trip_date), 'YYYY-MM')                     AS month,
                    COUNT(*)                                                                  AS bookings,
                    COUNT(*) FILTER (WHERE b.status = 'Cancelled')                            AS cancelled,
                    COALESCE(SUM(b.people) FILTER (WHERE b.status <> 'Cancelled'), 0)         AS travellers,
                    COALESCE(SUM(b.total) FILTER (WHERE b.status IN ('Confirmed', 'Completed')), 0) AS revenue,
                    ROUND(AVG(b.total) FILTER (WHERE b.status <> 'Cancelled'))                AS average_booking
             FROM bookings b
             WHERE b.trip_date BETWEEN CAST(:from AS date) AND CAST(:to AS date)
             GROUP BY date_trunc('month', b.trip_date)
             ORDER BY date_trunc('month', b.trip_date)",
            ['from' => $period->fromText(), 'to' => $period->toText()]
        );

        return array_map(fn (array $row): array => [
            'month' => $row['month'],
            'bookings' => (int) $row['bookings'],
            'cancelled' => (int) $row['cancelled'],
            'travellers' => (int) $row['travellers'],
            'revenue' => (int) $row['revenue'],
            'averageBooking' => (int) ($row['average_booking'] ?? 0),
        ], $rows);
    }

    /**
     * Report 2 — the adventures that earned the most in the period.
     * JOIN of 3 tables + SUM/COUNT + a subquery for the average rating.
     */
    public function findTopAdventures(ReportPeriod $period, int $limit): array
    {
        $rows = $this->fetchAll(
            "SELECT a.id, a.title, c.name AS category,
                    COUNT(b.id)   AS bookings,
                    SUM(b.people) AS travellers,
                    SUM(b.total)  AS revenue,
                    (SELECT ROUND(AVG(rv.rating), 1) FROM reviews rv WHERE rv.adventure_id = a.id) AS rating
             FROM adventures a
             JOIN categories c ON c.id = a.category_id
             JOIN bookings b   ON b.adventure_id = a.id
             WHERE b.status IN ('Confirmed', 'Completed')
               AND b.trip_date BETWEEN CAST(:from AS date) AND CAST(:to AS date)
             GROUP BY a.id, c.name
             ORDER BY revenue DESC, bookings DESC
             LIMIT :limit",
            ['from' => $period->fromText(), 'to' => $period->toText(), 'limit' => $limit]
        );

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'category' => $row['category'],
            'bookings' => (int) $row['bookings'],
            'travellers' => (int) $row['travellers'],
            'revenue' => (int) $row['revenue'],
            'rating' => $row['rating'] === null ? null : (float) $row['rating'],
        ], $rows);
    }

    /**
     * Report 3 — every activity type, even the ones without bookings (LEFT JOIN).
     * The cancellation rate is counted in percent; NULLIF avoids division by zero.
     */
    public function findCategoryPerformance(ReportPeriod $period): array
    {
        $rows = $this->fetchAll(
            "SELECT c.name AS category,
                    COUNT(DISTINCT a.id)                                                      AS adventures,
                    COUNT(b.id)                                                               AS bookings,
                    COALESCE(SUM(b.total) FILTER (WHERE b.status IN ('Confirmed', 'Completed')), 0) AS revenue,
                    ROUND(100.0 * COUNT(b.id) FILTER (WHERE b.status = 'Cancelled') / NULLIF(COUNT(b.id), 0), 1) AS cancel_rate,
                    (SELECT ROUND(AVG(price)) FROM adventures WHERE category_id = c.id)      AS average_price
             FROM categories c
             LEFT JOIN adventures a ON a.category_id = c.id
             LEFT JOIN bookings b   ON b.adventure_id = a.id
                                   AND b.trip_date BETWEEN CAST(:from AS date) AND CAST(:to AS date)
             GROUP BY c.id, c.name
             ORDER BY revenue DESC, c.name",
            ['from' => $period->fromText(), 'to' => $period->toText()]
        );

        return array_map(fn (array $row): array => [
            'category' => $row['category'],
            'adventures' => (int) $row['adventures'],
            'bookings' => (int) $row['bookings'],
            'revenue' => (int) $row['revenue'],
            'cancelRate' => $row['cancel_rate'] === null ? null : (float) $row['cancel_rate'],
            'averagePrice' => $row['average_price'] === null ? null : (int) $row['average_price'],
        ], $rows);
    }

    /**
     * Report 4 — customers who spent MORE than an average customer.
     * HAVING compares each group with the result of a subquery.
     * (Each placeholder can be used once, so the dates are passed twice.)
     */
    public function findTopCustomers(ReportPeriod $period): array
    {
        $rows = $this->fetchAll(
            "SELECT u.id, u.first_name || ' ' || u.last_name AS customer, u.email,
                    COUNT(b.id)      AS trips,
                    SUM(b.total)     AS spent,
                    MAX(b.trip_date) AS last_trip
             FROM users u
             JOIN bookings b ON b.user_id = u.id
             WHERE b.status IN ('Confirmed', 'Completed')
               AND b.trip_date BETWEEN CAST(:from AS date) AND CAST(:to AS date)
             GROUP BY u.id
             HAVING SUM(b.total) > (
                 SELECT AVG(customer_total)
                 FROM (SELECT SUM(total) AS customer_total
                       FROM bookings
                       WHERE status IN ('Confirmed', 'Completed')
                         AND trip_date BETWEEN CAST(:from2 AS date) AND CAST(:to2 AS date)
                       GROUP BY user_id) AS totals_per_customer
             )
             ORDER BY spent DESC",
            [
                'from' => $period->fromText(), 'to' => $period->toText(),
                'from2' => $period->fromText(), 'to2' => $period->toText(),
            ]
        );

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'customer' => $row['customer'],
            'email' => $row['email'],
            'trips' => (int) $row['trips'],
            'spent' => (int) $row['spent'],
            'lastTrip' => $row['last_trip'],
        ], $rows);
    }

    /**
     * Report 5 — adventures nobody booked in the period.
     * LEFT JOIN + "WHERE b.id IS NULL" keeps only the rows without a match.
     */
    public function findAdventuresWithoutBookings(ReportPeriod $period): array
    {
        $rows = $this->fetchAll(
            "SELECT a.id, a.title, r.name AS region, a.price
             FROM adventures a
             JOIN regions r ON r.id = a.region_id
             LEFT JOIN bookings b ON b.adventure_id = a.id
                                 AND b.status <> 'Cancelled'
                                 AND b.trip_date BETWEEN CAST(:from AS date) AND CAST(:to AS date)
             WHERE b.id IS NULL
             ORDER BY a.title",
            ['from' => $period->fromText(), 'to' => $period->toText()]
        );

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'region' => $row['region'],
            'price' => (int) $row['price'],
        ], $rows);
    }

    /** Report 6 — every region (also the empty ones): trips, the cheapest price, bookings of all time. */
    public function findRegionSummary(): array
    {
        $rows = $this->fetchAll(
            "SELECT r.name AS region,
                    COUNT(DISTINCT a.id) AS adventures,
                    MIN(a.price)         AS cheapest,
                    COUNT(b.id)          AS bookings
             FROM regions r
             LEFT JOIN adventures a ON a.region_id = r.id
             LEFT JOIN bookings b   ON b.adventure_id = a.id AND b.status <> 'Cancelled'
             GROUP BY r.id, r.name
             ORDER BY adventures DESC, r.name"
        );

        return array_map(fn (array $row): array => [
            'region' => $row['region'],
            'adventures' => (int) $row['adventures'],
            'cheapest' => $row['cheapest'] === null ? null : (int) $row['cheapest'],
            'bookings' => (int) $row['bookings'],
        ], $rows);
    }
}
