<?php
/** @var string $view @var string $title @var string $content @var ?array $user @var string $csrf */
$stylesheets = ['base', 'navigation', 'components'];
if (in_array($view, ['catalog', 'recipe', 'create', 'saved', 'my-recipes'], true)) {
    $stylesheets[] = 'recipes';
}
if (str_starts_with($view, 'admin/')) {
    $stylesheets[] = 'admin';
}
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
<header class="site-header"><nav class="container nav" aria-label="Main navigation">
  <a class="brand" href="<?= url('/') ?>" aria-label="Savore home">
    <img src="<?= url('/assets/images/savore-logo.webp') ?>" alt="Savore" width="547" height="231">
  </a>
  <div class="nav-links">
    <a href="<?= url('/') ?>">Home</a>
    <a href="<?= url('/catalog') ?>" <?= $view === 'catalog' ? 'aria-current="page"' : '' ?>>Catalog</a>
    <a href="<?= url('/about') ?>">About Us</a>
    <?php if ($user): ?>
      <?php
      $accountLinks = [
          'account' => ['/account', 'Account'],
          'my-recipes' => ['/my-recipes', 'My Recipes'],
          'saved' => ['/saved', 'Saved'],
          'create' => ['/create', 'Add recipe'],
      ];
      $activeAccountPage = empty($options['editing']) ? $view : null;
      ?>
      <details class="account-menu" id="accountMenu">
        <summary>Your account</summary>
        <ul class="account-menu-links">
          <?php foreach ($accountLinks as $page => [$path, $label]): ?>
            <li><a href="<?= url($path) ?>" <?= $page === $activeAccountPage ? 'aria-current="page"' : '' ?>><?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </details>
      <?php if ($user['role'] === 'admin'): ?>
        <a href="<?= url('/admin') ?>">Admin</a>
      <?php endif; ?>
      <button id="logout">Log out</button>
    <?php else: ?>
      <a href="<?= url('/login') ?>">Log in</a>
      <a class="button" href="<?= url('/register') ?>">Sign up</a>
    <?php endif; ?>
  </div>
</nav></header>
  <?= $content ?>
</body>
</html>
