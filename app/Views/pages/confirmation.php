<?php
/**
 * Template of one booking: the details and the history of its status.
 * Variables: $booking (with 'history'), $isNew (true right after booking).
 */

$extras = array_keys(array_filter(['gear rental' => $booking['gear'], 'hotel pickup' => $booking['pickup']]));
?>
  <main id="main">
    <section class="section">
      <div class="container">
        <div class="confirm-box">
<?php if ($isNew): ?>
          <div class="confirm-icon" aria-hidden="true">✓</div>
          <h1>Booking received</h1>
          <p class="muted">Your request went to the guide. The status changes to <strong>Confirmed</strong> once they approve it — usually within a day.</p>
<?php else: ?>
          <h1>Booking #<?= $booking['id'] ?></h1>
<?php endif; ?>

          <dl class="confirm-details">
            <div><dt>Booking ID</dt><dd>#<?= $booking['id'] ?></dd></div>
            <div>
              <dt>Adventure</dt>
              <dd>
<?php if ($booking['adventureId'] !== null): ?>
                <a href="<?= url('pages/details.php?id=' . $booking['adventureId']) ?>"><?= e($booking['title']) ?></a>
<?php else: ?>
                <?= e($booking['title']) ?> <span class="muted small">(no longer offered)</span>
<?php endif; ?>
              </dd>
            </div>
            <div><dt>Date</dt><dd><?= format_date($booking['date']) ?></dd></div>
            <div><dt>People</dt><dd><?= $booking['people'] ?></dd></div>
            <div><dt>Extras</dt><dd><?= e($extras === [] ? 'none' : implode(', ', $extras)) ?></dd></div>
            <div><dt>Total</dt><dd><?= format_price($booking['total']) ?></dd></div>
            <div><dt>Status</dt><dd><?= status_badge($booking['status']) ?></dd></div>
          </dl>

          <h2 class="history-title">Status history</h2>
          <ol class="status-history">
<?php foreach ($booking['history'] as $change): ?>
            <li>
              <?= status_badge($change['newStatus']) ?>
              <span class="muted small"><?= format_date_time($change['changedAt']) ?> · <?= $change['changedByRole'] === 'admin' ? 'by Tropa' : 'by ' . e($change['changedBy']) ?></span>
            </li>
<?php endforeach; ?>
          </ol>

          <a class="btn btn-primary" href="<?= url('profile.php#bookings') ?>">View my bookings</a>
          <a class="btn btn-ghost" href="<?= url('pages/adventures.php') ?>">Back to adventures</a>
        </div>
      </div>
    </section>
  </main>
