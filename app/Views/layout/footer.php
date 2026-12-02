<?php
/**
 * Layout: the bottom of every page — the footer and the <script> tags.
 *
 * The site uses plain <script> files (not modules), so the order matters:
 * shared files first, because the page scripts use their functions.
 */

$sharedScripts = [
    'js/data/constants.js',       // fixed lists: categories, months, prices of extras
    'js/core/utils.js',           // formatting, escapeHtml, URL parameters
    'js/core/api.js',             // every request to the PHP API (fetch + JSON)
    'js/core/auth.js',            // current user, logout
    'js/core/validation.js',      // form checks and error messages
    'js/components/avatar.js',
    'js/components/toast.js',
    'js/components/loader.js',    // loading / empty / error states
    'js/components/adventure-card.js',
    'js/components/header.js',    // burger menu, logout button
];
?>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-about">
        <a href="<?= url('index.php') ?>" class="logo"><img src="<?= url('images/brand/logo.svg') ?>" alt="" width="34" height="34">Tropa</a>
        <p>Trips and outdoor activities around Kazakhstan, matched to how you like to travel.</p>
      </div>
      <nav aria-label="Explore">
        <h2 class="footer-title">Explore</h2>
        <ul>
          <li><a href="<?= url('pages/adventures.php') ?>">All adventures</a></li>
          <li><a href="<?= url('pages/recommend.php') ?>">Find my trip</a></li>
          <li><a href="<?= url('profile.php') ?>">My bookings</a></li>
        </ul>
      </nav>
      <nav aria-label="Company">
        <h2 class="footer-title">Tropa</h2>
        <ul>
          <li><a href="<?= url('pages/about.php') ?>">About</a></li>
          <li><a href="<?= url('pages/contact.php') ?>">Contact</a></li>
          <li><a href="<?= url('pages/legal.php#privacy') ?>">Privacy</a></li>
          <li><a href="<?= url('pages/legal.php#terms') ?>">Terms</a></li>
        </ul>
      </nav>
      <div>
        <h2 class="footer-title">Follow us</h2>
        <ul>
          <li><a href="https://www.instagram.com/" target="_blank" rel="noopener">Instagram</a></li>
          <li><a href="https://www.facebook.com/" target="_blank" rel="noopener">Facebook</a></li>
          <li><a href="https://t.me/" target="_blank" rel="noopener">Telegram</a></li>
        </ul>
      </div>
    </div>
    <div class="container footer-bottom">
      <span>&copy; <?= date('Y') ?> Tropa. Web Programming course project.</span>
      <span>Photos from <a href="https://unsplash.com/" target="_blank" rel="noopener">Unsplash</a></span>
    </div>
  </footer>

<?php foreach ([...$sharedScripts, ...$page['scripts']] as $script): ?>
  <script src="<?= asset($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
