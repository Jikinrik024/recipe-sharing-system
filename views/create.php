<main>
  <form id="form" class="form" enctype="multipart/form-data">
    <p class="eyebrow">Share with the community</p>
    <h1>Add a recipe</h1>
    <p id="error" class="error"></p>
    <label>Title<input name="title" required></label>
    <label>Description<textarea name="description" rows="3"></textarea></label>
    <div class="form-row">
      <label>
        Category
        <select name="category_id" id="category">
          <option value="">Select category</option>
        </select>
      </label>
      <label>
        Cuisine
        <select name="cuisine_id" id="cuisine">
          <option value="">Select cuisine</option>
        </select>
      </label>
      <label>
        Difficulty
        <select name="difficulty">
          <option value="easy">Easy</option>
          <option value="medium">Medium</option>
          <option value="hard">Hard</option>
        </select>
      </label>
    </div>
    <div class="form-row">
      <label>Prep minutes<input name="prep_time" type="number" min="0" value="0"></label>
      <label>Cook minutes<input name="cook_time" type="number" min="0" value="0"></label>
      <label>Servings<input name="servings" type="number" min="1" value="1"></label>
    </div>
    <label>
      Images
      <input name="images" type="file" accept="image/jpeg,image/png,image/webp" multiple>
    </label>
    <h2>Ingredients</h2>
    <div id="ingredients"></div>
    <button type="button" id="addIngredient">Add ingredient</button>
    <h2>Steps</h2>
    <div id="steps"></div>
    <button type="button" id="addStep">Add step</button>
    <p><button>Submit for approval</button></p>
  </form>
</main>
<script>
function addOptions(select, values) {
  values.forEach(value => {
    const option = document.createElement('option');
    option.value = value.id;
    option.textContent = value.name;
    select.append(option);
  });
}

async function init() {
  const [categories, cuisines] = await Promise.all([
    api('/meta/categories'),
    api('/meta/cuisines'),
  ]);
  addOptions(category, categories);
  addOptions(cuisine, cuisines);
}

function row(host, fields) {
  const container = document.createElement('div');
  container.className = 'field-row';
  container.innerHTML = fields
    .map(field => `<input placeholder="${field}" data-field="${field}">`)
    .join('') + '<button type="button">×</button>';
  container.querySelector('button').onclick = () => container.remove();
  host.append(container);
}

addIngredient.onclick = () => row(ingredients, ['name', 'quantity', 'unit']);
addStep.onclick = () => row(steps, ['instruction']);
addIngredient.click();
addStep.click();

function rows(host) {
  return [...host.children].map(container => Object.fromEntries(
    [...container.querySelectorAll('[data-field]')]
      .map(input => [input.dataset.field, input.value]),
  ));
}

form.addEventListener('submit', async event => {
  event.preventDefault();
  try {
    const formData = new FormData(form);
    formData.delete('images');
    for (const file of form.elements.images.files) {
      formData.append('images[]', file);
    }
    formData.append('ingredients', JSON.stringify(rows(ingredients)));
    formData.append('steps', JSON.stringify(rows(steps)));

    const result = await api('/recipes', { method: 'POST', body: formData });
    location.href = url('/recipe?id=' + result.id);
  } catch (reason) {
    error.textContent = reason.message;
  }
});

init();
</script>
