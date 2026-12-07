<main class="auth-page">
  <div class="container auth-layout">
    <div class="auth-intro">
      <h1>Your next favorite meal starts here.</h1>
      <p>Sign up to save recipes, organize cravings, and never run out of what to cook.</p>
    </div>
    <form id="form" class="form auth-panel">
      <p id="error" class="error" role="alert"></p>
      <p id="status" class="success" role="status"></p>
      <label>Username<input id="username" maxlength="50" autocomplete="username" placeholder="Create a username" required></label>
      <label>Email<input id="email" type="email" maxlength="100" autocomplete="email" placeholder="Enter your email" required></label>
      <label>Password<input id="password" type="password" minlength="8" autocomplete="new-password" placeholder="Create a password" required></label>
      <label>Confirm password<input id="confirmPassword" type="password" minlength="8" autocomplete="new-password" placeholder="Confirm your password" required></label>
      <button type="submit">Sign Up</button>
      <p>Already have an account? <a href="<?= url('/login') ?>">Sign In</a></p>
    </form>
  </div>
</main>
<script src="<?= url('/assets/js/register.js') ?>" defer></script>
