<main>
  <section class="form">
    <p class="eyebrow">Account settings</p>
    <h1>Your email</h1>
    <p><?= $user['email_verified_at'] !== null ? 'Your email is verified.' : 'Verify your email before submitting recipes.' ?></p>
    <p id="error" class="error" role="alert"></p>
    <p id="status" class="success" role="status"></p>
    <form id="emailForm">
      <label>Email address<input id="email" type="email" maxlength="100" autocomplete="email" value="<?= e($user['email'] ?? '') ?>" required></label>
      <button>Save email and send verification</button>
    </form>
    <?php if (!empty($user['email']) && $user['email_verified_at'] === null): ?>
      <button id="resend" type="button">Resend verification email</button>
    <?php endif; ?>
  </section>
</main>
<script>
emailForm.addEventListener('submit', async event => {
  event.preventDefault();
  error.textContent = '';
  try {
    const result = await postJSON('/auth/email', { email: email.value });
    status.textContent = result.email_sent
      ? 'Email saved. Check your inbox for the verification link.'
      : 'Email saved, but the verification message could not be sent. Try again later.';
    if (result.email_sent) location.reload();
  } catch (reason) {
    error.textContent = reason.message;
  }
});

const resend = document.querySelector('#resend');
if (resend) resend.addEventListener('click', async () => {
  error.textContent = '';
  try {
    const result = await postJSON('/auth/email/resend-verification', {});
    status.textContent = result.email_sent ? 'Verification email sent.' : 'Your email is already verified.';
  } catch (reason) {
    error.textContent = reason.message;
  }
});
</script>
