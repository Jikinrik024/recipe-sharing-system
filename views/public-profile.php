<?php
$username = $_GET['username'] ?? '';
$author = is_string($username) && $username !== '' && mb_strlen($username) <= 50
    ? public_recipe_author($pdo, $username)
    : null;
if (!$author):
    http_response_code(404);
    $title = 'Profile not found';
?>
<main class="container profile-workspace">
  <h1>Profile not found</h1>
  <p><a class="author-link" href="<?= url('/catalog') ?>">Browse recipes</a></p>
</main>
<?php
    return;
endif;

$title = '@' . $author['username'];
$catalog = timed('catalog', fn () => catalog_page($pdo, ['page' => $_GET['page'] ?? 1], true, (int) $author['id']));
$page = $catalog['page'];
$pageJumpAction = url('/profile');
$pageJumpParams = ['username' => $author['username']];
$onAuthorProfile = true;
$profileUrl = author_url($author['username']);
?>
<main class="container profile-workspace">
  <header class="profile-intro">
    <div class="profile-avatar" aria-hidden="true"><?= e(mb_substr($author['username'], 0, 1)) ?></div>
    <h1><?= e($title) ?></h1>
    <?php if ($user && $user['id'] !== (int) $author['id']): ?>
      <button type="button" class="report-button" aria-label="Report user" title="Report user" data-report-path="/users/<?= (int) $author['id'] ?>/report"><span aria-hidden="true">&#9872;</span>Report</button>
    <?php endif; ?>
  </header>
  <section aria-labelledby="public-recipes-heading">
    <h2 id="public-recipes-heading">Published recipes</h2>
    <?php if ($catalog['recipes']): ?>
      <div class="recipe-grid">
        <?php foreach ($catalog['recipes'] as $index => $listing) require __DIR__ . '/catalog-card.php'; ?>
      </div>
    <?php else: ?>
      <p><?= $page === 1 ? 'No published recipes yet.' : 'No recipes on this page.' ?></p>
    <?php endif; ?>
    <?php if ($page > 1 || $catalog['has_more']): ?>
      <nav class="catalog-pages profile-recipe-pages" aria-label="Recipe pages">
        <?php if ($page > 1): ?>
          <a class="button page-previous" href="<?= e($profileUrl . '&page=' . ($page - 1)) ?>">Previous</a>
        <?php endif; ?>
        <?php require __DIR__ . '/page-jump.php'; ?>
        <?php if ($catalog['has_more']): ?>
          <a class="button page-next" href="<?= e($profileUrl . '&page=' . ($page + 1)) ?>">Next</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  </section>
</main>
