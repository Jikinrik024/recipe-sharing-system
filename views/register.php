<main>
  <form id="form" class="form">
    <p class="eyebrow">Join the community</p>
    <h1>Create account</h1>
    <p id="error" class="error"></p>
    <p id="status" class="success" role="status"></p>
    <label>Username<input id="username" maxlength="50" autocomplete="username" required></label>
    <label>Email<input id="email" type="email" maxlength="100" autocomplete="email" required></label>
    <label>Password<input id="password" type="password" minlength="8" autocomplete="new-password" required></label>
    <label>Confirm password<input id="confirmPassword" type="password" minlength="8" autocomplete="new-password" required></label>
    <button>Create account</button>
    <p>Already registered? <a href="<?= url('/login') ?>">Log in</a></p>
  </form>
</main>
<script>
const registrationStatus = document.querySelector('#status');
form.addEventListener('submit', async event => {
  event.preventDefault();
  try {
    const result = await postJSON('/auth/register', {
      username: username.value,
      email: email.value,
      password: password.value,
      password_confirmation: confirmPassword.value,
    });
    registrationStatus.textContent = result.verification_sent
      ? 'Account created. Check your email to verify your address. You may sign in while you wait.'
      : 'Account created, but the verification message could not be sent. Sign in and retry from Account.';
    error.textContent = '';
    form.reset();
  } catch (reason) {
    error.textContent = reason.message;
  }
});
</script>
