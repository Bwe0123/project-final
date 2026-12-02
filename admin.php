<?php
/**
 * Admin panel — PAGE CONTROLLER (administrators only; everyone else is sent away).
 *
 * Most sections load and change their data with AJAX (js/pages/admin/*.js).
 * The "Reports" section is rendered HERE on the server: it shows the results of
 * the analytical SQL queries from ReportRepository for the chosen period
 * (admin.php?from=2026-01-01&to=2026-12-31#reports).
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

const TOP_ADVENTURES_COUNT = 5;

Auth::requireAdminOnPage();

// a wrong date in the address shows a message instead of breaking the page
$periodError = null;
try {
    $period = ReportPeriod::fromQuery($_GET);
} catch (HttpException $error) {
    $period = ReportPeriod::currentYear();
    $periodError = $error->getMessage();
}

$reports = new ReportRepository();
$lookups = new LookupRepository();

View::page('admin', [
    'title' => 'Admin panel — Tropa',
    'description' => 'Manage adventures, users, bookings and messages.',
    'css' => 'admin',
    'nav' => 'admin',
    'scripts' => [
        'js/pages/admin/dashboard.js',
        'js/pages/admin/users.js',
        'js/pages/admin/adventures.js',
        'js/pages/admin/bookings.js',
        'js/pages/admin/messages.js',
        'js/pages/admin/admin.js',
    ],
], [
    'period' => $period,
    'periodError' => $periodError,
    'monthlyRevenue' => $reports->findMonthlyRevenue($period),
    'topAdventures' => $reports->findTopAdventures($period, TOP_ADVENTURES_COUNT),
    'categoryPerformance' => $reports->findCategoryPerformance($period),
    'topCustomers' => $reports->findTopCustomers($period),
    'adventuresWithoutBookings' => $reports->findAdventuresWithoutBookings($period),
    'regionSummary' => $reports->findRegionSummary(),
    'categories' => $lookups->findCategoriesWithCounts(),
    'regions' => $lookups->findRegions(),
]);
