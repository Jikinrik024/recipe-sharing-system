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
    profileMessage.textContent = result.username_filtered
      ? 'Your username was changed to ' + result.username + '. Use it next time you sign in.'
      : 'Profile updated.';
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
    resend.hidden = result.email_verified && !result.pending_change;
    if (result.pending_change) {
      if (result.email_sent) accountStatus.textContent = 'Check the new address for your verification link.';
      else accountError.textContent = 'Verification email could not be sent. Please retry.';
    } else if (result.email_verified) accountStatus.textContent = 'Your email is already verified.';
    else if (result.email_sent) accountStatus.textContent = 'Check your inbox for the verification link.';
    else accountError.textContent = 'The verification email could not be sent. Please try again later.';
  } catch (reason) {
    accountError.textContent = reason.message;
  }
}

emailForm.addEventListener('submit', event => {
  event.preventDefault();
  const password = emailForm.elements.namedItem('password');
  requestVerification('/auth/email', { email: emailForm.elements.namedItem('email').value, password: password.value });
  password.value = '';
});
resend.addEventListener('click', () => requestVerification('/auth/email/resend-verification', {}));
