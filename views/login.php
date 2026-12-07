<main>
  <form id="form" class="form">
    <p class="eyebrow">Welcome back</p>
    <h1>Log in</h1>
    <p id="error" class="error"></p>
    <label>Username<input id="username" autocomplete="username" required></label>
    <label>Password<input id="password" type="password" autocomplete="current-password" required></label>
    <button>Log in</button>
    <p><a href="<?= url('/forgot-password') ?>">Forgot your password?</a></p>
    <p>New here? <a href="<?= url('/register') ?>">Create an account</a></p>
  </form>
</main>
<script>
form.addEventListener('submit', async event => {
  event.preventDefault();
  try {
    await postJSON('/auth/login', {
      username: username.value,
      password: password.value,
    });
    location.href = url('/account');
  } catch (reason) {
    error.textContent = reason.message;
  }
});
</script>
