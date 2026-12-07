<nav class="profile-tabs" aria-label="Profile recipes">
  <a href="<?= url('/my-recipes') ?>" <?= $view === 'my-recipes' ? 'aria-current="page"' : '' ?>>Posts</a>
  <a href="<?= url('/saved') ?>" <?= $view === 'saved' ? 'aria-current="page"' : '' ?>>Saved</a>
</nav>
