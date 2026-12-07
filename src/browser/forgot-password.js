const form = document.querySelector('#form');
const error = document.querySelector('#error');
const email = document.querySelector('#email');
const message = document.querySelector('#status');

form.addEventListener('submit', async event => {
  event.preventDefault();
  error.textContent = '';
  try {
    await postJSON('/auth/password-reset/request', { email: email.value });
    message.textContent = 'If an account exists for that email, a password reset link will be sent.';
  } catch (reason) {
    error.textContent = reason.message;
  }
});
