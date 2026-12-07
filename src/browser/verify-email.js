const verificationToken = location.hash.slice(1);
const verifyButton = document.querySelector('#verify');
const verificationError = document.querySelector('#error');
verifyButton.addEventListener('click', async () => {
  verificationError.textContent = '';
  if (!/^[a-f0-9]{64}$/.test(verificationToken)) {
    verificationError.textContent = 'This verification link is invalid or expired.';
    return;
  }
  verifyButton.disabled = true;
  try {
    await postJSON('/auth/email/verify', { token: verificationToken });
    document.querySelector('#status').textContent = 'Email verified. You can now submit recipes.';
    history.replaceState(null, '', location.pathname);
    verifyButton.hidden = true;
  } catch (reason) {
    verificationError.textContent = reason.message;
    verifyButton.disabled = false;
  }
});
