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
  <a href="<?= e($link) ?>" aria-label="<?= e($listing['title']) ?>">
    <?php if ($cover !== ''): ?>
      <img src="<?= e($cover) ?>" alt="" loading="<?= $index < 3 ? 'eager' : 'lazy' ?>" decoding="async">
    <?php else: ?>
      <div class="placeholder"></div>
    <?php endif; ?>
  </a>
  <div class="card-body">
    <p class="meta">by <?= e($listing['username']) ?></p>
    <h2><a href="<?= e($link) ?>"><?= e($listing['title']) ?></a></h2>
    <p class="tags"><?= e($tags ? implode(' · ', $tags) : 'Community recipe') ?></p>
    <p class="rating"><?= e($rating) ?></p>
    <p><?= e($listing['description'] ?: 'A delicious recipe from the Savore community.') ?></p>
  </div>
</article>
