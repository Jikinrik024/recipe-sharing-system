const reportDialog = document.querySelector('#reportDialog');
let reportPath;
if (reportDialog) {
  const form = reportDialog.querySelector('form');
  const error = form.querySelector('.error');
  const submit = form.querySelector('[type="submit"]');
  const cancel = form.querySelector('[data-report-cancel]');
  const feedback = document.querySelector('#reportFeedback');

  cancel.addEventListener('click', () => reportDialog.close());
  reportDialog.addEventListener('cancel', event => {
    if (submit.disabled) event.preventDefault();
  });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    submit.disabled = cancel.disabled = true;
    error.textContent = feedback.textContent = '';
    try {
      await postJSON(reportPath, { reason: form.elements.reason.value });
      reportDialog.close();
      feedback.textContent = 'Report sent to the admins.';
    } catch (failure) {
      error.textContent = failure.message;
    } finally {
      submit.disabled = cancel.disabled = false;
    }
  });
}

document.addEventListener('click', event => {
  const trigger = event.target.closest('button[data-report-path]');
  if (!trigger) return;
  reportPath = trigger.dataset.reportPath;
  reportDialog.querySelector('form').reset();
  reportDialog.querySelector('.error').textContent = '';
  reportDialog.querySelector('h2').textContent = trigger.getAttribute('aria-label') || trigger.textContent;
  const menu = trigger.closest('.comment-menu');
  if (menu) {
    menu.open = false;
    menu.querySelector('summary').focus();
  }
  reportDialog.showModal();
});
