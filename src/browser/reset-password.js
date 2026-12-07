const resetToken = location.hash.slice(1);
const form = document.querySelector('#form');
const error = document.querySelector('#error');
const password = document.querySelector('#password');
const confirmation = document.querySelector('#confirmation');
const message = document.querySelector('#status');

form.addEventListener('submit', async event => {
  event.preventDefault();
  error.textContent = '';
  try {
    await postJSON('/auth/password-reset/complete', {
      token: resetToken,
      password: password.value,
      password_confirmation: confirmation.value,
    });
    message.textContent = 'Password reset. You can now log in.';
    form.reset();
  } catch (reason) {
    error.textContent = reason.message;
  }
});
