<?php

declare(strict_types=1);
/**
 * edit-item.php — edit one of your posts (admins may edit any).
 * Replacing the photo deletes the old file.
 */
require_once __DIR__ . '/app/helpers.php';
require_login();

$id   = (int) ($_GET['id'] ?? 0);
$item = null;

try {
    $item = Item::find($id);
} catch (Throwable) {
    flash('error', 'Something went wrong, please try again.');
    redirect(base_url('index.php'));
}

if ($item === null) {
    flash('warning', 'That item does not exist.');
    redirect(base_url('browse.php'));
}

if ((int) $item['user_id'] !== (int) $_SESSION['user_id'] && !is_admin()) {
    flash('warning', 'You can only edit your own posts.');
    redirect(base_url('item.php?id=' . $id));
}

$title = 'Edit Item';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $photoFile = $_FILES['photo'] ?? null;

    try {
        [$errors, $fields] = ItemValidator::validate($_POST);

        if ($errors !== []) {
            set_old(array_merge($fields, ['category_id' => (string) $fields['category_id']]));
            set_form_errors($errors);
            flash('error', 'Please fix the errors and try again.');
            redirect(base_url('edit-item.php?id=' . $id));
        }

        [$upOk, $upMsg, $photoName] = save_uploaded_photo($photoFile);
        if (!$upOk) {
            set_old(array_merge($fields, ['category_id' => (string) $fields['category_id']]));
            set_form_errors(['photo' => $upMsg]);
            flash('error', 'Please fix the errors and try again.');
            redirect(base_url('edit-item.php?id=' . $id));
        }

        $oldPhoto = $item['photo'];
        $fields['photo'] = $photoName; // null keeps the existing file
        Item::update($id, $fields);

        // A replacement was uploaded — remove the previous file.
        if ($photoName !== null && $oldPhoto !== null && is_file(photo_path($oldPhoto))) {
            unlink(photo_path($oldPhoto));
        }

        flash('success', 'Your post was updated.');
        redirect(base_url('item.php?id=' . $id));
    } catch (Throwable) {
        flash('error', 'Something went wrong, please try again.');
        redirect(base_url('edit-item.php?id=' . $id));
    }
}

$errors = take_form_errors();
try {
    $categories = Category::all();
} catch (Throwable) {
    $categories = [];
}

// Old input falls back to the stored item (not the session).
function item_value(string $key, string $fallback): string
{
    $v = old($key, '');
    return $v !== '' ? $v : $fallback;
}
$oldType = item_value('type', $item['type']);

require __DIR__ . '/partials/nav.php';
?>

<h1 class="h3 mb-1">Edit: <?= e($item['title']) ?></h1>
<p class="text-secondary">Update the details, or replace the photo.</p>

<form method="post" enctype="multipart/form-data" id="item-form" novalidate
      action="<?= e(base_url('edit-item.php?id=' . $id)) ?>" data-validate="1" class="card shadow-sm border-0">
  <div class="card-body p-4">
    <?= csrf_field() ?>

    <fieldset class="mb-4">
      <legend class="form-label small">What kind of post is this?</legend>
      <div class="btn-group btn-group-toggle d-flex" role="group" aria-label="Item type">
        <input type="radio" class="btn-check" name="type" id="type-lost" value="lost" autocomplete="off"
               <?= $oldType === 'lost' ? 'checked' : '' ?>>
        <label class="btn btn-outline-danger flex-fill" for="type-lost">🔴 Lost item</label>

        <input type="radio" class="btn-check" name="type" id="type-found" value="found" autocomplete="off"
               <?= $oldType === 'found' ? 'checked' : '' ?>>
        <label class="btn btn-outline-success flex-fill" for="type-found">🟢 Found item</label>
      </div>
      <?= error_for($errors, 'type') ?>
    </fieldset>

    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label" for="title">Title</label>
        <input type="text" id="title" name="title" class="form-control<?= is_invalid($errors, 'title') ?>"
               value="<?= e(item_value('title', $item['title'])) ?>" maxlength="120" required
               data-required="1" data-msg="Title can't be empty.">
        <?= error_for($errors, 'title') ?>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="category_id">Category</label>
        <?php
        $selectedCat = (int) item_value('category_id', (string) $item['category_id']); ?>
        <select id="category_id" name="category_id" class="form-select<?= is_invalid($errors, 'category_id') ?>" required>
          <option value="">Choose…</option>
          <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $selectedCat === (int) $cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <?= error_for($errors, 'category_id') ?>
      </div>

      <div class="col-12">
        <label class="form-label" for="description">Description</label>
        <textarea id="description" name="description" rows="4" class="form-control<?= is_invalid($errors, 'description') ?>"
                  required data-required="1" data-msg="Description can't be empty."><?= e(item_value('description', $item['description'])) ?></textarea>
        <?= error_for($errors, 'description') ?>
      </div>

      <div class="col-md-6">
        <label class="form-label" for="location">Location</label>
        <input type="text" id="location" name="location" class="form-control<?= is_invalid($errors, 'location') ?>"
               value="<?= e(item_value('location', $item['location'])) ?>" maxlength="120" required
               data-required="1" data-msg="Location can't be empty.">
        <?= error_for($errors, 'location') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="item_date">Date</label>
        <input type="date" id="item_date" name="item_date" class="form-control<?= is_invalid($errors, 'item_date') ?>"
               value="<?= e(item_value('item_date', $item['item_date'])) ?>" required
               data-required="1" data-msg="Please pick a date.">
        <?= error_for($errors, 'item_date') ?>
      </div>

      <div class="col-12">
        <label class="form-label" for="photo">Replace photo <span class="text-secondary small">(JPG/PNG/WebP, max 3 MB — leave empty to keep the current one)</span></label>
        <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp"
               class="form-control<?= is_invalid($errors, 'photo') ?>">
        <?php if ($item['photo'] !== null): ?>
        <div class="form-text">Current photo: <?= e($item['photo']) ?></div>
        <?php endif; ?>
        <?= error_for($errors, 'photo') ?>
      </div>

      <div class="col-12" id="proof-fields">
        <div class="border rounded-3 p-3 bg-body-tertiary">
          <p class="small mb-2">
            <strong>Proof of ownership</strong> — a question only the real owner can answer.
          </p>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="proof_question">Proof question</label>
              <input type="text" id="proof_question" name="proof_question" maxlength="255"
                     class="form-control<?= is_invalid($errors, 'proof_question') ?>"
                     value="<?= e(item_value('proof_question', (string) $item['proof_question'])) ?>">
              <?= error_for($errors, 'proof_question') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="proof_answer">Correct answer <span class="text-secondary small">(private)</span></label>
              <input type="text" id="proof_answer" name="proof_answer" maxlength="255"
                     class="form-control<?= is_invalid($errors, 'proof_answer') ?>"
                     value="<?= e(item_value('proof_answer', (string) $item['proof_answer'])) ?>">
              <?= error_for($errors, 'proof_answer') ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex gap-2 mt-4">
      <button type="submit" class="btn btn-fi px-4">Save changes</button>
      <a class="btn btn-outline-secondary" href="<?= e(base_url('item.php?id=' . $id)) ?>">Cancel</a>
    </div>
  </div>
</form>

<?php require __DIR__ . '/partials/footer.php'; ?>
