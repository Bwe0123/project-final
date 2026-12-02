<?php
/**
 * Template of the profile page. The boxes are filled in by js/pages/profile.js
 * with data from the API (profile, saved trips, bookings), so everything can
 * change without reloading the page.
 */
?>
  <main id="main">
    <section class="page-head">
      <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / My profile</nav>
        <h1>My profile</h1>
        <p>Your details, travel preferences and all your bookings.</p>
      </div>
    </section>

    <section class="section-tight">
      <div class="container profile-layout">
        <aside class="form-card profile-card" id="profile-card"></aside>

        <div>
          <section class="panel" id="edit-panel" hidden>
            <div class="panel-head"><h2>Edit profile</h2></div>
            <div class="alert alert-error" id="form-alert" role="alert" hidden></div>
            <form id="edit-form" novalidate>
              <div class="field">
                <span class="field-label">Photo</span>
                <div class="photo-picker">
                  <img class="photo-preview" id="photo-preview" src="<?= url('images/ui/avatar-empty.svg') ?>" alt="">
                  <input type="file" id="photo" name="photo" accept="image/*" aria-label="New profile photo">
                  <button type="button" class="btn btn-ghost btn-sm" id="remove-photo">Remove</button>
                </div>
                <p class="field-error"></p>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="firstName">First name</label>
                  <input type="text" id="firstName" name="firstName" autocomplete="given-name">
                  <p class="field-error"></p>
                </div>
                <div class="field">
                  <label for="lastName">Last name</label>
                  <input type="text" id="lastName" name="lastName" autocomplete="family-name">
                  <p class="field-error"></p>
                </div>
              </div>
              <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email">
                <p class="field-error"></p>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="phone">Phone <span class="optional">(optional)</span></label>
                  <input type="tel" id="phone" name="phone" autocomplete="tel" placeholder="+7 701 123 45 67">
                  <p class="field-error"></p>
                </div>
                <div class="field">
                  <label for="birthDate">Date of birth <span class="optional">(optional)</span></label>
                  <input type="date" id="birthDate" name="birthDate">
                  <p class="field-error"></p>
                </div>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="password">New password <span class="optional">(leave empty to keep)</span></label>
                  <input type="password" id="password" name="password" autocomplete="new-password">
                  <p class="field-error"></p>
                </div>
                <div class="field">
                  <label for="confirmPassword">Repeat new password</label>
                  <input type="password" id="confirmPassword" name="confirmPassword" autocomplete="new-password">
                  <p class="field-error"></p>
                </div>
              </div>
              <button type="submit" class="btn btn-primary">Save changes</button>
              <button type="button" class="btn btn-ghost" id="cancel-edit">Cancel</button>
            </form>
          </section>

          <section class="panel">
            <div class="panel-head">
              <h2>My travel preferences</h2>
              <a href="<?= url('pages/recommend.php?show=1') ?>">Update &rarr;</a>
            </div>
            <div id="prefs"></div>
          </section>

          <section class="panel" id="saved">
            <div class="panel-head">
              <h2>Saved trips <span class="muted" id="saved-count"></span></h2>
              <a href="<?= url('pages/adventures.php') ?>">Find more &rarr;</a>
            </div>
            <div id="saved-list"></div>
          </section>

          <section class="panel" id="bookings">
            <div class="panel-head">
              <h2>My bookings <span class="muted" id="bookings-count"></span></h2>
              <a href="<?= url('pages/adventures.php') ?>">Book another trip &rarr;</a>
            </div>
            <div class="table-wrap">
              <table class="table-nowrap">
                <thead>
                  <tr><th>ID</th><th>Adventure</th><th>Date</th><th>People</th><th>Total</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr>
                </thead>
                <tbody id="bookings-body"></tbody>
              </table>
            </div>
          </section>
        </div>
      </div>
    </section>
  </main>
