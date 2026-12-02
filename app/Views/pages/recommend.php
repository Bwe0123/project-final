<?php
/**
 * Template of the "Find my trip" quiz.
 * Variables: $categories — the activity chips come from the categories table.
 * The scoring is done in the browser by js/services/recommendation.js.
 */
?>
  <main id="main">
    <section class="page-head">
      <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Find my trip</nav>
        <h1>Find my trip</h1>
        <p>Six quick questions. We compare your answers with every route and tell you why each one fits — or doesn't.</p>
      </div>
    </section>

    <section class="section-tight">
      <div class="container">
        <form class="quiz" id="quiz-form" novalidate>
          <fieldset class="wide">
            <legend>1. What would you like to do?</legend>
            <p class="q-hint">Pick one or more.</p>
            <div class="chips">
<?php foreach ($categories as $category): ?>
              <label class="chip">
                <input type="checkbox" name="interests" value="<?= e($category['code']) ?>">
                <span><?= e($category['name']) ?></span>
              </label>
<?php endforeach; ?>
            </div>
            <p class="field-error"></p>
          </fieldset>

          <fieldset class="wide">
            <legend>2. How fit are you?</legend>
            <p class="q-hint">Be honest — it's the main reason people don't enjoy a trip.</p>
            <div class="options">
              <label class="option"><input type="radio" name="level" value="easy"><span>Easy<small>Walks up to 10 km, not much climbing</small></span></label>
              <label class="option"><input type="radio" name="level" value="moderate"><span>Moderate<small>5–6 hours on a trail with steep parts is fine</small></span></label>
              <label class="option"><input type="radio" name="level" value="hard"><span>Hard<small>Long days, altitude, a heavy backpack</small></span></label>
            </div>
            <p class="field-error"></p>
          </fieldset>

          <fieldset>
            <legend>3. Budget per person</legend>
            <p class="q-hint">Price of the trip itself, without extras.</p>
            <div class="range-wrap">
              <input type="range" id="budget" name="budget" min="5000" max="120000" step="1000" value="40000" aria-label="Budget per person in tenge">
              <output class="range-value" id="budget-value" for="budget"></output>
            </div>
          </fieldset>

          <fieldset>
            <legend>4. When are you going?</legend>
            <p class="q-hint">Many trips only run in summer, and skiing only in winter.</p>
            <div class="field">
              <label for="month" class="visually-hidden">Month</label>
              <select id="month" name="month">
                <option value="">Choose a month</option>
<?php foreach (Labels::MONTHS as $index => $month): ?>
                <option value="<?= $index + 1 ?>"><?= $month ?></option>
<?php endforeach; ?>
              </select>
              <p class="field-error"></p>
            </div>
          </fieldset>

          <fieldset>
            <legend>5. How long?</legend>
            <div class="options stack">
              <label class="option"><input type="radio" name="tripLength" value="day"><span>One day<small>Back home in the evening</small></span></label>
              <label class="option"><input type="radio" name="tripLength" value="weekend"><span>Weekend<small>2–3 days with a night out</small></span></label>
              <label class="option"><input type="radio" name="tripLength" value="long"><span>3 days or more<small>A proper trip</small></span></label>
            </div>
            <p class="field-error"></p>
          </fieldset>

          <fieldset>
            <legend>6. Who's coming?</legend>
            <div class="options two">
              <label class="option"><input type="radio" name="company" value="solo"><span>Just me</span></label>
              <label class="option"><input type="radio" name="company" value="couple"><span>Couple</span></label>
              <label class="option"><input type="radio" name="company" value="friends"><span>Friends</span></label>
              <label class="option"><input type="radio" name="company" value="family"><span>Family with kids</span></label>
            </div>
            <p class="field-error"></p>
          </fieldset>

          <div class="quiz-actions">
            <button type="submit" class="btn btn-primary">Show my matches</button>
            <button type="reset" class="btn btn-ghost">Start over</button>
            <p class="muted small no-margin" id="save-note"></p>
          </div>
        </form>

        <section id="results" hidden aria-live="polite">
          <div class="results-head">
            <div>
              <span class="eyebrow">Your matches</span>
              <h2 id="results-title"></h2>
              <p class="muted no-margin" id="results-note"></p>
            </div>
            <a href="<?= url('pages/adventures.php') ?>">Browse all adventures &rarr;</a>
          </div>
          <div class="card-grid" id="results-grid"></div>
        </section>
      </div>
    </section>
  </main>
