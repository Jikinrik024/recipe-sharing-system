<main>
  <section class="form">
    <p class="eyebrow">Email verification</p>
    <h1>Verify your email</h1>
    <p id="status" role="status">Use the button below to verify your Savore account.</p>
    <p id="error" class="error" role="alert"></p>
    <button id="verify" type="button">Verify email address</button>
    <p><a href="<?= url('/login') ?>">Return to login</a></p>
  </section>
</main>
<script>
const verificationToken = location.hash.slice(1);
verify.addEventListener('click', async () => {
  error.textContent = '';
  if (!/^[a-f0-9]{64}$/.test(verificationToken)) {
    error.textContent = 'This verification link is invalid or expired.';
    return;
  }
  verify.disabled = true;
  try {
    await postJSON('/auth/email/verify', { token: verificationToken });
    status.textContent = 'Email verified. You can now submit recipes.';
  } catch (reason) {
    error.textContent = reason.message;
    verify.disabled = false;
  }
});
</script>
