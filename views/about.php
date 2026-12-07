<main data-section-slider aria-label="About Savore">
  <nav class="container section-slider-nav" aria-label="About Savore sections">
    <button type="button" class="carousel-button section-slider-prev" aria-label="Previous About Us section" hidden>‹</button>
    <div class="section-slider-links">
      <a href="#intro" data-section-target>Introduction</a>
      <a href="#our-story" data-section-target>Our Story</a>
      <a href="#what-you-can-do" data-section-target>What You Can Do</a>
    </div>
    <button type="button" class="carousel-button section-slider-next" aria-label="Next About Us section" hidden>›</button>
  </nav>
  <div class="section-slider-viewport">
    <div class="section-slider-track">
      <section class="section-slider-panel about-banner" id="intro" aria-labelledby="about-intro-title">
        <div class="container">
          <h1 id="about-intro-title" tabindex="-1">Cooking made simple, one craving at a time.</h1>
          <p>Savoré is your everyday digital kusina. Discover easy, delicious recipes for whatever you feel like cooking next.</p>
          <a href="#our-story" data-section-target aria-label="Read our story">→</a>
        </div>
      </section>
      <section class="section-slider-panel" id="our-story" aria-labelledby="about-story-title">
        <div class="container about-story">
          <div>
            <h2 id="about-story-title" tabindex="-1">Our Story</h2>
            <p>Savoré started with a simple goal: to bring everyday Filipino favorites, comforting bowls, quick snacks, and sweet treats together in one easy-to-browse place. Whether you’re cooking your first dish or looking for mealtime inspiration, there’s a recipe for your next craving.</p>
          </div>
          <img src="<?= url('/assets/images/dish-appetizer.webp') ?>" width="274" height="369" alt="Golden dumplings on a plate" loading="lazy">
        </div>
      </section>
      <section class="section-slider-panel about-features" id="what-you-can-do" aria-labelledby="about-features-title">
        <div class="container">
          <h2 id="about-features-title" tabindex="-1">What You Can Do Here</h2>
          <div class="about-feature-grid">
            <div><h3>Discover by Craving</h3><p>Browse recipes by dish type, cuisine, or taste.</p></div>
            <div><h3>Search in Seconds</h3><p>Find recipes by name or an ingredient mentioned in the description.</p></div>
            <div><h3>Save Your Favorites</h3><p>Keep the dishes you want to cook again in your Saved recipes.</p></div>
          </div>
          <a class="button" href="<?= url('/catalog?directory=1') ?>">Explore Recipes</a>
        </div>
      </section>
    </div>
  </div>
  <span class="carousel-announcement" role="status"></span>
</main>
<script src="<?= url('/assets/js/section-slider.js') ?>" defer></script>
