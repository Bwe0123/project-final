<?php
/** Template of the page: Forgot password (two steps). */
?>
  <main id="main">
    <div class="auth-layout">
      <div class="auth-photo">
      <blockquote>
        "We picked Kolsai because the quiz said it was a step up for us. It was — and it was the best weekend of the summer."
        <cite>Dana, booked 2 trips</cite>
      </blockquote>
    </div>
      <section class="auth-panel">
        <div class="auth-box">
          <h1>Reset password</h1>
          <p class="lead">Enter the email you signed up with and we'll send you a link to set a new password.</p>

          <div class="alert alert-error" id="form-alert" role="alert" hidden></div>

          <form id="forgot-form" novalidate>
            <div class="field">
              <label for="email">Email</label>
              <input type="email" id="email" name="email" autocomplete="email">
              <p class="field-error"></p>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
          </form>

          <form id="reset-form" novalidate hidden>
            <p class="alert alert-info">Choose a new password for your account.</p>
            <div class="field">
              <label for="password">New password</label>
              <input type="password" id="password" name="password" autocomplete="new-password">
              <p class="field-hint">At least 8 characters, with letters and numbers.</p>
              <p class="field-error"></p>
            </div>
            <div class="field">
              <label for="confirmPassword">Confirm new password</label>
              <input type="password" id="confirmPassword" name="confirmPassword" autocomplete="new-password">
              <p class="field-error"></p>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Save new password</button>
          </form>

          <div class="auth-links">
            <p><a href="<?= url('login.php') ?>">Back to login</a></p>
          </div>
        </div>
      </section>
    </div>
  </main>
