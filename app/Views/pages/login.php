<?php
/** Template of the page: Log in. */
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
          <h1>Welcome back</h1>
          <p class="lead">Log in to see your picks and bookings.</p>

          <div class="alert alert-error" id="form-alert" role="alert" hidden></div>

          <form id="login-form" novalidate>
            <div class="field">
              <label for="email">Email</label>
              <input type="email" id="email" name="email" autocomplete="email" placeholder="name@mail.com">
              <p class="field-error"></p>
            </div>
            <div class="field">
              <label for="password">Password</label>
              <input type="password" id="password" name="password" autocomplete="current-password">
              <p class="field-error"></p>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
          </form>

          <div class="auth-links">
            <p><a href="<?= url('forgot.php') ?>">Forgot password?</a></p>
            <p>Don't have an account? <a href="<?= url('register.php') ?>">Register</a></p>
          </div>

        </div>
      </section>
    </div>
  </main>
