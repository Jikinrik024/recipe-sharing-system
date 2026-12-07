<div class="profile-intro">
  <div class="profile-avatar" aria-hidden="true"><?= e(mb_substr($user['username'], 0, 1)) ?></div>
  <h1>@<?= e($user['username']) ?></h1>
  <a class="button" href="<?= url('/account') ?>">Edit Profile</a>
</div>
<?php require __DIR__ . '/profile-tabs.php'; ?>
