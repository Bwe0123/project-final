<?php
/** Template of the page: Contact form. */
?>
  <main id="main">
    <section class="page-head">
      <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Contact</nav>
        <h1>Contact us</h1>
        <p>Questions about a trip, an idea for a new route, or you're a guide and want to work with us.</p>
      </div>
    </section>

    <section class="section-tight">
      <div class="container contact-layout">
        <div class="contact-info">
          <h2>Get in touch</h2>
          <p class="muted">We answer on weekdays from 10:00 to 19:00 (Almaty time).</p>
          <dl>
            <dt>Email</dt><dd><a href="mailto:hello@tropa.kz">hello@tropa.kz</a></dd>
            <dt>Phone / WhatsApp</dt><dd><a href="tel:+77010000000">+7 701 000 00 00</a></dd>
            <dt>Office</dt><dd>Almaty, Abay Ave 52</dd>
          </dl>
        </div>

        <div class="form-card">
          <div class="alert alert-error" id="form-alert" role="alert" hidden></div>
          <form id="contact-form" novalidate>
            <div class="field-row">
              <div class="field">
                <label for="name">Your name</label>
                <input type="text" id="name" name="name" autocomplete="name">
                <p class="field-error"></p>
              </div>
              <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email">
                <p class="field-error"></p>
              </div>
            </div>
            <div class="field">
              <label for="topic">Topic</label>
              <select id="topic" name="topic">
                <option value="">Choose...</option>
                <option>Question about a booking</option>
                <option>Suggest a new route</option>
                <option>I'm a guide</option>
                <option>Something else</option>
              </select>
              <p class="field-error"></p>
            </div>
            <div class="field">
              <label for="message">Message</label>
              <textarea id="message" name="message"></textarea>
              <p class="field-error"></p>
            </div>
            <button type="submit" class="btn btn-primary">Send message</button>
          </form>
        </div>
      </div>
    </section>
  </main>
