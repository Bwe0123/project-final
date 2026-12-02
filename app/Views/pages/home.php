<?php
/**
 * Template of the home page.
 * Variables: $numbers (trips, cheapest), $categories (with counts), $popular (adventures), $accessDenied.
 * The greeting and "Picked for you" of a logged in user are filled in by js/pages/home.js.
 */
?>
  <main id="main">
    <section class="hero">
      <div class="container">
        <div class="hero-text">
          <span class="eyebrow">Adventures around Kazakhstan</span>
          <h1>Find a trip that fits you, not the brochure.</h1>
          <p>Tell us what you enjoy, how fit you are, your budget and when you're free. We'll go through every route we run and show the ones that fit — with the reasons.</p>
          <div class="hero-actions">
            <a class="btn btn-primary" href="<?= url('pages/recommend.php') ?>">Get started</a>
            <a class="btn btn-light" href="<?= url('pages/adventures.php') ?>">Browse all trips</a>
          </div>
          <div class="hero-note">
            <div><strong><?= $numbers['trips'] ?></strong>routes with local guides</div>
            <div><strong><?= format_price($numbers['cheapest']) ?></strong>cheapest day trip</div>
            <div><strong>1–3 days</strong>most trips</div>
          </div>
        </div>
      </div>
    </section>

    <div class="container">
<?php if ($accessDenied): ?>
      <div class="alert alert-error page-alert" role="alert">The admin panel is only for administrators.</div>
<?php endif; ?>
      <div class="welcome" id="welcome" hidden></div>
    </div>

    <section class="section" id="picks" hidden>
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">Based on your answers</span>
            <h2>Picked for you</h2>
          </div>
          <a href="<?= url('pages/recommend.php?show=1') ?>">Change answers &rarr;</a>
        </div>
        <div class="card-grid" id="picks-grid"></div>
      </div>
    </section>

    <section class="section topo-bg">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">How it works</span>
            <h2>Three steps, about two minutes</h2>
          </div>
          <p>No need to scroll through every tour in Almaty. Answer a few questions and get a short list.</p>
        </div>
        <div class="steps">
          <article class="step">
            <h3>Tell us what you like</h3>
            <p>Hiking or rafting, how fit you are, your budget per person, the month and who's coming with you.</p>
          </article>
          <article class="step">
            <h3>Get a ranked shortlist</h3>
            <p>Every trip gets a match score. You see why it fits — or what doesn't, like "a step harder than your level".</p>
          </article>
          <article class="step">
            <h3>Book with a local guide</h3>
            <p>Pick a date, add gear rental or pickup if you need it. The guide confirms, and you pay on the day.</p>
          </article>
        </div>
      </div>
    </section>

    <section class="section section-sand">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">Browse by activity</span>
            <h2>What do you feel like doing?</h2>
          </div>
        </div>
        <ul class="category-list">
<?php foreach ($categories as $category): ?>
          <li>
            <a href="<?= url('pages/adventures.php?category=' . urlencode($category['code'])) ?>">
              <?= e($category['name']) ?><span><?= e($category['description']) ?> · <?= $category['count'] ?> <?= $category['count'] === 1 ? 'trip' : 'trips' ?></span>
            </a>
          </li>
<?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">Most loved</span>
            <h2>Popular this season</h2>
          </div>
          <a href="<?= url('pages/adventures.php') ?>">See all adventures &rarr;</a>
        </div>
        <div class="card-grid">
<?php foreach ($popular as $adventure): ?>
          <?php View::render('partials/adventure-card', ['adventure' => $adventure]); ?>
<?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="section-tight">
      <div class="container">
        <div class="tip-strip">
          <img src="<?= url('images/photos/campfire.jpg') ?>" alt="A group of friends sitting around a campfire in the forest" loading="lazy">
          <div>
            <span class="eyebrow">First time?</span>
            <h2>Start with a day trip</h2>
            <p>Most people who are new to the mountains go to Charyn Canyon or Big Almaty Lake first. Both are back in the city the same evening and cost under 20 000 ₸.</p>
            <a class="btn btn-light" href="<?= url('pages/adventures.php?sort=days') ?>">Show the shortest trips</a>
          </div>
        </div>
      </div>
    </section>
  </main>
