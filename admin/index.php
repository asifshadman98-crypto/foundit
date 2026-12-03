<?php

declare(strict_types=1);
/**
 * admin/index.php — dashboard: stat cards, two Chart.js charts and the
 * pending hand-over queue. Admins only.
 */
require_once __DIR__ . '/../app/helpers.php';
require_admin();

$title = 'Admin';

$stats = ['users' => 0, 'open' => 0, 'claims' => 0, 'handovers' => 0];
$queue = [];
$perCategory = ['labels' => [], 'totals' => []];
$last14 = ['labels' => [], 'totals' => []];
$dbDown = false;

try {
    $stats['users']     = User::count_all();
    $stats['open']      = Item::count_by_status('open');
    $stats['claims']    = Claim::count_awaiting();
    $stats['handovers'] = Item::handovers_this_month();
    $queue              = Item::handover_queue();

    foreach (Item::items_per_category() as $row) {
        $perCategory['labels'][] = $row['name'];
        $perCategory['totals'][] = (int) $row['total'];
    }
    $last14 = Item::posts_last_days(14);
} catch (Throwable) {
    $dbDown = true;
}

require __DIR__ . '/../partials/nav.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h1 class="h3 mb-0">Admin dashboard</h1>
  <a class="btn btn-outline-fi" href="<?= e(base_url('admin/categories.php')) ?>">🗂 Manage categories</a>
</div>

<?php if ($dbDown): ?>
<div class="alert alert-warning">The database isn't reachable right now. Please check the README setup steps.</div>
<?php else: ?>

<!-- Stat cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card stat-card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="stat-value text-primary" id="stat-users"><?= $stats['users'] ?></div>
        <div class="text-secondary small">Total users</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="stat-value text-success" id="stat-open"><?= $stats['open'] ?></div>
        <div class="text-secondary small">Open items</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="stat-value text-warning" id="stat-claims"><?= $stats['claims'] ?></div>
        <div class="text-secondary small">Claims awaiting decision</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="stat-value text-secondary" id="stat-handovers"><?= $stats['handovers'] ?></div>
        <div class="text-secondary small">Hand-overs this month</div>
      </div>
    </div>
  </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <h2 class="h6 text-secondary mb-3">Items per category</h2>
        <div class="chart-box">
          <canvas id="chart-categories" aria-label="Bar chart of items per category" role="img"></canvas>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <h2 class="h6 text-secondary mb-3">Posts in the last 14 days</h2>
        <div class="chart-box">
          <canvas id="chart-posts" aria-label="Line chart of posts in the last 14 days" role="img"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Hand-over queue -->
<section>
  <h2 class="h5 mb-3">Pending hand-overs <span class="badge text-bg-light border"><?= count($queue) ?></span></h2>
  <p class="small text-secondary">
    Items whose claim was approved. Confirm once the item has physically been returned.
  </p>

  <?php if ($queue === []): ?>
  <div class="alert alert-light border">Nothing to hand over right now — the queue is empty. 🎉</div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($queue as $q): ?>
    <div class="col-md-6" data-item-wrapper="1">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-body d-flex gap-3">
          <?php $img = photo_url($q['photo']); ?>
          <?php if ($img !== null): ?>
          <img src="<?= e($img) ?>" alt="" style="width:86px;height:86px;object-fit:cover;border-radius:.5rem" class="flex-shrink-0">
          <?php endif; ?>
          <div class="flex-grow-1">
            <div class="d-flex gap-1 mb-1"><?= type_badge($q['type']) ?><span class="badge badge-status-claimed">CLAIMED</span></div>
            <h3 class="h6 mb-1">
              <a class="text-decoration-none" href="<?= e(base_url('item.php?id=' . (int) $q['id'])) ?>"><?= e($q['title']) ?></a>
            </h3>
            <p class="small text-secondary mb-2">
              Owner: <strong><?= e($q['owner_name']) ?></strong>
              → Claimant: <strong><?= e($q['claimant_name'] ?? '—') ?></strong><br>
              📍 <?= e($q['location']) ?> · <?= e($q['category_name']) ?>
            </p>
            <button type="button" class="btn btn-sm btn-fi" data-handover="<?= (int) $q['id'] ?>">
              ✅ Confirm hand-over
            </button>
            <span class="badge text-bg-secondary d-none" data-handover-done="1">HANDED OVER</span>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<!-- Charts data + init -->
<script>
  window.FOUNDIT_CHARTS = {
    categories: <?= json_encode($perCategory, JSON_UNESCAPED_UNICODE) ?>,
    posts: <?= json_encode($last14, JSON_UNESCAPED_UNICODE) ?>
  };
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(base_url('assets/js/admin-charts.js')) ?>"></script>

<?php endif; ?>

<?php require __DIR__ . '/../partials/footer.php'; ?>
