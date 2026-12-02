<?php
/** Template of the page: About the project. */
?>
  <main id="main">
    <section class="page-head">
      <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / About</nav>
        <h1>About Tropa</h1>
        <p>"Tropa" means "trail". We put local guides and people who want to get out of the city in the same place.</p>
      </div>
    </section>

    <section class="section">
      <div class="container split">
        <img src="<?= url('images/photos/about.jpg') ?>" alt="A hiker with a red backpack looking at a mountain valley" loading="lazy">
        <div>
          <span class="eyebrow">Why we made it</span>
          <h2>Tour lists all look the same</h2>
          <p>If you search for weekend trips from Almaty you get hundreds of offers, and every one of them says "easy" and "unforgettable". You only find out on the trail that "easy" meant 1 000 metres of climbing.</p>
          <p>So we did it the other way around. You tell us what you like and what you can handle, and every trip gets a score with an explanation. If something is harder than you asked for or doesn't run in your month, we say so.</p>
          <a class="btn btn-primary" href="<?= url('pages/recommend.php') ?>">Try it</a>
        </div>
      </div>
    </section>

    <section class="section section-sand">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">What we care about</span>
            <h2>How we choose trips</h2>
          </div>
        </div>
        <div class="values">
          <article>
            <h3>Honest difficulty</h3>
            <p>Every route is walked by us first. We rate it by distance, climbing and altitude, not by how it sells.</p>
          </article>
          <article>
            <h3>Local guides</h3>
            <p>Guides from Saty, Zhabagly, Basshi and Almaty who know the weather, the roads and where to get good plov.</p>
          </article>
          <article>
            <h3>Small groups</h3>
            <p>Most trips are capped at 6–15 people, so nobody waits an hour at every viewpoint.</p>
          </article>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <span class="eyebrow">Difficulty levels</span>
            <h2>What "easy" means here</h2>
          </div>
        </div>
        <div class="table-wrap">
          <table class="diff-table">
            <thead><tr><th>Level</th><th>Walking per day</th><th>Climbing</th><th>Who it's for</th></tr></thead>
            <tbody>
              <tr><td><span class="diff diff-easy">Easy</span></td><td>up to 10 km</td><td>under 300 m</td><td>Anyone who walks around the city without problems, kids from 7</td></tr>
              <tr><td><span class="diff diff-moderate">Moderate</span></td><td>10–16 km</td><td>300–800 m</td><td>People who do sport now and then and have hiked before</td></tr>
              <tr><td><span class="diff diff-hard">Hard</span></td><td>16+ km or technical</td><td>800 m+, altitude over 3 000 m</td><td>Regular hikers with good shoes and a strong back</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="section-tight">
      <div class="container faq">
        <h2>Questions people ask</h2>
        <details>
          <summary>Do I pay online?</summary>
          <p>No. You book here, the guide confirms, and you pay them in cash or by Kaspi on the day of the trip.</p>
        </details>
        <details>
          <summary>Can I cancel?</summary>
          <p>Yes, for free up to 48 hours before. You can cancel right from your profile.</p>
        </details>
        <details>
          <summary>What if the weather is bad?</summary>
          <p>The guide decides on the evening before. If the trip is cancelled because of weather, you can move it to another date.</p>
        </details>
        <details>
          <summary>How is the match score calculated?</summary>
          <p>Activity type gives the most points, then fitness level and budget, then trip length, season and who you're going with. Trips that don't run in your month lose a lot of points.</p>
        </details>
        <p class="faq-more">Didn't find your answer? <a href="<?= url('pages/contact.php') ?>">Write to us</a>.</p>
      </div>
    </section>
  </main>
