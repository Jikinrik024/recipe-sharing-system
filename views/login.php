<main class="auth-page">
  <div class="container auth-layout">
    <div class="auth-intro">
      <h1>Craving something again?</h1>
      <p>Sign in to pick up where you left off and check your saved recipes.</p>
    </div>
    <form id="form" class="form auth-panel">
      <p id="error" class="error" role="alert"></p>
      <label>Email or username<input id="identifier" name="identifier" autocomplete="username" autocapitalize="none" spellcheck="false" required></label>
      <label>Password<input id="password" type="password" autocomplete="current-password" placeholder="Enter your password" required></label>
      <a class="auth-forgot" href="<?= url('/forgot-password') ?>">Forgot password?</a>
      <button type="submit">Sign In</button>
      <p>Don’t have an account? <a href="<?= url('/register') ?>">Sign Up</a></p>
    </form>
  </div>
</main>
<script src="<?= url('/assets/js/login.js') ?>" defer></script>
