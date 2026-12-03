<?php

declare(strict_types=1);
/**
 * browse.php — all items with keyword search, category/type filters
 * and pagination (10 per page).
 */
require_once __DIR__ . '/app/helpers.php';

$title = 'Browse';

$q        = trim((string) ($_GET['q'] ?? ''));
$type     = (string) ($_GET['type'] ?? '');
$category = (int) ($_GET['category'] ?? 0);
$page     = max(1, (int) ($_GET['page'] ?? 1));
if (!in_array($type, ['lost', 'found'], true)) {
    $type = '';
}
if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}
const PER_PAGE = 10;

$rows  = [];
$total = 0;
$dbDown = false;

try {
    $categories = Category::all();
    [$rows, $total] = Item::search($q, $category, $type, $page, PER_PAGE);
} catch (Throwable) {
    $categories = [];
    $dbDown = true;
}

$pages    = max(1, (int) ceil($total / PER_PAGE));
$page     = min($page, $pages);

/** Browse URL preserving the current filters. */
function browse_url(string $q, string $type, int $category, int $page): string
{
    $params = array_filter([
        'q'        => $q,
        'type'     => $type,
        'category' => $category > 0 ? $category : '',
        'page'     => $page > 1 ? $page : '',
    ], static fn ($v) => $v !== '');
    return base_url('browse.php' . ($params === [] ? '' : '?' . http_build_query($params)));
}

require __DIR__ . '/partials/nav.php';
?>

<h1 class="h3 mb-3">Browse items</h1>

<!-- Search + filters -->
<form method="get" id="browse-filters" class="card shadow-sm border-0 mb-4">
  <div class="card-body">
    <div class="row g-2 align-items-end">
      <div class="col-12 col-md-5">
        <label class="form-label small" for="q">Search</label>
        <input type="search" id="q" name="q" class="form-control" value="<?= e($q) ?>"
               placeholder="Title or description…">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label small" for="type">Type</label>
        <select id="type" name="type" class="form-select">
          <option value="">Lost &amp; found</option>
          <option value="lost"   <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
          <option value="found"  <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small" for="category">Category</label>
        <select id="category" name="category" class="form-select">
          <option value="">All</option>
          <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $category === (int) $cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-2 d-grid">
        <button type="submit" class="btn btn-fi">Search</button>
      </div>
    </div>
  </div>
</form>

<?php if ($dbDown): ?>
<div class="alert alert-warning">The database isn't reachable right now. Please check the README setup steps.</div>
<?php else: ?>

<p class="text-secondary small">
  <?= $total ?> item<?= $total === 1 ? '' : 's' ?> found<?= $pages > 1 ? ' — page ' . $page . ' of ' . $pages : '' ?>
</p>

<?php if ($rows === []): ?>
<div class="text-center py-5 my-4">
  <div style="font-size:3rem" aria-hidden="true">🔍</div>
  <h2 class="h5 mt-3">No items match your search</h2>
  <p class="text-secondary small mb-3">
    Try a different keyword, or clear the filters to see everything.
  </p>
  <a class="btn btn-outline-fi btn-sm" href="<?= e(base_url('browse.php')) ?>">Clear filters</a>
</div>
<?php else: ?>
<div class="row g-3 mb-4"><?= implode('', array_map('render_item_card', $rows)) ?></div>

<?php if ($pages > 1): ?>
<nav aria-label="Item pages">
  <ul class="pagination justify-content-center">
    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e(browse_url($q, $type, $category, $page - 1)) ?>" aria-label="Previous">‹</a>
    </li>
    <?php
    $start = max(1, $page - 2);
    $end   = min($pages, $page + 2);
    if ($start > 1) {
        echo '<li class="page-item"><a class="page-link" href="' . e(browse_url($q, $type, $category, 1)) . '">1</a></li>';
        if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
    }
    for ($p = $start; $p <= $end; $p++) {
        echo '<li class="page-item' . ($p === $page ? ' active' : '') . '">'
           . '<a class="page-link" href="' . e(browse_url($q, $type, $category, $p)) . '">' . $p . '</a></li>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
        echo '<li class="page-item"><a class="page-link" href="' . e(browse_url($q, $type, $category, $pages)) . '">' . $pages . '</a></li>';
    }
    ?>
    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e(browse_url($q, $type, $category, $page + 1)) ?>" aria-label="Next">›</a>
    </li>
  </ul>
</nav>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
