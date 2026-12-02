<main class="container">
  <section class="hero">
    <div>
      <p class="eyebrow">Discover something delicious</p>
      <h1>Recipes worth sharing</h1>
    </div>
  </section>
  <div class="filters">
    <input class="search" id="search" placeholder="Search recipes...">
    <select id="category">
      <option value="">All categories</option>
    </select>
    <select id="cuisine">
      <option value="">All cuisines</option>
    </select>
    <select id="minRating">
      <option value="">Any rating</option>
      <option value="4">4★ &amp; up</option>
      <option value="3">3★ &amp; up</option>
      <option value="2">2★ &amp; up</option>
      <option value="1">1★ &amp; up</option>
    </select>
    <select id="sort">
      <option value="recent">Newest</option>
      <option value="rating">Top rated</option>
    </select>
  </div>
  <p id="error" class="error"></p>
  <div id="grid" class="recipe-grid"></div>
</main>
<script>
let timer;

async function options(select, path) {
  const values = await api(path);
  values.forEach(value => {
    const option = document.createElement('option');
    option.value = value.id;
    option.textContent = value.name;
    select.append(option);
  });
}

async function load() {
  try {
    const query = new URLSearchParams({ search: search.value, sort: sort.value });
    if (category.value) query.set('category', category.value);
    if (cuisine.value) query.set('cuisine', cuisine.value);
    if (minRating.value) query.set('min_rating', minRating.value);

    const recipes = await api('/recipes?' + query);
    grid.innerHTML = recipes.map(card).join('') || '<p class="empty">No recipes found.</p>';
    error.textContent = '';
  } catch (reason) {
    error.textContent = reason.message;
  }
}

async function init() {
  await Promise.all([
    options(category, '/meta/categories'),
    options(cuisine, '/meta/cuisines'),
  ]);
  await load();
}

search.addEventListener('input', () => {
  clearTimeout(timer);
  timer = setTimeout(load, 250);
});
[category, cuisine, minRating, sort].forEach(element => {
  element.addEventListener('change', load);
});
init();
</script>
