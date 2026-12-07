<main>
  <div class="page-band"><div class="container">Profile</div></div>
  <div class="container profile-workspace">
    <?php require __DIR__ . '/profile-intro.php'; ?>
  <p id="savedError" class="error" role="alert"></p>
  <p id="savedStatus" role="status"></p>
  <div id="savedGrid" class="recipe-grid"></div>
  </div>
</main>
<script src="<?= url('/assets/js/saved.js') ?>" defer></script>
