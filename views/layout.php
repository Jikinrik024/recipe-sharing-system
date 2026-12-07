<?php
/** @var string $title @var string $content @var ?array $user @var string $csrf */
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Savore</title>
<link rel="stylesheet" href="<?= url('/assets/css/base.css') ?>">
<link rel="stylesheet" href="<?= url('/assets/css/pages.css') ?>">
<script>window.SAVORE = <?= json_encode(['base' => base_url(), 'user' => $user, 'csrf' => $csrf], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= url('/assets/js/app.js') ?>"></script>
</head>
<body>
<header class="site-header"><nav class="container nav" aria-label="Main navigation">
  <a class="brand" href="<?= url('/') ?>">savore<span>.</span></a>
  <div class="nav-links">
    <a href="<?= url('/') ?>">Home</a>
    <a href="<?= url('/catalog') ?>">Catalog</a>
    <a href="<?= url('/about') ?>">About Us</a>
    <?php if ($user): ?>
      <a href="<?= url('/create') ?>">Add recipe</a>
      <a href="<?= url('/my-recipes') ?>">My Recipes</a>
      <a href="<?= url('/saved') ?>">Saved</a>
      <a href="<?= url('/account') ?>">Account</a>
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
