<?php
/**
 * Small helper functions for templates (app/Views).
 * Short names on purpose: they are used inside HTML, e.g. <?= e($adventure['title']) ?>
 */

declare(strict_types=1);

/* ---------- safety ---------- */

/**
 * Escapes text for HTML: <script> becomes &lt;script&gt;.
 * EVERY value printed in a template goes through e() — this is the protection against XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Data for JavaScript inside a <script> tag; "</script>" in the text can't break out of it. */
function json_for_script(mixed $data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
}

/* ---------- links ---------- */

/**
 * The web address of the project folder: "/" on localhost:8000,
 * "/tropa/" if the site lives in a sub-folder of a hosting.
 * Found by comparing the running file's address with its place in the project.
 */
function base_url(): string
{
    static $baseUrl = null;
    if ($baseUrl === null) {
        $scriptInProject = substr(realpath($_SERVER['SCRIPT_FILENAME']), strlen(realpath(BASE_PATH)));   // "/pages/details.php"
        $scriptAddress = $_SERVER['SCRIPT_NAME'] ?? $scriptInProject;                                     // "/tropa/pages/details.php"
        $baseUrl = str_ends_with($scriptAddress, $scriptInProject)
            ? substr($scriptAddress, 0, -strlen($scriptInProject)) . '/'
            : '/';
    }
    return $baseUrl;
}

/** A link to any file of the site, from any page: url('pages/adventures.php') → "/pages/adventures.php". */
function url(string $path = ''): string
{
    return base_url() . $path;
}

/** Like url(), plus "?v=<time of the last change>", so the browser never uses an old CSS/JS file. */
function asset(string $path): string
{
    $file = BASE_PATH . '/' . $path;
    $version = is_file($file) ? filemtime($file) : 0;
    return url($path) . '?v=' . $version;
}

/** 'pages/booking.php?id=3' — where to come back to after logging in. */
function current_page_path(): string
{
    $page = ltrim(substr(realpath($_SERVER['SCRIPT_FILENAME']), strlen(realpath(BASE_PATH))), '/');
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return $query === '' ? $page : "$page?$query";
}

/**
 * Where to go after logging in: the ?next= page, but only a page of THIS site.
 * "https://evil.com" or "//evil.com" would send people to another website (open redirect).
 */
function next_page_after_login(): string
{
    $next = (string) ($_GET['next'] ?? '');
    $isOwnPage = $next !== ''
        && !str_contains($next, '//')
        && !str_contains($next, ':')
        && !str_contains($next, '\\')
        && !str_starts_with($next, '/');
    return $isOwnPage ? $next : 'index.php';
}

/** Full address, e.g. http://localhost:8000/forgot.php?token=... (for password reset links). */
function absolute_url(string $path): string
{
    $configuredUrl = Config::get('app.url');
    if ($configuredUrl) {
        return rtrim($configuredUrl, '/') . '/' . $path;
    }

    $scheme = Session::isHttps() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url($path);
}

/** Photo address: uploaded photos are data URLs, others are files of the site or full links. */
function image_src(string $path): string
{
    if ($path === '') {
        return url('images/ui/placeholder.svg');
    }
    if (str_starts_with($path, 'data:') || str_starts_with($path, 'http')) {
        return $path;
    }
    return url($path);
}

/* ---------- formatting ---------- */

/** 52000 → "52 000 ₸" */
function format_price(int $amount): string
{
    return number_format($amount, 0, ',', "\u{00A0}") . "\u{00A0}₸";
}

/** "2026-10-18" → "18.10.2026" */
function format_date(?string $date): string
{
    return $date ? (new DateTimeImmutable($date))->format('d.m.Y') : '—';
}

/** "2026-10-18 14:05:00+05" → "18.10.2026 14:05" */
function format_date_time(string $timestamp): string
{
    return (new DateTimeImmutable($timestamp))->format('d.m.Y H:i');
}

function format_duration(int $days): string
{
    return $days === 1 ? '1 day' : "$days days";
}

/** 4.6 → "★★★★★", 3.2 → "★★★☆☆" */
function format_stars(?float $rating): string
{
    $filled = (int) round($rating ?? 0);
    return str_repeat('★', $filled) . str_repeat('☆', 5 - $filled);
}

/** [4, 5, 6, 9, 10] → "Apr–Jun, Sep–Oct"; a winter season [12, 1, 2, 3] → "Dec–Mar". */
function format_season(array $months): string
{
    if (count($months) === 12) {
        return 'All year';
    }

    sort($months);
    $ranges = [];
    foreach ($months as $month) {
        $last = array_key_last($ranges);
        if ($last !== null && $month === $ranges[$last]['to'] + 1) {
            $ranges[$last]['to'] = $month;
        } else {
            $ranges[] = ['from' => $month, 'to' => $month];
        }
    }

    // a winter season comes out as "Jan–Mar" + "Dec", so join the two ends of the year
    $lastIndex = count($ranges) - 1;
    if ($lastIndex > 0 && $ranges[0]['from'] === 1 && $ranges[$lastIndex]['to'] === 12) {
        $ranges[0]['from'] = $ranges[$lastIndex]['from'];
        array_pop($ranges);
    }

    return implode(', ', array_map(
        fn (array $range): string => month_range_label($range['from'], $range['to']),
        $ranges
    ));
}

function month_range_label(int $from, int $to): string
{
    $first = Labels::MONTHS_SHORT[$from - 1];
    return $from === $to ? $first : $first . '–' . Labels::MONTHS_SHORT[$to - 1];
}

/** "Pending" → <span class="badge badge-pending">Pending</span> */
function status_badge(string $status): string
{
    return '<span class="badge badge-' . e(strtolower($status)) . '">' . e($status) . '</span>';
}
