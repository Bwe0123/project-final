<?php
/**
 * Template of the catalog.
 * Variables: $categories (with the number of trips) — the filter lists come from the database.
 * The results are loaded by js/pages/adventures.js from /api/adventures/search.
 */

$priceOptions = [15000, 30000, 50000, 80000];
$sortOptions = [
    'rating' => 'Top rated',
    'popular' => 'Most booked',
    'price-asc' => 'Price: low to high',
    'price-desc' => 'Price: high to low',
    'days' => 'Shortest first',
    'newest' => 'Newest',
];
?>
  <main id="main">
    <section class="page-head">
      <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Adventures</nav>
        <h1>All adventures</h1>
        <p>Every route we run with local guides. Search by name or place, or narrow it down with the filters.</p>
      </div>
    </section>

    <section class="section-tight">
      <div class="container">
        <form class="filters" id="filter-form" role="search" novalidate>
          <div class="search-row">
            <label for="q" class="visually-hidden">Search</label>
            <input type="search" id="q" name="q" maxlength="100" placeholder="Search: lake, canyon, Charyn, horse...">
            <button type="submit" class="btn btn-dark">Search</button>
          </div>
          <div class="filter-row">
            <div>
              <label for="category">Activity</label>
              <select id="category" name="category">
                <option value="">All</option>
<?php foreach ($categories as $category): ?>
                <option value="<?= e($category['code']) ?>"><?= e($category['name']) ?> (<?= $category['count'] ?>)</option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="difficulty">Difficulty</label>
              <select id="difficulty" name="difficulty">
                <option value="">Any</option>
<?php foreach (Labels::DIFFICULTY as $value => $label): ?>
                <option value="<?= $value ?>"><?= $label ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="maxPrice">Max price</label>
              <select id="maxPrice" name="maxPrice">
                <option value="">Any price</option>
<?php foreach ($priceOptions as $price): ?>
                <option value="<?= $price ?>">up to <?= format_price($price) ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="month">Month</label>
              <select id="month" name="month">
                <option value="">Any month</option>
<?php foreach (Labels::MONTHS as $index => $month): ?>
                <option value="<?= $index + 1 ?>"><?= $month ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="sort">Sort by</label>
              <select id="sort" name="sort">
<?php foreach ($sortOptions as $value => $label): ?>
                <option value="<?= $value ?>"><?= $label ?></option>
<?php endforeach; ?>
              </select>
            </div>
          </div>
        </form>

        <div class="results-bar">
          <strong id="result-count" aria-live="polite"></strong>
          <button type="button" class="btn btn-ghost btn-sm" id="reset-filters">Clear filters</button>
        </div>

        <div class="card-grid" id="adventure-grid"></div>
        <nav class="pagination" id="pagination" aria-label="Pages of results"></nav>
      </div>
    </section>
  </main>
