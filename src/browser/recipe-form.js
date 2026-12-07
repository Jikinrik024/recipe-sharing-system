const recipeForm = document.querySelector('#recipeForm');
const recipeId = recipeForm.dataset.recipeId;
const recipeSubmit = document.querySelector('#submitRecipe');
const recipeFormError = document.querySelector('#recipeFormError');
const ingredientRows = document.querySelector('#ingredients');
const stepRows = document.querySelector('#steps');
const ingredientFields = { name: 'Ingredient', quantity: 'Quantity', unit: 'Unit' };
const stepFields = { instruction: 'Instruction' };

function appendRecipeRow(container, fields, values = {}) {
  const row = document.createElement('div');
  row.className = 'field-row';
  if (values.id) row.dataset.id = values.id;
  for (const [key, label] of Object.entries(fields)) {
    const field = document.createElement('input');
    field.dataset.field = key;
    field.placeholder = label;
    field.setAttribute('aria-label', label);
    field.value = values[key] ?? '';
    row.append(field);
  }
  const remove = document.createElement('button');
  remove.type = 'button';
  remove.textContent = 'Remove';
  remove.addEventListener('click', () => row.remove());
  row.append(remove);
  container.append(row);
}

function recipeRows(container) {
  return [...container.children].map(row => {
    const values = Object.fromEntries(
      [...row.querySelectorAll('[data-field]')].map(input => [input.dataset.field, input.value]),
    );
    if (row.dataset.id) values.id = row.dataset.id;
    return values;
  });
}

function addRecipeOptions(select, options) {
  for (const item of options) {
    select.append(new Option(item.name, item.id));
  }
}

function showRecipeImages(images) {
  const existingImages = document.querySelector('#existingRecipeImages');
  for (const image of images) {
    const label = document.createElement('label');
    const preview = document.createElement('img');
    preview.src = imageUrl(image.image_path);
    preview.alt = 'Recipe image';
    const remove = document.createElement('input');
    remove.name = 'remove_images[]';
    remove.type = 'checkbox';
    remove.value = image.id;
    const caption = document.createElement('span');
    caption.append(remove, ' Remove image');
    label.append(preview, caption);
    existingImages.append(label);
  }
}

async function initRecipeForm() {
  try {
    const [categories, cuisines, recipe] = await Promise.all([
      api('/meta/categories'),
      api('/meta/cuisines'),
      recipeId ? api('/recipes/' + encodeURIComponent(recipeId)) : null,
    ]);
    addRecipeOptions(recipeForm.elements.namedItem('category_id'), categories);
    addRecipeOptions(recipeForm.elements.namedItem('cuisine_id'), cuisines);
    if (recipe) {
      const keys = ['title', 'description', 'category_id', 'cuisine_id', 'difficulty', 'prep_time', 'cook_time', 'servings', 'taste'];
      for (const key of keys) {
        recipeForm.elements.namedItem(key).value = recipe[key] ?? '';
      }
      showRecipeImages(recipe.images);
    }
    for (const ingredient of recipe?.ingredients.length ? recipe.ingredients : [{}]) {
      appendRecipeRow(ingredientRows, ingredientFields, ingredient);
    }
    for (const step of recipe?.steps.length ? recipe.steps : [{}]) {
      appendRecipeRow(stepRows, stepFields, step);
    }
    recipeSubmit.disabled = false;
  } catch (error) {
    recipeFormError.textContent = error.message;
  }
}

document.querySelector('#addIngredient').addEventListener('click', () => appendRecipeRow(ingredientRows, ingredientFields));
document.querySelector('#addStep').addEventListener('click', () => appendRecipeRow(stepRows, stepFields));
recipeForm.addEventListener('submit', async event => {
  event.preventDefault();
  if (recipeSubmit.disabled) return;
  const formData = new FormData(recipeForm);
  const images = recipeForm.elements.namedItem('images').files;
  const actions = [recipeId ? 'save these recipe changes' : 'submit this recipe for approval'];
  if (images.length) actions.push('upload the selected photos');
  if (formData.has('remove_images[]')) actions.push('remove the marked photos');
  if (!(await confirmAction('Are you sure you want to ' + actions.join(' and ') + '?'))) return;

  recipeSubmit.disabled = true;
  recipeFormError.textContent = '';
  try {
    formData.delete('images');
    for (const file of images) {
      formData.append('images[]', file);
    }
    formData.set('ingredients', JSON.stringify(recipeRows(ingredientRows)));
    formData.set('steps', JSON.stringify(recipeRows(stepRows)));
    const path = recipeId ? '/recipes/' + encodeURIComponent(recipeId) + '/edit' : '/recipes';
    const result = await api(path, { method: 'POST', body: formData });
    location.href = url('/recipe?id=' + result.id);
  } catch (error) {
    recipeFormError.textContent = error.message;
    recipeSubmit.disabled = false;
  }
});
initRecipeForm();
