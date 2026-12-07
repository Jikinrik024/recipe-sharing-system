<main class="container">
  <section class="form">
    <p class="eyebrow">Account settings</p>
    <h1>Your profile</h1>
    <dl class="profile-details">
      <dt>Username</dt>
      <dd id="profileUsername"><?= e($user['username']) ?></dd>
      <dt>Account status</dt>
      <dd id="profileType"><?= $user['email_verified_at'] !== null ? 'Verified' : 'Base' ?></dd>
    </dl>
    <div class="section-links">
      <a href="<?= url('/saved') ?>">Saved recipes</a>
      <a href="<?= url('/my-recipes') ?>">My Recipes</a>
      <a href="<?= url('/create') ?>">Add a recipe</a>
    </div>
    <h2>Edit profile</h2>
    <form id="profileForm">
      <label>Username<input name="username" maxlength="50" autocomplete="username" value="<?= e($user['username']) ?>" required></label>
      <button>Save profile</button>
      <p id="profileMessage" role="status"></p>
    </form>
    <h2>Your email</h2>
    <p id="verificationState"><?= $user['email_verified_at'] !== null ? 'Your email is verified.' : 'Verify your email before submitting recipes.' ?></p>
    <p id="error" class="error" role="alert"></p>
    <p id="status" class="success" role="status"></p>
    <form id="emailForm">
      <label>Email address<input name="email" type="email" maxlength="100" autocomplete="email" value="<?= e($user['email'] ?? '') ?>" required></label>
      <button>Save email and send verification</button>
    </form>
    <button id="resend" type="button" <?= empty($user['email']) || $user['email_verified_at'] !== null ? 'hidden' : '' ?>>Resend verification email</button>
  </section>
</main>
<script>
const profileForm = document.querySelector('#profileForm');
const profileMessage = document.querySelector('#profileMessage');
profileForm.addEventListener('submit', async event => {
  event.preventDefault();
  const username = profileForm.elements.namedItem('username');
  try {
    const result = await postJSON('/auth/profile', { username: username.value });
    username.value = result.username;
    document.querySelector('#profileUsername').textContent = result.username;
    profileMessage.className = 'success';
    profileMessage.textContent = 'Profile updated.';
  } catch (reason) {
    profileMessage.className = 'error';
    profileMessage.textContent = reason.message;
  }
});

const emailForm = document.querySelector('#emailForm');
const accountError = document.querySelector('#error');
const accountStatus = document.querySelector('#status');
const resend = document.querySelector('#resend');
async function requestVerification(path, body) {
  accountError.textContent = '';
  accountStatus.textContent = '';
  try {
    const result = await postJSON(path, body);
    document.querySelector('#profileType').textContent = result.email_verified ? 'Verified' : 'Base';
    document.querySelector('#verificationState').textContent = result.email_verified
      ? 'Your email is verified.'
      : 'Verify your email before submitting recipes.';
    resend.hidden = result.email_verified;
    if (result.email_verified) accountStatus.textContent = 'Your email is already verified.';
    else if (result.email_sent) accountStatus.textContent = 'Check your inbox for the verification link.';
    else accountError.textContent = 'The verification email could not be sent. Please try again later.';
  } catch (reason) {
    accountError.textContent = reason.message;
  }
}

emailForm.addEventListener('submit', event => {
  event.preventDefault();
  requestVerification('/auth/email', { email: emailForm.elements.namedItem('email').value });
});
resend.addEventListener('click', () => requestVerification('/auth/email/resend-verification', {}));
</script>
