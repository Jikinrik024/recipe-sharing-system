<main class="container">
  <section class="hero">
    <div>
      <p class="eyebrow">Your collection</p>
      <h1>Saved recipes</h1>
    </div>
  </section>
  <p id="savedError" class="error" role="alert"></p>
  <p id="savedStatus" role="status"></p>
  <div id="savedGrid" class="recipe-grid"></div>
</main>
<script>
(async () => {
  const grid = document.querySelector('#savedGrid');
  const error = document.querySelector('#savedError');
  const status = document.querySelector('#savedStatus');
  const updateEmpty = () => {
    if (!grid.children.length) status.textContent = 'No saved recipes yet.';
  };
  try {
    const recipes = await api('/saved');
    grid.innerHTML = recipes.map(card).join('');
    recipes.forEach((recipe, index) => {
      const item = grid.children[index];
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.textContent = 'Remove from Saved';
      remove.addEventListener('click', async () => {
        remove.disabled = true;
        error.textContent = '';
        try {
          await api('/recipes/' + recipe.id + '/save', { method: 'DELETE' });
          const next = item.nextElementSibling ?? item.previousElementSibling;
          item.remove();
          next?.querySelector('button')?.focus();
          updateEmpty();
        } catch (reason) {
          error.textContent = reason.message;
          remove.disabled = false;
        }
      });
      item.querySelector('.card-body').append(remove);
    });
    updateEmpty();
  } catch (reason) {
    error.textContent = reason.message;
  }
})();
</script>
