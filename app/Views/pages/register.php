<?php
/** Template of the page: Create an account. */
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
          <h1>Create account</h1>
          <p class="lead">Save your answers, book trips and keep track of them in one place.</p>

          <div class="alert alert-error" id="form-alert" role="alert" hidden></div>

          <form id="register-form" novalidate>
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
              <input type="email" id="email" name="email" autocomplete="email" placeholder="name@mail.com">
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

            <div class="field">
              <span class="field-label">Profile photo <span class="optional">(optional)</span></span>
              <div class="photo-picker">
                <img class="photo-preview" id="photo-preview" src="<?= url('images/ui/avatar-empty.svg') ?>" alt="">
                <input type="file" id="photo" name="photo" accept="image/*" aria-label="Profile photo">
              </div>
              <p class="field-error"></p>
            </div>

            <div class="field">
              <label for="password">Password</label>
              <input type="password" id="password" name="password" autocomplete="new-password">
              <p class="field-hint">At least 8 characters, with letters and numbers.</p>
              <p class="field-error"></p>
            </div>

            <div class="field">
              <label for="confirmPassword">Confirm password</label>
              <input type="password" id="confirmPassword" name="confirmPassword" autocomplete="new-password">
              <p class="field-error"></p>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Register</button>
          </form>

          <div class="auth-links">
            <p>Already have an account? <a href="<?= url('login.php') ?>">Log in</a></p>
          </div>
        </div>
      </section>
    </div>
  </main>
