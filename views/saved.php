<main class="container">
  <section class="hero">
    <div>
      <p class="eyebrow">Your collection</p>
      <h1>Saved recipes</h1>
    </div>
  </section>
  <p id="error" class="error"></p>
  <div id="grid" class="recipe-grid"></div>
</main>
<script>
(async () => {
  try {
    const recipes = await api('/saved');
    grid.innerHTML = recipes.map(card).join('') || '<p class="empty">No saved recipes yet.</p>';
  } catch (reason) {
    error.textContent = reason.message;
  }
})();
</script>
