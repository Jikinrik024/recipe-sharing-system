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
    <button type="submit">Create account</button>
    <p>Already registered? <a href="<?= url('/login') ?>">Log in</a></p>
  </form>
</main>
<script src="<?= url('/assets/js/register.js') ?>" defer></script>
