<?php
/**
 * "Page not found" — used by Apache (.htaccess: ErrorDocument 404 /404.php).
 * The PHP built-in server shows the same page through router.php.
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

throw HttpException::notFound("We couldn't find this page.");
