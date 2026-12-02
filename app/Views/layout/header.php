<?php
/**
 * Layout: the top of every page — <head>, logo and menu.
 *
 * Variables: $page (title, description, css, nav), $currentUser (array, or null for guests).
 * The menu is built on the server: guests, users and admins get different links.
 */

$menu = [
    'home' => ['Home', 'index.php'],
    'adventures' => ['Adventures', 'pages/adventures.php'],
    'recommend' => ['Find my trip', 'pages/recommend.php'],
    'about' => ['About', 'pages/about.php'],
];
if ($currentUser !== null) {
    $menu['profile'] = ['My profile', 'profile.php'];
}
if (($currentUser['role'] ?? '') === 'admin') {
    $menu['admin'] = ['Admin', 'admin.php'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page['title']) ?></title>
  <meta name="description" content="<?= e($page['description']) ?>">
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <link rel="icon" href="<?= url('images/brand/logo.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bitter:wght@600;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/layout.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
<?php if ($page['css'] !== null): ?>
  <link rel="stylesheet" href="<?= asset('css/pages/' . $page['css'] . '.css') ?>">
<?php endif; ?>
</head>
<body data-root="<?= e(base_url()) ?>">
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header">
    <div class="container header-inner">
      <a href="<?= url('index.php') ?>" class="logo"><img src="<?= url('images/brand/logo.svg') ?>" alt="" width="34" height="34">Tropa</a>
      <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav">
        <span></span><span></span><span></span>
      </button>
      <nav class="main-nav" id="main-nav" aria-label="Main">
        <ul>
<?php foreach ($menu as $key => [$label, $link]): ?>
          <li><a href="<?= url($link) ?>"<?= $key === $page['nav'] ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a></li>
<?php endforeach; ?>
        </ul>
        <div class="nav-actions">
<?php if ($currentUser !== null): ?>
          <a class="nav-user" href="<?= url('profile.php') ?>">
            <?php View::render('partials/avatar', ['user' => $currentUser]); ?>
            <span data-user-name><?= e($currentUser['firstName']) ?></span>
          </a>
          <button type="button" class="btn btn-ghost btn-sm" data-logout>Log out</button>
<?php else: ?>
          <a class="btn btn-ghost btn-sm" href="<?= url('login.php') ?>">Log in</a>
          <a class="btn btn-primary btn-sm" href="<?= url('register.php') ?>">Sign up</a>
<?php endif; ?>
        </div>
      </nav>
    </div>
  </header>

