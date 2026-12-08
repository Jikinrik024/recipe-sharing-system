<?php
$adminSection = 'users';
$accessOptions = ['all' => 'Any access status', 'active' => 'Active', 'suspended' => 'Suspended'];
$verificationOptions = ['all' => 'Any verification status', 'verified' => 'Verified', 'unverified' => 'Awaiting verification', 'missing' => 'No email address'];
$query = [
    'q' => admin_search(),
    'access' => admin_filter('access', array_keys($accessOptions), 'all'),
    'verification' => admin_filter('verification', array_keys($verificationOptions), 'all'),
];
$results = admin_users_page($pdo, $query['q'], $query['access'], $query['verification']);
?>
<main id="adminWorkspace" class="container">
  <section class="hero">
    <div>
      <p class="eyebrow">Admin area</p>
      <h1>User management</h1>
    </div>
  </section>
  <?php require __DIR__ . '/navigation.php'; ?>
  <form class="admin-filters" method="get" action="<?= url('/admin/users') ?>" role="search">
    <label>Search users <input type="search" name="q" value="<?= e($query['q']) ?>" placeholder="Username or email" maxlength="100"></label>
    <label>Access
      <select name="access">
        <?php foreach ($accessOptions as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $value === $query['access'] ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Email verification
      <select name="verification">
        <?php foreach ($verificationOptions as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $value === $query['verification'] ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button>Filter users</button>
  </form>
  <p id="adminNotice" role="status"></p>
  <?php if (!$results['items']): ?><p>No users match these filters.</p><?php endif; ?>
  <div class="admin-list">
    <?php foreach ($results['items'] as $account): ?>
      <?php
      $suspended = $account['suspended_at'] !== null;
      $verified = $account['email_verified_at'] !== null;
      $verification = $verified ? 'Verified' : (empty($account['email']) ? 'No email address' : 'Awaiting verification');
      ?>
      <article class="moderation-card">
        <h2><?= e($account['username']) ?></h2>
        <?php if (!empty($account['email'])): ?><p><?= e($account['email']) ?></p><?php endif; ?>
        <p class="meta"><?= $account['role'] === 'admin' ? 'Administrator' : ($suspended ? 'Suspended' : 'Active') ?> · <?= e($verification) ?></p>
        <?php if ($account['role'] !== 'admin'): ?>
          <form class="recipe-actions" data-admin-path="/admin/users/<?= (int) $account['id'] ?>/manage">
            <?php if ($suspended): ?>
              <button name="action" value="restore">Restore access</button>
            <?php else: ?>
              <button name="action" value="suspend" class="danger" data-confirm="Suspend this account and end its active sessions?">Suspend access</button>
              <?php if ($verified): ?>
                <button name="action" value="reset-verification" data-confirm="Require this user to verify their email again?">Reset verification</button>
              <?php elseif (!empty($account['email'])): ?>
                <button name="action" value="send-verification">Send verification link</button>
              <?php endif; ?>
            <?php endif; ?>
            <button name="action" value="delete" class="danger"
              data-confirm="<?= $verified ? 'Permanently delete this account and its comments? Its recipes will be archived for admins. The reason will be emailed to the user.' : 'Permanently delete this account and its comments? Its recipes will be archived for admins. No verified email is available for notification.' ?>">Delete account</button>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <?php require __DIR__ . '/pagination.php'; ?>
</main>
<script src="<?= url('/assets/js/admin.js') ?>" defer></script>
