const adminWorkspace = document.querySelector('#adminWorkspace');
const adminNotice = document.querySelector('#adminNotice');
const adminFeedbackKey = 'savore-admin-feedback:' + location.pathname;
const adminFeedback = sessionStorage.getItem(adminFeedbackKey);
if (adminFeedback) {
  sessionStorage.removeItem(adminFeedbackKey);
  adminNotice.textContent = adminFeedback;
}

function adminSuccessMessage(path, values, result) {
  if (path.endsWith('/review')) return values.decision === 'delete-comment' ? 'Comment removed and report reviewed.' : 'Report marked reviewed.';
  if (path.endsWith('/approve')) {
    return result.notification_status === 'failed'
      ? 'Recipe published. The notification email could not be sent.'
      : 'Recipe approved and published.';
  }
  if (path.endsWith('/reject')) return 'Recipe rejected. The author can revise and resubmit it.';
  if (path.endsWith('/request-removal')) return 'Removal requested.';
  if (path.endsWith('/resolve')) return values.decision === 'remove' ? 'Removal upheld.' : 'Removal dismissed.';
  if (values.action === 'suspend') return 'Account suspended.';
  if (values.action === 'restore') return 'Account access restored.';
  return 'Email verification reset.';
}

adminWorkspace.addEventListener('submit', async event => {
  const form = event.target;
  if (!form.matches('form[data-admin-path]')) return;
  event.preventDefault();
  const button = event.submitter || form.querySelector('button');
  if (button.disabled || (button.dataset.confirm && !confirm(button.dataset.confirm))) return;

  const values = Object.fromEntries(new FormData(form));
  if (button.name) values[button.name] = button.value;
  let message = form.querySelector('[data-admin-error]');
  if (!message) {
    message = document.createElement('p');
    message.dataset.adminError = '';
    message.className = 'error';
    message.setAttribute('role', 'alert');
    form.append(message);
  }
  message.textContent = '';
  adminNotice.textContent = '';
  const buttons = [...form.querySelectorAll('button')];
  buttons.forEach(control => { control.disabled = true; });
  try {
    const path = form.dataset.adminPath;
    const result = await postJSON(path, values);
    if (values.action === 'send-verification') {
      if (result.email_verified) adminNotice.textContent = 'The account is already verified.';
      else if (result.email_sent) adminNotice.textContent = 'Verification link sent.';
      else message.textContent = 'The verification email could not be sent. Try again later.';
      buttons.forEach(control => { control.disabled = false; });
      return;
    }
    sessionStorage.setItem(adminFeedbackKey, adminSuccessMessage(path, values, result));
    location.reload();
  } catch (error) {
    message.textContent = error.message;
    buttons.forEach(control => { control.disabled = false; });
  }
});
