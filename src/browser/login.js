const form = document.querySelector('#form');
const error = document.querySelector('#error');
const username = document.querySelector('#username');
const password = document.querySelector('#password');
const submit = form.querySelector('button[type="submit"]');

form.addEventListener('submit', async event => {
  event.preventDefault();
  if (submit.disabled) return;
  submit.disabled = true;
  error.textContent = '';
  try {
    const account = await postJSON('/auth/login', {
      username: username.value,
      password: password.value,
    });
    location.replace(url(account.redirectPath));
  } catch (reason) {
    error.textContent = reason.message;
    submit.disabled = false;
  }
});
