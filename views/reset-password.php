<main>
  <form id="form" class="form">
    <p class="eyebrow">Account recovery</p>
    <h1>Reset password</h1>
    <p id="error" class="error" role="alert"></p>
    <p id="status" class="success" role="status"></p>
    <label>New password<input id="password" type="password" minlength="8" autocomplete="new-password" required></label>
    <label>Confirm password<input id="confirmation" type="password" minlength="8" autocomplete="new-password" required></label>
    <button>Save new password</button>
    <p><a href="<?= url('/login') ?>">Return to login</a></p>
  </form>
</main>
<script src="<?= url('/assets/js/reset-password.js') ?>" defer></script>
