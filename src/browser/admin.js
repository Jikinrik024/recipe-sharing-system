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
  if (path.endsWith('/clear')) {
    return result.image_cleanup_failed
      ? 'Archived recipes cleared. Some uploaded photos could not be deleted.'
      : 'Archived recipes cleared.';
  }
  if (values.action === 'delete') {
    const messages = {
      sent: 'Account deleted. The notification email was sent.',
      failed: 'Account deleted. The notification email could not be sent.',
      not_available: 'Account deleted. The user had no verified email address.',
    };
    const count = result.archived_count;
    const archive = count ? ' ' + count + (count === 1 ? ' recipe archived.' : ' recipes archived.') : '';
    return messages[result.notification_status] + archive;
  }
  return 'Email verification reset.';
}

adminWorkspace.addEventListener('submit', async event => {
  const form = event.target;
  if (!form.matches('form[data-admin-path]')) return;
  event.preventDefault();
  const button = event.submitter || form.querySelector('button');
  if (button.disabled) return;

  const values = Object.fromEntries(new FormData(form));
  if (button.name) values[button.name] = button.value;
  if (values.action === 'delete') {
    const reason = prompt('Enter the reason for deleting this account (1 to 500 characters).');
    if (reason === null) return;
    values.reason = reason.trim();
    if (!values.reason || [...values.reason].length > 500) {
      adminNotice.textContent = 'Enter a deletion reason of 1 to 500 characters.';
      return;
    }
  }
  if (button.dataset.confirm && !confirm(button.dataset.confirm)) return;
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
    if (path.endsWith('/clear')) location.assign(url('/admin/archived-recipes'));
    else location.reload();
  } catch (error) {
    message.textContent = error.message;
    buttons.forEach(control => { control.disabled = false; });
  }
});
