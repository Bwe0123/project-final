<?php
/**
 * Adventure card for lists rendered on the server (home page, "similar adventures").
 * Lists that change without reloading the page (catalog, quiz results) build the
 * same card in JavaScript: js/components/adventure-card.js.
 *
 * Variable: $adventure
 */

$link = url('pages/details.php?id=' . $adventure['id']);
?>
<article class="card">
  <a class="card-media" href="<?= e($link) ?>">
    <img src="<?= e(image_src($adventure['image'])) ?>" alt="<?= e($adventure['title']) ?>" loading="lazy">
    <span class="card-tag"><?= e($adventure['categoryName']) ?></span>
  </a>
  <div class="card-body">
    <p class="card-loc"><?= e($adventure['region']) ?> · <?= e(format_duration($adventure['days'])) ?></p>
    <h3 class="card-title"><a href="<?= e($link) ?>"><?= e($adventure['title']) ?></a></h3>
    <div class="card-meta">
<?php if ($adventure['rating'] !== null): ?>
      <span><span class="stars" aria-hidden="true"><?= format_stars($adventure['rating']) ?></span> <?= number_format($adventure['rating'], 1) ?> <span class="muted">(<?= $adventure['reviewsCount'] ?>)</span></span>
<?php else: ?>
      <span class="muted">New — no reviews yet</span>
<?php endif; ?>
      <span class="diff diff-<?= e($adventure['difficulty']) ?>"><?= e(Labels::DIFFICULTY[$adventure['difficulty']]) ?></span>
    </div>
    <div class="card-foot">
      <span class="price"><?= format_price($adventure['price']) ?> <small>/ person</small></span>
      <a class="btn btn-outline btn-sm" href="<?= e($link) ?>">View details</a>
    </div>
  </div>
</article>
