<main>
  <div class="page-band"><div class="container">Settings</div></div>
  <div class="container">
    <a class="back-link" href="<?= url('/my-recipes') ?>"><span aria-hidden="true">←</span> Back to profile</a>
    <div class="settings-layout">
      <nav class="settings-nav" aria-label="Settings">
        <a href="#edit-profile">Edit profile</a>
        <a href="#account-security">Account &amp; security</a>
        <a href="<?= url('/about') ?>">About Us</a>
      </nav>
  <section class="form">
    <p class="eyebrow">Account settings</p>
    <h1>Your profile</h1>
    <dl class="profile-details">
      <dt>Username</dt>
      <dd id="profileUsername"><?= e($user['username']) ?></dd>
      <dt>Account status</dt>
      <dd id="profileType"><?= $user['email_verified_at'] !== null ? 'Verified' : 'Base' ?></dd>
    </dl>
    <div class="section-links">
      <a href="<?= url('/saved') ?>">Saved recipes</a>
      <a href="<?= url('/my-recipes') ?>">My Recipes</a>
      <a href="<?= url('/create') ?>">Add a recipe</a>
    </div>
    <h2 id="edit-profile">Edit profile</h2>
    <form id="profileForm">
      <label>Username<input name="username" maxlength="50" autocomplete="username" value="<?= e($user['username']) ?>" required></label>
      <button>Save profile</button>
      <p id="profileMessage" role="status"></p>
    </form>
    <h2 id="account-security">Account &amp; security</h2>
    <p id="verificationState"><?= $user['email_verified_at'] !== null ? 'Your email is verified.' : 'Verify your email before submitting recipes.' ?></p>
    <p id="error" class="error" role="alert"></p>
    <p id="status" class="success" role="status"></p>
    <form id="emailForm">
      <label>Email address<input name="email" type="email" maxlength="100" autocomplete="email" value="<?= e($user['email'] ?? '') ?>" required></label>
      <button>Save email and send verification</button>
    </form>
    <button id="resend" type="button" <?= empty($user['email']) || $user['email_verified_at'] !== null ? 'hidden' : '' ?>>Resend verification email</button>
  </section>
    </div>
  </div>
</main>
<script src="<?= url('/assets/js/account.js') ?>" defer></script>
