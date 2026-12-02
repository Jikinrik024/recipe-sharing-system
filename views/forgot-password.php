<main>
  <form id="form" class="form">
    <p class="eyebrow">Account recovery</p>
    <h1>Forgot password?</h1>
    <p>Enter the verified email address on your account. If it matches, we will send a reset link.</p>
    <p id="error" class="error" role="alert"></p>
    <p id="status" class="success" role="status"></p>
    <label>Email<input id="email" type="email" autocomplete="email" required></label>
    <button>Send reset link</button>
    <p><a href="<?= url('/login') ?>">Return to login</a></p>
  </form>
</main>
<script>
form.addEventListener('submit', async event => {
  event.preventDefault();
  error.textContent = '';
  try {
    await postJSON('/auth/password-reset/request', { email: email.value });
    status.textContent = 'If an account exists for that email, a password reset link will be sent.';
  } catch (reason) {
    error.textContent = reason.message;
  }
});
</script>
