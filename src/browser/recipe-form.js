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

const photoInput = recipeForm.elements.namedItem('images');
const photoPreviews = document.querySelector('#selectedRecipeImages');

const selectedPhotos = new Map();
const removedImageIds = new Set();

function addPhotoCard(container, file, savedImage) {
  const card = document.createElement('div');
  const preview = document.createElement('img');
  const replace = document.createElement('button');
  const remove = document.createElement('button');
  const picker = document.createElement('input');
  replace.type = remove.type = 'button';
  replace.textContent = 'Replace';
  remove.textContent = 'Remove';
  picker.type = 'file';
  picker.accept = photoInput.accept;
  picker.hidden = true;

  function updatePhoto(nextFile) {
    if (selectedPhotos.has(card)) URL.revokeObjectURL(preview.src);
    selectedPhotos.set(card, nextFile);
    preview.src = URL.createObjectURL(nextFile);
    preview.alt = nextFile.name;
  }

  if (savedImage) {
    preview.src = imageUrl(savedImage.image_path);
    preview.alt = 'Saved recipe photo';
  } else {
    updatePhoto(file);
  }
  replace.addEventListener('click', () => picker.click());
  picker.addEventListener('change', () => {
    if (!picker.files.length) return;
    updatePhoto(picker.files[0]);
    if (savedImage) removedImageIds.add(savedImage.id);
    picker.value = '';
  });
  remove.addEventListener('click', () => {
    if (selectedPhotos.delete(card)) URL.revokeObjectURL(preview.src);
    if (savedImage) removedImageIds.add(savedImage.id);
    const nextButton = (card.nextElementSibling || card.previousElementSibling)?.querySelector('button');
    card.remove();
    (nextButton || photoInput).focus();
  });
  card.append(preview, replace, remove, picker);
  container.append(card);
}

photoInput.addEventListener('change', () => {
  for (const file of photoInput.files) addPhotoCard(photoPreviews, file);
  photoInput.value = '';
});

function showRecipeImages(images) {
  const existingImages = document.querySelector('#existingRecipeImages');
  for (const image of images) addPhotoCard(existingImages, null, image);
}

async function optimizeRecipeImage(file) {
  if (file.type !== 'image/png' && !(file.type === '' && /\.png$/i.test(file.name))) return file;
  if (file.size < 24 || file.size > 2 * 1024 * 1024) return file;

  try {
    const png = new DataView(await file.arrayBuffer());
    if (png.getUint32(0) !== 0x89504e47 || png.getUint32(12) !== 0x49484452) return file;
    if (png.getUint32(16) * png.getUint32(20) > 16_000_000) return file;

    for (let offset = 8; offset + 12 <= png.byteLength;) {
      const type = png.getUint32(offset + 4);
      if (type === 0x6163544c) return file; // acTL appears before IDAT in animated PNGs.
      if (type === 0x49444154) break;
      offset += png.getUint32(offset) + 12;
    }

    const image = await createImageBitmap(file);
    const canvas = document.createElement('canvas');
    try {
      canvas.width = image.width;
      canvas.height = image.height;
      canvas.getContext('2d').drawImage(image, 0, 0);
      const webp = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', 0.82));
      if (webp?.type === 'image/webp' && webp.size < file.size) {
        return new File([webp], file.name.replace(/\.png$/i, '') + '.webp', { type: webp.type });
      }
    } finally {
      image.close();
      canvas.width = canvas.height = 0;
    }
  } catch {
    // The original PNG can still be uploaded when the browser cannot encode it.
  }
  return file;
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
      const keys = ['title', 'description', 'category_id', 'cuisine_id', 'difficulty', 'prep_time', 'cook_time', 'servings', 'taste', 'materials'];
      for (const key of keys) {
        const field = recipeForm.elements.namedItem(key);
        if (field) field.value = recipe[key] ?? '';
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
  recipeSubmit.disabled = true;
  recipeFormError.textContent = '';
  try {
    const formData = new FormData(recipeForm);
    formData.delete('images');
    formData.set('ingredients', JSON.stringify(recipeRows(ingredientRows)));
    formData.set('steps', JSON.stringify(recipeRows(stepRows)));
    for (const id of removedImageIds) formData.append('remove_images[]', id);
    for (const file of [...selectedPhotos.values()]) {
      formData.append('images[]', await optimizeRecipeImage(file));
    }
    const path = recipeId ? '/recipes/' + encodeURIComponent(recipeId) + '/edit' : '/recipes';
    const result = await api(path, { method: 'POST', body: formData });
    location.href = url('/recipe?id=' + result.id);
  } catch (error) {
    recipeFormError.textContent = error.message;
    recipeSubmit.disabled = false;
  }
});
initRecipeForm();
