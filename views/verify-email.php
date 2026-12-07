<main class="container">
  <section class="form">
    <p class="eyebrow">Email verification</p>
    <h1>Verify your email</h1>
    <p id="status" role="status">Use the button below to verify your Savore account.</p>
    <p id="error" class="error" role="alert"></p>
    <button id="verify" type="button">Verify email address</button>
    <p><a href="<?= url($user ? '/account' : '/login') ?>"><?= $user ? 'Return to Account' : 'Log in' ?></a></p>
  </section>
</main>
<script src="<?= url('/assets/js/verify-email.js') ?>" defer></script>
