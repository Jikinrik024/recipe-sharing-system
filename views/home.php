<main class="container">
  <section class="hero hero-home">
    <div class="intro">
      <h1>Recipes worth sharing</h1>
      <p>Savore brings together recipes shared by home cooks. Explore dishes by cuisine, save a favorite for later, or share a recipe of your own.</p>
    </div>
  </section>
  <nav class="section-links home-links" aria-label="Explore Savore">
    <a href="<?= url('/catalog') ?>">Browse recipes</a>
    <a href="<?= url('/about') ?>">About Us</a>
    <?php if ($user): ?>
      <a href="<?= url('/account') ?>">Your profile</a>
    <?php else: ?>
      <a href="<?= url('/register') ?>">Join Savore</a>
    <?php endif; ?>
  </nav>
</main>
