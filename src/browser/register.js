const form = document.querySelector('#form');
const error = document.querySelector('#error');
const username = document.querySelector('#username');
const email = document.querySelector('#email');
const password = document.querySelector('#password');
const confirmPassword = document.querySelector('#confirmPassword');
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
    if (result.username_filtered) registrationStatus.textContent += ' Sign in with your assigned username: ' + result.username + '.';
    error.textContent = '';
    form.reset();
  } catch (reason) {
    error.textContent = reason.message;
  }
});
