<?php

declare(strict_types=1);
/**
 * admin/categories.php — category manager: create, rename, delete.
 * Deletion is blocked while items still use the category.
 */
require_once __DIR__ . '/../app/helpers.php';
require_admin();

$title = 'Manage Categories';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 50) {
                flash('error', 'Category name must be between 1 and 50 characters.');
            } else {
                Category::create($name);
                flash('success', 'Category "' . $name . '" created.');
            }
        } elseif ($action === 'rename') {
            $id   = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($id <= 0 || $name === '' || mb_strlen($name) > 50) {
                flash('error', 'Category name must be between 1 and 50 characters.');
            } else {
                Category::rename($id, $name);
                flash('success', 'Category renamed to "' . $name . '".');
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                flash('error', 'Invalid category.');
            } else {
                [$ok, $message] = Category::delete($id);
                flash($ok ? 'success' : 'error', $message);
            }
        }
    } catch (Throwable) {
        flash('error', 'Something went wrong, please try again.');
    }
    redirect(base_url('admin/categories.php'));
}

$categories = [];
try {
    $categories = Category::all();
} catch (Throwable) {
    flash('error', 'Something went wrong, please try again.');
}

require __DIR__ . '/../partials/nav.php';
?>

<h1 class="h3 mb-1">Manage categories</h1>
<p class="text-secondary small">Categories group items on the browse page. A category with items in it cannot be deleted.</p>

<div class="row g-4">
  <!-- Create -->
  <div class="col-lg-4">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h2 class="h6 mb-3">Add a category</h2>
        <form method="post" action="<?= e(base_url('admin/categories.php')) ?>" novalidate data-validate="1">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <label class="form-label" for="new-name">Name</label>
          <input type="text" id="new-name" name="name" class="form-control" maxlength="50"
                 placeholder="e.g. Sports Equipment" required data-required="1" data-msg="Name can't be empty.">
          <button type="submit" class="btn btn-fi mt-3 w-100">Create category</button>
        </form>
      </div>
    </div>
  </div>

  <!-- List -->
  <div class="col-lg-8">
    <div class="card shadow-sm border-0">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th scope="col">Name</th>
              <th scope="col" class="text-center">Items</th>
              <th scope="col">Rename</th>
              <th scope="col"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
            <tr>
              <td class="fw-semibold"><?= e($cat['name']) ?></td>
              <td class="text-center">
                <?php $n = (int) $cat['item_count']; ?>
                <span class="badge <?= $n > 0 ? 'text-bg-light border' : 'text-bg-secondary' ?>"><?= $n ?></span>
              </td>
              <td style="max-width:240px">
                <form method="post" action="<?= e(base_url('admin/categories.php')) ?>" class="d-flex gap-1">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="rename">
                  <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                  <input type="text" name="name" class="form-control form-control-sm" maxlength="50"
                         value="<?= e($cat['name']) ?>" aria-label="Rename <?= e($cat['name']) ?>">
                  <button type="submit" class="btn btn-sm btn-outline-fi">Save</button>
                </form>
              </td>
              <td class="text-end">
                <form method="post" action="<?= e(base_url('admin/categories.php')) ?>"
                      onsubmit="return confirm('Delete this category?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete category">🗑</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
