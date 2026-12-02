<?php
/**
 * Error page: 403, 404, 500, 503...
 * Shown by ErrorHandler::showErrorPage() for any error on a page.
 * Variables: $status, $message (already safe for visitors: no technical details).
 */

$titles = [
    400 => 'Something is wrong with this link',
    403 => 'Access denied',
    404 => 'Page not found',
    503 => 'Temporarily unavailable',
];
$title = $titles[$status] ?? 'Something went wrong';
?>
  <main id="main">
    <section class="section">
      <div class="container">
        <div class="empty-state error-page">
          <p class="error-code" aria-hidden="true"><?= e($status) ?></p>
          <h1><?= e($title) ?></h1>
          <p class="muted"><?= e($message) ?></p>
          <a class="btn btn-primary" href="<?= url('index.php') ?>">Go to the home page</a>
          <a class="btn btn-ghost" href="<?= url('pages/adventures.php') ?>">See all adventures</a>
        </div>
      </div>
    </section>
  </main>
