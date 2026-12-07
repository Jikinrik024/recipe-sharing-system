<form class="page-jump" action="<?= e($pageJumpAction) ?>" method="get">
  <?php foreach ($pageJumpParams as $name => $value): ?>
    <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
  <?php endforeach; ?>
  <label>Page <input name="page" inputmode="numeric" enterkeyhint="go" value="<?= $page ?>"></label>
  <button type="submit" aria-label="Go to page">Go</button>
</form>
