<?php
$link = url('/recipe?id=' . (int) $listing['id']);
$cover = $listing['cover'] ?? '';
if ($cover !== '' && !preg_match('~^https?://~i', $cover)) $cover = url('/' . $cover);
$tags = array_filter([$listing['category_name'], $listing['cuisine_name']]);
$rating = (int) $listing['rating_count']
    ? '★ ' . $listing['average_rating'] . ' (' . $listing['rating_count'] . ')'
    : 'No ratings yet';
?>
<article class="card">
  <div class="card-visual">
    <a href="<?= e($link) ?>">
      <?php if ($cover !== ''): ?>
        <img src="<?= e($cover) ?>" alt="" loading="<?= $index < 3 ? 'eager' : 'lazy' ?>" decoding="async">
      <?php else: ?>
        <div class="placeholder"></div>
      <?php endif; ?>
      <span class="card-caption"><strong><?= e($listing['title']) ?></strong><small><?= e($tags ? implode(' · ', $tags) : 'Community recipe') ?></small></span>
    </a>
    <?php if ($user): ?>
      <button class="card-save" type="button" data-save-recipe="<?= (int) $listing['id'] ?>" aria-label="Toggle saved recipe"><span aria-hidden="true">♥</span></button>
    <?php else: ?>
      <a class="card-save" href="<?= url('/login') ?>" aria-label="Sign in to save this recipe"><span aria-hidden="true">♥</span></a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <p class="meta">@<?= e($listing['username']) ?></p>
    <p class="rating"><?= e($rating) ?></p>
  </div>
</article>
