<?php
/**
 * Template of one adventure.
 * Variables: $adventure, $similar (adventures), $isGuest, $isFavorite.
 * The reviews block is filled in by js/pages/details.js.
 */

$bookingPage = 'pages/booking.php?id=' . $adventure['id'];
$bookingLink = $isGuest ? url('login.php?next=' . urlencode($bookingPage)) : url($bookingPage);
$goodFor = implode(', ', array_map(fn (string $type): string => Labels::GROUP_TYPES[$type], $adventure['groupTypes']));
?>
  <main id="main">
    <div class="details-hero">
      <img src="<?= e(image_src($adventure['image'])) ?>" alt="<?= e($adventure['title']) ?>">
    </div>

    <div class="container">
      <div class="details-layout">
        <article class="details-main">
          <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('pages/adventures.php') ?>">Adventures</a> / <?= e($adventure['title']) ?>
          </nav>
          <span class="eyebrow"><?= e($adventure['categoryName']) ?> · <?= e($adventure['region']) ?></span>

          <div class="title-row">
            <h1><?= e($adventure['title']) ?></h1>
<?php if (!$isGuest): ?>
            <button type="button" class="favorite-btn" id="favorite-button" aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>">
              <span class="heart" aria-hidden="true">♥</span>
              <span class="favorite-label"><?= $isFavorite ? 'Saved' : 'Save' ?></span>
            </button>
<?php endif; ?>
          </div>

          <p class="muted">
            <?= e($adventure['location']) ?> ·
<?php if ($adventure['rating'] !== null): ?>
            <span class="stars" aria-hidden="true"><?= format_stars($adventure['rating']) ?></span>
            <?= number_format($adventure['rating'], 1) ?>
            (<a href="#reviews"><?= $adventure['reviewsCount'] ?> <?= $adventure['reviewsCount'] === 1 ? 'review' : 'reviews' ?></a>)
<?php else: ?>
            no reviews yet
<?php endif; ?>
          </p>

          <dl class="facts">
            <div><dt>Duration</dt><dd><?= e(format_duration($adventure['days'])) ?></dd></div>
            <div><dt>Difficulty</dt><dd><span class="diff diff-<?= e($adventure['difficulty']) ?>"><?= e(Labels::DIFFICULTY[$adventure['difficulty']]) ?></span></dd></div>
            <div><dt>Group</dt><dd>up to <?= $adventure['groupMax'] ?> people</dd></div>
            <div><dt>Season</dt><dd><?= e(format_season($adventure['months'])) ?></dd></div>
          </dl>

          <p><strong><?= e($adventure['short']) ?></strong></p>
          <p><?= e($adventure['description']) ?></p>

<?php if ($adventure['includes'] !== []): ?>
          <h2>What's included</h2>
          <ul class="check-list">
<?php foreach ($adventure['includes'] as $item): ?>
            <li><?= e($item) ?></li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>

          <h2>When it runs</h2>
          <div class="month-bar" aria-hidden="true">
<?php foreach (Labels::MONTHS_SHORT as $index => $month): ?>
            <span<?= in_array($index + 1, $adventure['months'], true) ? ' class="on"' : '' ?>><?= $month ?></span>
<?php endforeach; ?>
          </div>
          <p class="muted small">Season: <?= e(format_season($adventure['months'])) ?>. Good for: <?= e($goodFor) ?>.</p>

          <section class="reviews" id="reviews" aria-labelledby="reviews-title" data-adventure-id="<?= $adventure['id'] ?>">
            <h2 id="reviews-title">Reviews</h2>
            <div id="reviews-summary"></div>
            <div id="review-form-box"></div>
            <div id="reviews-list" aria-live="polite"></div>
          </section>
        </article>

        <aside class="side-card">
          <p class="muted small no-margin">Price per person</p>
          <p class="price"><?= format_price($adventure['price']) ?></p>
          <a class="btn btn-primary btn-block" href="<?= e($bookingLink) ?>">Book now</a>
          <ul>
            <li>You pay the guide on the day, nothing online</li>
            <li>Free cancellation up to 48 hours before</li>
            <li>Gear rental and hotel pickup can be added</li>
          </ul>
<?php if ($isGuest): ?>
          <p class="small muted">You will need to log in to book.</p>
<?php endif; ?>
        </aside>
      </div>
    </div>

<?php if ($similar !== []): ?>
    <section class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">You might also like</span>
            <h2>Similar adventures</h2>
          </div>
        </div>
        <div class="card-grid">
<?php foreach ($similar as $similarAdventure): ?>
          <?php View::render('partials/adventure-card', ['adventure' => $similarAdventure]); ?>
<?php endforeach; ?>
        </div>
      </div>
    </section>
<?php endif; ?>
  </main>
