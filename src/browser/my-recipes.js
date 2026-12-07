const managedRecipes = document.querySelector('#managedRecipes');
const manageRecipeError = document.querySelector('#manageRecipeError');

async function manageRecipe(button, action) {
  button.disabled = true;
  manageRecipeError.textContent = '';
  try {
    await action();
    location.reload();
  } catch (error) {
    manageRecipeError.textContent = error.message;
    button.disabled = false;
  }
}

managedRecipes.addEventListener('click', async event => {
  const button = event.target.closest('button[data-recipe-action]');
  if (!button || button.disabled) return;
  const card = button.closest('[data-recipe-id]');
  const path = '/recipes/' + card.dataset.recipeId;
  const action = button.dataset.recipeAction;
  if (action === 'delete') {
    if (await confirmAction('Are you sure you want to permanently delete this recipe?')) {
      manageRecipe(button, () => api(path, { method: 'DELETE' }));
    }
    return;
  }
  manageRecipe(button, () => postJSON(path + '/visibility', { visible: action === 'show' }));
});

managedRecipes.addEventListener('submit', async event => {
  const form = event.target;
  if (!form.matches('.removal-form')) return;
  event.preventDefault();
  const button = event.submitter || form.querySelector('button');
  if (button.disabled) return;
  const choice = button.value;
  const message = form.elements.namedItem('message');
  message.setCustomValidity('');
  if (choice === 'appeal' && !message.value.trim()) {
    message.setCustomValidity('Enter a reason for your appeal.');
    message.reportValidity();
    message.setCustomValidity('');
    return;
  }
  const question = choice === 'accept' ? 'Are you sure you want to accept removal of this recipe?' : 'Are you sure you want to submit this appeal?';
  if (!(await confirmAction(question))) return;
  manageRecipe(button, () => postJSON('/deletions/' + form.dataset.requestId + '/respond', {
    choice,
    message: message.value,
  }));
});
