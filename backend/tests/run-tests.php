<?php
/**
 * Automated tests of Tropa. Run them while the website is running:
 *
 *     php -S localhost:8000 dev-router.php  ← terminal 1 (run in the project root: website + API)
 *     php tests/run-tests.php               ← terminal 2 (the tests)
 *
 * Every test sends real HTTP requests, exactly like the browser does, and checks
 * the answer: the status code, the error message and the form field it names.
 * A few tests also look into the database (password hashes, transactions).
 * The numbers TC-01 ... are the same as in docs/TESTING.md.
 *
 * The script creates its own test user, booking and adventure and deletes them
 * at the end, so the demo data stays as it was.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
require APP_PATH . '/Core/Config.php';
require APP_PATH . '/Core/Database.php';

$baseUrl = rtrim($argv[1] ?? 'http://localhost:8000', '/');

/* =====================================================================
   A tiny HTTP client: one object = one browser (its own session cookie)
   ===================================================================== */

final class Browser
{
    private CurlHandle $curl;
    private string $csrfToken = '';

    public function __construct(private readonly string $baseUrl)
    {
        $this->curl = curl_init();
        curl_setopt($this->curl, CURLOPT_COOKIEFILE, '');   // keep cookies in memory, like a browser
        curl_setopt($this->curl, CURLOPT_RETURNTRANSFER, true);
        $this->refreshCsrfToken();
    }

    /** API request; returns ['status' => 200, 'body' => decoded JSON]. */
    public function api(string $method, string $path, ?array $data = null, bool $withCsrf = true): array
    {
        $headers = ['Accept: application/json'];
        if ($data !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        if ($withCsrf && $method !== 'GET') {
            $headers[] = 'X-CSRF-Token: ' . $this->csrfToken;
        }

        curl_setopt_array($this->curl, [
            CURLOPT_URL => $this->baseUrl . '/api' . $path,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $data === null ? '' : json_encode($data),
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $text = curl_exec($this->curl);

        return [
            'status' => curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE),
            'body' => json_decode((string) $text, true),
        ];
    }

    /** A page (HTML); returns ['status' => 200, 'html' => '...', 'redirect' => '...']. */
    public function page(string $path): array
    {
        curl_setopt_array($this->curl, [
            CURLOPT_URL => $this->baseUrl . $path,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [],
            CURLOPT_POSTFIELDS => null,
            CURLOPT_HTTPGET => true,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $html = (string) curl_exec($this->curl);

        return [
            'status' => curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE),
            'html' => $html,
            'redirect' => (string) curl_getinfo($this->curl, CURLINFO_REDIRECT_URL),
        ];
    }

    public function logIn(string $email, string $password): array
    {
        $response = $this->api('POST', '/login', ['email' => $email, 'password' => $password]);
        $this->refreshCsrfToken();
        return $response;
    }

    private function refreshCsrfToken(): void
    {
        $this->csrfToken = $this->api('GET', '/csrf-token')['body']['csrfToken'] ?? '';
    }
}

/* =====================================================================
   The test runner: test() runs one test case, check() is one assertion
   ===================================================================== */

$results = ['passed' => 0, 'failed' => 0, 'failures' => []];
$currentTest = '';

function test(string $id, string $title, callable $body): void
{
    global $results, $currentTest;
    $currentTest = "$id $title";
    $failuresBefore = count($results['failures']);

    try {
        $body();
    } catch (Throwable $error) {
        $results['failures'][] = "$currentTest: crashed — " . $error->getMessage();
    }

    $passed = count($results['failures']) === $failuresBefore;
    $results[$passed ? 'passed' : 'failed']++;
    printf("  %s  %-6s %s\n", $passed ? '✓' : '✕', $id, $title);
}

function check(bool $condition, string $whatShouldBeTrue): void
{
    global $results, $currentTest;
    if (!$condition) {
        $results['failures'][] = "$currentTest: expected $whatShouldBeTrue";
    }
}

function checkError(array $response, int $status, ?string $field = null): void
{
    check($response['status'] === $status, "status $status, got {$response['status']} " . json_encode($response['body']));
    if ($field !== null) {
        check(($response['body']['field'] ?? null) === $field, "the error to name the field \"$field\"");
    }
}

function countRows(string $table): int
{
    return (int) Database::connection()->query("SELECT COUNT(*) FROM $table")->fetchColumn();
}

/** A trip date in the season of the adventure, $daysAhead days from today or later. */
function dateInSeason(array $adventure, int $daysAhead): string
{
    $date = new DateTimeImmutable("today +$daysAhead days");
    while (!in_array((int) $date->format('n'), $adventure['months'], true)) {
        $date = $date->modify('+1 day');
    }
    return $date->format('Y-m-d');
}

/** The first date from tomorrow on when the adventure does NOT run (within a year). */
function dateOutOfSeason(array $adventure): string
{
    $date = new DateTimeImmutable('tomorrow');
    while (in_array((int) $date->format('n'), $adventure['months'], true)) {
        $date = $date->modify('+1 day');
    }
    return $date->format('Y-m-d');
}

/* =====================================================================
   The tests
   ===================================================================== */

echo PHP_EOL . "Tropa — automated tests against $baseUrl" . PHP_EOL . PHP_EOL;

$guest = new Browser($baseUrl);
$customer = new Browser($baseUrl);
$admin = new Browser($baseUrl);

if ($guest->api('GET', '/me')['status'] !== 200) {
    fwrite(STDERR, "The website is not running. Start it in the project root with: php -S localhost:8000 dev-router.php" . PHP_EOL);
    exit(1);
}

$testEmail = 'test.' . time() . '@example.com';
$testPassword = 'testpass123';
$registration = [
    'firstName' => 'Test', 'lastName' => 'Student', 'email' => $testEmail,
    'password' => $testPassword, 'phone' => '+7 701 000 00 00', 'birthDate' => '2000-05-05',
];

echo "Registration and login" . PHP_EOL;

test('TC-01', 'Register with valid data', function () use ($guest, $registration, $testEmail, $testPassword) {
    $response = $guest->api('POST', '/register', $registration);
    check($response['status'] === 200, 'status 200');
    check(($response['body']['email'] ?? '') === $testEmail, 'the new user to be returned');
    check(($response['body']['role'] ?? '') === 'user', 'a new account to get the role "user"');
    check(!isset($response['body']['passwordHash']), 'the password hash never to be sent to the browser');

    $hash = Database::connection()->query("SELECT password_hash FROM users WHERE email = '$testEmail'")->fetchColumn();
    check(str_starts_with((string) $hash, '$2y$') && password_verify($testPassword, $hash), 'the password to be stored as a bcrypt hash');
});

test('TC-02', 'Invalid and missing registration data', function () use ($guest, $registration) {
    checkError($guest->api('POST', '/register', []), 400, 'firstName');
    checkError($guest->api('POST', '/register', ['email' => 'student@'] + $registration), 400, 'email');
    checkError($guest->api('POST', '/register', ['password' => 'short1'] + $registration), 400, 'password');
    checkError($guest->api('POST', '/register', ['password' => 'onlyletters'] + $registration), 400, 'password');
    checkError($guest->api('POST', '/register', ['phone' => '12345'] + $registration), 400, 'phone');
    checkError($guest->api('POST', '/register', ['birthDate' => date('Y-m-d', strtotime('+1 day'))] + $registration), 400, 'birthDate');
    checkError($guest->api('POST', '/register', ['birthDate' => '2026-02-30'] + $registration), 400, 'birthDate');
});

test('TC-03', 'The same email cannot be registered twice (any letter case)', function () use ($guest, $registration, $testEmail) {
    checkError($guest->api('POST', '/register', ['email' => strtoupper($testEmail)] + $registration), 409, 'email');
});

test('TC-04', 'Login: wrong password, then the correct one', function () use ($customer, $testEmail, $testPassword) {
    checkError($customer->logIn($testEmail, 'wrong-password1'), 401, 'password');
    checkError($customer->logIn('nobody@example.com', 'whatever1'), 401, 'password');

    $response = $customer->logIn($testEmail, $testPassword);
    check($response['status'] === 200, 'status 200 with the right password');
    check(($customer->api('GET', '/me')['body']['email'] ?? '') === $testEmail, '/api/me to return the logged in user');
});

echo PHP_EOL . "Catalog: search, filters, sorting, pages" . PHP_EOL;

test('TC-05', 'Search with filters and sorting', function () use ($guest) {
    $response = $guest->api('GET', '/adventures/search?q=lake&sort=price-asc');
    $prices = array_column($response['body']['items'] ?? [], 'price');
    $sortedPrices = $prices;
    sort($sortedPrices);
    check($response['status'] === 200 && $response['body']['total'] === 3, '3 trips with "lake"');
    check($prices === $sortedPrices, 'prices to go from low to high');

    $response = $guest->api('GET', '/adventures/search?category=hiking&difficulty=easy&month=7');
    check(($response['body']['total'] ?? 0) > 0, 'at least one easy hiking trip in July');
    foreach ($response['body']['items'] ?? [] as $adventure) {
        check($adventure['category'] === 'hiking' && $adventure['difficulty'] === 'easy' && in_array(7, $adventure['months'], true),
            'every result to match all three filters');
    }
});

test('TC-06', 'Pagination: page 3 of 5 per page', function () use ($guest) {
    $all = $guest->api('GET', '/adventures')['body'];
    $response = $guest->api('GET', '/adventures/search?perPage=5&page=3');
    check($response['body']['pages'] === (int) ceil(count($all) / 5), 'the number of pages to be counted right');
    check(count($response['body']['items']) === count($all) - 10, 'the last page to hold the remaining trips');
    checkError($guest->api('GET', '/adventures/search?page=0'), 400, 'page');
    checkError($guest->api('GET', '/adventures/search?sort=drop_table'), 400, 'sort');
});

test('TC-07', 'SQL injection in the search is harmless', function () use ($guest) {
    $before = countRows('adventures');
    $response = $guest->api('GET', '/adventures/search?q=' . urlencode("' OR 1=1; DROP TABLE adventures; --"));
    check($response['status'] === 200 && $response['body']['total'] === 0, 'no results and no SQL error');
    check(countRows('adventures') === $before, 'the adventures table to be untouched');
});

test('TC-08', 'Missing and invalid ids give 404', function () use ($guest) {
    checkError($guest->api('GET', '/adventures/999999'), 404);
    checkError($guest->api('GET', '/adventures/abc'), 404);
    checkError($guest->api('GET', '/adventures/999999/similar'), 404);
    checkError($guest->api('GET', '/no-such-endpoint'), 404);
});

echo PHP_EOL . "Bookings (business logic)" . PHP_EOL;

$adventures = $guest->api('GET', '/adventures')['body'];
$charyn = $adventures[0];   // the first trip of the demo data
$bookingId = 0;

test('TC-09', 'A guest cannot book', function () use ($guest, $charyn) {
    checkError($guest->api('POST', '/bookings', ['adventureId' => $charyn['id']]), 401);
});

test('TC-10', 'Booking dates: past, too far, out of season', function () use ($customer, $charyn) {
    $booking = ['adventureId' => $charyn['id'], 'people' => 1, 'phone' => '+7 701 000 00 00', 'agree' => true];

    checkError($customer->api('POST', '/bookings', ['date' => date('Y-m-d')] + $booking), 400, 'date');           // today
    checkError($customer->api('POST', '/bookings', ['date' => date('Y-m-d', strtotime('+1 year +2 days'))] + $booking), 400, 'date');
    checkError($customer->api('POST', '/bookings', ['date' => 'not-a-date'] + $booking), 400, 'date');

    $outOfSeason = $customer->api('POST', '/bookings', ['date' => dateOutOfSeason($charyn)] + $booking);
    checkError($outOfSeason, 400, 'date');
    check(str_contains($outOfSeason['body']['error'] ?? '', "doesn't run"), 'the message to explain that the trip does not run then');
});

test('TC-11', 'Booking: people boundaries, phone and terms', function () use ($customer, $charyn) {
    $booking = ['adventureId' => $charyn['id'], 'date' => dateInSeason($charyn, 30), 'phone' => '+7 701 000 00 00', 'agree' => true];
    checkError($customer->api('POST', '/bookings', ['people' => 0] + $booking), 400, 'people');
    checkError($customer->api('POST', '/bookings', ['people' => 2.5] + $booking), 400, 'people');
    checkError($customer->api('POST', '/bookings', ['people' => 1, 'phone' => ''] + $booking), 400, 'phone');
    checkError($customer->api('POST', '/bookings', ['people' => 1, 'agree' => false] + $booking), 400, 'agree');
    checkError($customer->api('POST', '/bookings', ['people' => 1, 'notes' => str_repeat('a', 301)] + $booking), 400, 'notes');
});

test('TC-12', 'No more people than free places; nothing is saved on failure', function () use ($customer, $charyn) {
    $date = dateInSeason($charyn, 40);
    $placesLeft = $customer->api('GET', "/adventures/{$charyn['id']}/availability?date=$date")['body']['placesLeft'];
    $bookingsBefore = countRows('bookings');
    $historyBefore = countRows('booking_status_history');

    $response = $customer->api('POST', '/bookings', [
        'adventureId' => $charyn['id'], 'date' => $date, 'people' => $placesLeft + 1,
        'phone' => '+7 701 000 00 00', 'agree' => true,
    ]);
    checkError($response, $placesLeft + 1 > 40 ? 400 : 409, 'people');
    check(countRows('bookings') === $bookingsBefore && countRows('booking_status_history') === $historyBefore,
        'the transaction to save nothing');
});

test('TC-13', 'A valid booking: the server counts the price itself', function () use ($customer, $charyn, &$bookingId) {
    $historyBefore = countRows('booking_status_history');
    $response = $customer->api('POST', '/bookings', [
        'adventureId' => $charyn['id'], 'date' => dateInSeason($charyn, 20), 'people' => 2,
        'gear' => true, 'pickup' => true, 'phone' => '+7 701 000 00 00', 'agree' => true,
        'total' => 1,   // a hacked price from the browser must be ignored
    ]);
    $bookingId = $response['body']['id'] ?? 0;
    $expectedTotal = $charyn['price'] * 2 + 4000 * 2 + 6000;

    check($response['status'] === 200 && $bookingId > 0, 'the booking to be created');
    check(($response['body']['total'] ?? 0) === $expectedTotal, "the total to be $expectedTotal, not the price sent by the browser");
    check(($response['body']['status'] ?? '') === 'Pending', 'a new booking to be Pending');
    check(countRows('booking_status_history') === $historyBefore + 1, 'the first status to be written to the history');
});

test('TC-14', 'Cancel my own booking, but only once', function () use ($customer, &$bookingId) {
    $response = $customer->api('POST', "/bookings/$bookingId/cancel");
    check($response['status'] === 200 && ($response['body']['status'] ?? '') === 'Cancelled', 'the booking to be cancelled');
    checkError($customer->api('POST', "/bookings/$bookingId/cancel"), 400);
});

echo PHP_EOL . "Permissions and other users' data" . PHP_EOL;

$admin->logIn('admin@tropa.kz', 'admin1234');
$someoneElsesBooking = $admin->api('GET', '/bookings?q=dana')['body'][0];

test('TC-15', "A user can't see or change other people's data", function () use ($customer, $someoneElsesBooking) {
    checkError($customer->api('GET', "/bookings/{$someoneElsesBooking['id']}"), 404);
    checkError($customer->api('POST', "/bookings/{$someoneElsesBooking['id']}/cancel"), 404);
    checkError($customer->api('PUT', '/reviews/1', ['rating' => 1, 'comment' => 'Changing a review of someone else']), 404);
    checkError($customer->api('DELETE', '/reviews/1'), 404);
});

test('TC-16', 'Only administrators can use the admin API', function () use ($customer, $guest) {
    checkError($customer->api('GET', '/admin/stats'), 403);
    checkError($customer->api('DELETE', '/adventures/1'), 403);
    checkError($customer->api('PATCH', '/bookings/10001/status', ['status' => 'Confirmed']), 403);
    checkError($guest->api('GET', '/admin/stats'), 401);
    checkError($customer->api('GET', '/admin/reports'), 403);
    checkError($guest->api('GET', '/admin/reports'), 401);
    checkError($guest->api('GET', '/favorites'), 401);
});

test('TC-17', 'A review needs a completed trip', function () use ($customer, $charyn) {
    checkError($customer->api('POST', "/adventures/{$charyn['id']}/reviews", ['rating' => 5, 'comment' => 'I have never been there']), 403);
});

test('TC-18', 'Requests without the CSRF token are refused', function () use ($customer) {
    checkError($customer->api('PATCH', '/me', ['firstName' => 'Hacker'], withCsrf: false), 403);
});

echo PHP_EOL . "Admin: CRUD, status rules, XSS" . PHP_EOL;

test('TC-19', 'Adventure CRUD with validation and HTML escaping', function () use ($admin, $guest) {
    $adventure = [
        'title' => '<script>alert(1)</script> Test trip', 'location' => 'Test place', 'regionId' => 1,
        'category' => 'hiking', 'difficulty' => 'easy', 'days' => 1, 'price' => 10000, 'groupMax' => 5,
        'months' => [6, 7], 'groupTypes' => ['solo'], 'short' => 'Short text for the card',
        'description' => 'A long enough description of the automated test adventure.',
        'includes' => ['Guide', 'Tea'], 'image' => 'images/adventures/charyn.jpg',
    ];
    checkError($admin->api('POST', '/adventures', ['price' => 500] + $adventure), 400, 'price');
    checkError($admin->api('POST', '/adventures', ['months' => []] + $adventure), 400, 'months');
    checkError($admin->api('POST', '/adventures', ['regionId' => 9999] + $adventure), 400, 'regionId');

    $created = $admin->api('POST', '/adventures', $adventure)['body'];
    $id = $created['id'] ?? 0;
    check($id > 0 && $created['months'] === [6, 7] && $created['includes'] === ['Guide', 'Tea'], 'the adventure and its lists to be saved');

    // the API sends the title as plain data inside JSON (nosniff, not HTML); the website
    // shows it as text with escapeHtml(), so it is never run as a script (XSS)
    $shown = $guest->api('GET', "/adventures/$id");
    check(($shown['body']['title'] ?? '') === $adventure['title'], 'the title to come back unchanged, as JSON text');

    $updated = $admin->api('PUT', "/adventures/$id", ['price' => 12000, 'months' => [8]] + $adventure)['body'];
    check(($updated['price'] ?? 0) === 12000 && $updated['months'] === [8], 'the update to change the price and the months');

    check($admin->api('DELETE', "/adventures/$id")['status'] === 200, 'the delete to work');
    checkError($admin->api('GET', "/adventures/$id"), 404);
});

test('TC-20', 'Booking status can only move forward', function () use ($admin) {
    $future = array_values(array_filter($admin->api('GET', '/bookings?status=Confirmed')['body'], fn ($b) => $b['date'] > date('Y-m-d')))[0];
    checkError($admin->api('PATCH', "/bookings/{$future['id']}/status", ['status' => 'Completed']), 400);
    $completed = $admin->api('GET', '/bookings?status=Completed')['body'][0];
    checkError($admin->api('PATCH', "/bookings/{$completed['id']}/status", ['status' => 'Pending']), 400);
    checkError($admin->api('PATCH', "/bookings/{$completed['id']}/status", ['status' => 'Paid']), 400, 'status');
});

test('TC-21', "An admin can't delete or demote themselves", function () use ($admin) {
    $me = $admin->api('GET', '/me')['body'];
    checkError($admin->api('DELETE', "/admin/users/{$me['id']}"), 400);
    checkError($admin->api('PATCH', "/admin/users/{$me['id']}", ['role' => 'user']), 400);
});

test('TC-22', 'Private files are not served', function () use ($guest) {
    foreach (['/config.local.php', '/database/seed.sql', '/app/Core/Database.php', '/tests/run-tests.php', '/.gitignore'] as $path) {
        check($guest->page($path)['status'] === 404, "$path to answer 404");
    }
});

test('TC-25', 'Pages for the website: home numbers, similar trips, admin reports', function () use ($guest, $admin) {
    $home = $guest->api('GET', '/home');
    check($home['status'] === 200 && ($home['body']['numbers']['trips'] ?? 0) > 0, 'GET /home to give the numbers');
    check(count($home['body']['popular'] ?? []) > 0 && count($home['body']['categories'] ?? []) > 0, 'GET /home to give popular trips and categories');

    $similar = $guest->api('GET', '/adventures/1/similar');
    check($similar['status'] === 200 && is_array($similar['body']) && count($similar['body']) <= 3, 'GET /adventures/1/similar to give up to 3 trips');

    $reports = $admin->api('GET', '/admin/reports?from=2020-01-01&to=2030-12-31');
    check($reports['status'] === 200 && isset($reports['body']['monthlyRevenue'], $reports['body']['topAdventures'], $reports['body']['regionSummary']),
        'GET /admin/reports to give all the report tables');
    checkError($admin->api('GET', '/admin/reports?from=2026-12-31&to=2026-01-01'), 400, 'from');
    checkError($admin->api('GET', '/admin/reports?from=not-a-date'), 400);
});

echo PHP_EOL . "Password reset and login protection" . PHP_EOL;

test('TC-23', 'Password reset link works once', function () use ($baseUrl, $testEmail) {
    $browser = new Browser($baseUrl);
    $link = $browser->api('POST', '/password-reset', ['email' => $testEmail])['body']['demoResetLink'] ?? '';
    parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
    $token = $query['token'] ?? '';
    check(strlen($token) === 64, 'a reset link with a 64-character token (development mode)');

    $unknown = $browser->api('POST', '/password-reset', ['email' => 'nobody@example.com']);
    check($unknown['status'] === 200 && $unknown['body']['demoResetLink'] === null, 'an unknown email to get the same "ok" answer');

    checkError($browser->api('POST', '/password-reset/confirm', ['token' => $token, 'password' => 'weak']), 400, 'password');
    check($browser->api('POST', '/password-reset/confirm', ['token' => $token, 'password' => 'newpass456'])['status'] === 200, 'the new password to be saved');
    checkError($browser->api('POST', '/password-reset/confirm', ['token' => $token, 'password' => 'another789']), 400);
    check($browser->logIn($testEmail, 'newpass456')['status'] === 200, 'login with the new password');
});

test('TC-24', 'Too many wrong passwords lock the login for 5 minutes', function () use ($baseUrl) {
    $browser = new Browser($baseUrl);
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $browser->logIn('admin@tropa.kz', "wrong-password-$attempt");
    }
    checkError($browser->logIn('admin@tropa.kz', 'admin1234'), 429);
});

/* =====================================================================
   Clean up: the test user (their bookings go with them: ON DELETE CASCADE)
   ===================================================================== */

$testUser = $admin->api('GET', '/admin/users?q=' . urlencode($testEmail))['body'][0] ?? null;
if ($testUser !== null) {
    $admin->api('DELETE', "/admin/users/{$testUser['id']}");
}

echo PHP_EOL . sprintf('Passed: %d, failed: %d', $results['passed'], $results['failed']) . PHP_EOL;
foreach ($results['failures'] as $failure) {
    echo "  ✕ $failure" . PHP_EOL;
}
exit($results['failed'] === 0 ? 0 : 1);
