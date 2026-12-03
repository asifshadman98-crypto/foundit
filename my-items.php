<?php

declare(strict_types=1);
/**
 * my-items.php — the signed-in user's posts with status, claim counts,
 * quick delete (Ajax) and links to the claims panels.
 */
require_once __DIR__ . '/app/helpers.php';
require_login();

$title = 'My Items';
$items = [];
try {
    $items = Item::mine((int) $_SESSION['user_id']);
} catch (Throwable) {
    flash('error', 'Something went wrong, please try again.');
}

require __DIR__ . '/partials/nav.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h1 class="h3 mb-0">My items</h1>
  <a class="btn btn-fi" href="<?= e(base_url('post-item.php')) ?>">+ Post an item</a>
</div>

<?php if ($items === []): ?>
<div class="text-center py-5 my-4">
  <div style="font-size:3rem" aria-hidden="true">📭</div>
  <h2 class="h5 mt-3">You haven't posted anything yet</h2>
  <p class="text-secondary small">Lost something, or found something on campus? Post it below.</p>
  <a class="btn btn-fi" href="<?= e(base_url('post-item.php')) ?>">Post your first item</a>
</div>
<?php else: ?>

<div class="table-responsive">
  <table class="table align-middle bg-body">
    <thead>
      <tr>
        <th scope="col">Item</th>
        <th scope="col" class="d-none d-md-table-cell">Category</th>
        <th scope="col">Type</th>
        <th scope="col">Status</th>
        <th scope="col" class="text-center">Claims</th>
        <th scope="col" class="d-none d-lg-table-cell">Posted</th>
        <th scope="col" class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
      <tr data-item-wrapper="1">
        <td>
          <a class="fw-semibold text-decoration-none" href="<?= e(base_url('item.php?id=' . (int) $it['id'])) ?>">
            <?= e($it['title']) ?>
          </a>
          <div class="small text-secondary d-md-none"><?= e($it['category_name']) ?></div>
        </td>
        <td class="d-none d-md-table-cell text-secondary"><?= e($it['category_name']) ?></td>
        <td><?= type_badge($it['type']) ?></td>
        <td><?= status_badge($it['status']) ?></td>
        <td class="text-center">
          <?php $n = (int) $it['claim_count']; ?>
          <?php if ($n > 0): ?>
          <a class="badge text-bg-primary text-decoration-none"
             href="<?= e(base_url('item.php?id=' . (int) $it['id'])) ?>#claims" title="Review claims">
            <?= $n ?> claim<?= $n === 1 ? '' : 's' ?>
          </a>
          <?php else: ?>
          <span class="text-secondary small">—</span>
          <?php endif; ?>
        </td>
        <td class="d-none d-lg-table-cell text-secondary small"><?= e(format_date(substr((string) $it['created_at'], 0, 10))) ?></td>
        <td class="text-end">
          <div class="d-inline-flex gap-1">
            <a class="btn btn-sm btn-outline-secondary" title="View / claims panel"
               href="<?= e(base_url('item.php?id=' . (int) $it['id'])) ?>">View</a>
            <a class="btn btn-sm btn-outline-secondary" title="Edit"
               href="<?= e(base_url('edit-item.php?id=' . (int) $it['id'])) ?>">✏️</a>
            <button type="button" class="btn btn-sm btn-outline-danger" title="Delete"
                    data-delete-item="<?= (int) $it['id'] ?>">🗑</button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<p class="small text-secondary">
  Tip: open an item and scroll to <strong>Claims</strong> to approve or reject people who want it back.
</p>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
