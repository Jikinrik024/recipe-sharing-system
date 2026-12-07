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

managedRecipes.addEventListener('click', event => {
  const button = event.target.closest('button[data-recipe-action]');
  if (!button) return;
  const card = button.closest('[data-recipe-id]');
  const path = '/recipes/' + card.dataset.recipeId;
  const action = button.dataset.recipeAction;
  if (action === 'delete') {
    if (confirm('Permanently delete this recipe?')) {
      manageRecipe(button, () => api(path, { method: 'DELETE' }));
    }
    return;
  }
  manageRecipe(button, () => postJSON(path + '/visibility', { visible: action === 'show' }));
});

managedRecipes.addEventListener('submit', event => {
  const form = event.target;
  if (!form.matches('.removal-form')) return;
  event.preventDefault();
  const button = event.submitter;
  const choice = button ? button.value : 'appeal';
  const message = form.elements.namedItem('message');
  message.setCustomValidity('');
  if (choice === 'appeal' && !message.value.trim()) {
    message.setCustomValidity('Enter a reason for your appeal.');
    message.reportValidity();
    message.setCustomValidity('');
    return;
  }
  if (choice === 'accept' && !confirm('Accept removal of this recipe?')) return;
  manageRecipe(button || form.querySelector('button'), () => postJSON('/deletions/' + form.dataset.requestId + '/respond', {
    choice,
    message: message.value,
  }));
});
