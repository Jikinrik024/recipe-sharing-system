<?php
/** @var string $view @var string $title @var string $content @var ?array $user @var string $csrf */
$stylesheets = ['base', 'navigation', 'components'];
if (in_array($view, ['catalog', 'public-profile', 'recipe', 'create', 'saved', 'my-recipes'], true)) {
    $stylesheets[] = 'recipes';
}
if (str_starts_with($view, 'admin/')) {
    $stylesheets[] = 'admin';
}
$stylesheets[] = 'savore-ui';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Savore</title>
<?php if ($view === 'home' || $view === 'catalog'): ?>
<meta name="description" content="<?= e($view === 'catalog' ? 'Browse community recipes by dish type, cuisine, taste, or rating on Savore.' : 'Discover recipes shared by home cooks, save your favorites, and share your own on Savore.') ?>">
<?php endif; ?>
<?php foreach ($stylesheets as $stylesheet): ?>
<link rel="stylesheet" href="<?= url('/assets/css/' . $stylesheet . '.css') ?>">
<?php endforeach; ?>
<script>window.SAVORE = <?= json_encode(['base' => base_url(), 'user' => $user, 'csrf' => $csrf], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= url('/assets/js/app.js') ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header"><nav class="container nav" aria-label="Main navigation">
  <a class="brand" href="<?= url('/') ?>" aria-label="Savore home">
    <img src="<?= url('/assets/images/savore-logo.webp') ?>" alt="Savore" width="547" height="231">
  </a>
  <form class="nav-search" method="get" action="<?= url('/catalog') ?>" role="search" aria-label="Search recipes">
    <input type="search" name="search" aria-label="Search recipes" placeholder="Search for easy dinner">
    <button type="submit" aria-label="Submit recipe search"></button>
  </form>
  <div class="nav-links">
    <a href="<?= url('/catalog?directory=1') ?>" <?= $view === 'catalog' ? 'aria-current="page"' : '' ?>>Catalog</a>
    <a href="<?= url('/about') ?>" <?= $view === 'about' ? 'aria-current="page"' : '' ?>>About Us</a>
    <?php if ($user): ?>
      <?php
      $accountLinks = [
          'account' => ['/account', 'Settings'],
          'my-recipes' => ['/my-recipes', 'My Recipes'],
          'saved' => ['/saved', 'Saved'],
          'create' => ['/create', 'Add recipe'],
      ];
      $activeAccountPage = empty($options['editing']) ? $view : null;
      ?>
      <a href="<?= url('/my-recipes') ?>">Profile</a>
      <details class="account-menu" id="accountMenu">
        <summary aria-label="Account menu"><span aria-hidden="true">☰</span></summary>
        <ul class="account-menu-links">
          <?php foreach ($accountLinks as $page => [$path, $label]): ?>
            <li><a href="<?= url($path) ?>" <?= $page === $activeAccountPage ? 'aria-current="page"' : '' ?>><?= e($label) ?></a></li>
          <?php endforeach; ?>
          <li><button type="button" class="report-button" aria-label="Report a concern" title="Report a concern" data-report-path="/reports/concerns"><span aria-hidden="true">&#9872;</span>Report</button></li>
          <li><button type="button" id="logout">Log out</button></li>
        </ul>
      </details>
      <?php if ($user['role'] === 'admin'): ?>
        <a href="<?= url('/admin') ?>">Admin</a>
      <?php endif; ?>
    <?php else: ?>
      <a class="sign-in" href="<?= url('/login') ?>">Sign In</a>
      <a class="button" href="<?= url('/register') ?>">Sign Up</a>
    <?php endif; ?>
  </div>
</nav></header>
  <div id="main-content" tabindex="-1"><?= $content ?></div>
  <div id="loader-overlay" role="status" hidden>
    <span class="loading-spinner" aria-hidden="true"></span>
    <span>Loading&hellip;</span>
  </div>
  <?php if ($user): ?>
    <?php require __DIR__ . '/report-dialog.php'; ?>
    <script src="<?= url('/assets/js/report.js') ?>" defer></script>
  <?php endif; ?>
</body>
</html>
