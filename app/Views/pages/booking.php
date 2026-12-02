<?php
/**
 * Template of the booking form.
 * Variables: $adventure, $user, $earliestDate, $latestDate.
 *
 * The data the script needs (price, season, group size) is passed in a
 * <script type="application/json"> block — the browser doesn't run it,
 * js/pages/booking.js reads it with JSON.parse().
 */

$tripData = [
    'id' => $adventure['id'],
    'price' => $adventure['price'],
    'months' => $adventure['months'],
    'groupMax' => $adventure['groupMax'],
];
?>
  <main id="main">
    <section class="page-head">
      <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
          <a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('pages/adventures.php') ?>">Adventures</a> /
          <a href="<?= url('pages/details.php?id=' . $adventure['id']) ?>"><?= e($adventure['title']) ?></a> / Booking
        </nav>
        <h1>Book your trip</h1>
        <p><a href="<?= url('pages/details.php?id=' . $adventure['id']) ?>">&larr; Back to the trip</a></p>
      </div>
    </section>

    <section class="section-tight">
      <div class="container">
        <div class="booking-layout">
          <div class="form-card">
            <div class="alert alert-error" id="form-alert" role="alert" hidden></div>
            <form id="booking-form" novalidate>
              <div class="field-row">
                <div class="field">
                  <label for="date">Date</label>
                  <input type="date" id="date" name="date"
                         min="<?= $earliestDate->format('Y-m-d') ?>" max="<?= $latestDate->format('Y-m-d') ?>">
                  <p class="field-hint">Runs <?= e(format_season($adventure['months'])) ?>.</p>
                  <p class="field-hint" id="availability-hint" aria-live="polite"></p>
                  <p class="field-error"></p>
                </div>
                <div class="field">
                  <label for="people">Number of people</label>
                  <input type="number" id="people" name="people" min="1" max="<?= $adventure['groupMax'] ?>" value="1" inputmode="numeric">
                  <p class="field-hint">From 1 to <?= $adventure['groupMax'] ?> people.</p>
                  <p class="field-error"></p>
                </div>
              </div>

              <div class="field">
                <span class="field-label">Extras</span>
                <label class="check"><input type="checkbox" name="gear"> Rent gear (backpack, poles, jacket) — <?= format_price(BookingService::GEAR_PRICE_PER_PERSON) ?> per person</label>
                <label class="check"><input type="checkbox" name="pickup"> Pickup from your hotel — <?= format_price(BookingService::PICKUP_PRICE_PER_GROUP) ?> per group</label>
              </div>

              <div class="field">
                <label for="phone">Contact phone</label>
                <input type="tel" id="phone" name="phone" value="<?= e($user['phone']) ?>" placeholder="+7 701 123 45 67" autocomplete="tel">
                <p class="field-hint">The guide will call or text you the day before.</p>
                <p class="field-error"></p>
              </div>

              <div class="field">
                <label for="notes">Anything we should know? <span class="optional">(optional)</span></label>
                <textarea id="notes" name="notes" maxlength="<?= BookingService::NOTES_MAX_LENGTH ?>" placeholder="Allergies, kids' ages, shoe size for rental..."></textarea>
                <p class="field-hint" id="notes-count">0 / <?= BookingService::NOTES_MAX_LENGTH ?></p>
                <p class="field-error"></p>
              </div>

              <div class="field">
                <label class="check"><input type="checkbox" name="agree"> I understand that cancellation is free up to 48 hours before the trip</label>
                <p class="field-error"></p>
              </div>

              <button type="submit" class="btn btn-primary">Confirm booking</button>
            </form>
          </div>

          <aside class="form-card summary">
            <img src="<?= e(image_src($adventure['image'])) ?>" alt="<?= e($adventure['title']) ?>">
            <h2 class="summary-title"><?= e($adventure['title']) ?></h2>
            <p class="muted small"><?= e($adventure['location']) ?> · <?= e(format_duration($adventure['days'])) ?></p>
            <ul class="summary-rows" id="summary-rows" aria-live="polite"></ul>
            <p class="muted small summary-note">You pay the guide on the day of the trip.</p>
          </aside>
        </div>
      </div>
    </section>

    <script type="application/json" id="trip-data"><?= json_for_script($tripData) ?></script>
  </main>
