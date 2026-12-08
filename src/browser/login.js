const form = document.querySelector('#form');
const error = document.querySelector('#error');
const identifier = document.querySelector('#identifier');
const password = document.querySelector('#password');
const submit = form.querySelector('button[type="submit"]');

form.addEventListener('submit', async event => {
  event.preventDefault();
  if (submit.disabled) return;
  submit.disabled = true;
  error.textContent = '';
  try {
    const account = await postJSON('/auth/login', {
      identifier: identifier.value,
      password: password.value,
    });
    if (account.username_filtered) alert('Your username was changed to ' + account.username + '. Use it next time you sign in.');
    location.replace(url(account.redirectPath));
  } catch (reason) {
    error.textContent = reason.message;
    submit.disabled = false;
  }
});
