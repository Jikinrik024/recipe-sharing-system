<main>
  <form id="form" class="form">
    <p class="eyebrow">Join the community</p>
    <h1>Create account</h1>
    <p id="error" class="error"></p>
    <label>Username<input id="username" maxlength="50" autocomplete="username" required></label>
    <label>Password<input id="password" type="password" minlength="8" autocomplete="new-password" required></label>
    <label>Confirm password<input id="confirmPassword" type="password" minlength="8" autocomplete="new-password" required></label>
    <button>Create account</button>
    <p>Already registered? <a href="<?= url('/login') ?>">Log in</a></p>
  </form>
</main>
<script>
form.addEventListener('submit', async event => {
  event.preventDefault();
  try {
    await postJSON('/auth/register', {
      username: username.value,
      password: password.value,
      password_confirmation: confirmPassword.value,
    });
    location.href = url('/login');
  } catch (reason) {
    error.textContent = reason.message;
  }
});
</script>
