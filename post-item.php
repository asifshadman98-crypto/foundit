<?php

declare(strict_types=1);
/**
 * post-item.php — report a lost item or post a found one.
 * Found posts require a photo plus a proof question + answer.
 */
require_once __DIR__ . '/app/helpers.php';
require_login();

$title = 'Post Item';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $photoFile = $_FILES['photo'] ?? null;

    try {
        [$errors, $fields] = ItemValidator::validate($_POST);

        // Photo: required for found, optional for lost.
        if ($errors === [] && $fields['type'] === 'found') {
            $noFile = $photoFile === null || ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE;
            if ($noFile) {
                $errors['photo'] = 'A photo is required for found items.';
            }
        }

        if ($errors !== []) {
            set_old(array_merge($fields, ['category_id' => (string) $fields['category_id']]));
            set_form_errors($errors);
            flash('error', 'Please fix the errors and try again.');
            redirect(base_url('post-item.php'));
        }

        [$upOk, $upMsg, $photoName] = save_uploaded_photo($photoFile);
        if (!$upOk) {
            set_old(array_merge($fields, ['category_id' => (string) $fields['category_id']]));
            set_form_errors(['photo' => $upMsg]);
            flash('error', 'Please fix the errors and try again.');
            redirect(base_url('post-item.php'));
        }

        $fields['photo'] = $photoName;
        $fields['user_id'] = (int) $_SESSION['user_id'];
        $newId = Item::create($fields);

        flash('success', 'Your ' . $fields['type'] . ' post is live. Good luck!');
        redirect(base_url('item.php?id=' . $newId));
    } catch (Throwable) {
        flash('error', 'Something went wrong, please try again.');
        redirect(base_url('post-item.php'));
    }
}

$errors     = take_form_errors();
$categories = [];
try {
    $categories = Category::all();
} catch (Throwable) {
    $categories = [];
}
require __DIR__ . '/partials/nav.php';
?>

<h1 class="h3 mb-1">Post an item</h1>
<p class="text-secondary">Lost something? Or found something that needs to go home?</p>

<form method="post" enctype="multipart/form-data" id="item-form" novalidate
      action="<?= e(base_url('post-item.php')) ?>" data-validate="1" class="card shadow-sm border-0">
  <div class="card-body p-4">
    <?= csrf_field() ?>

    <!-- Type toggle -->
    <fieldset class="mb-4">
      <legend class="form-label small">What kind of post is this?</legend>
      <div class="btn-group btn-group-toggle d-flex" role="group" aria-label="Item type">
        <input type="radio" class="btn-check" name="type" id="type-lost" value="lost" autocomplete="off"
               <?= old('type', 'lost') === 'lost' ? 'checked' : '' ?>>
        <label class="btn btn-outline-danger flex-fill" for="type-lost">🔴 I lost something</label>

        <input type="radio" class="btn-check" name="type" id="type-found" value="found" autocomplete="off"
               <?= old('type') === 'found' ? 'checked' : '' ?>>
        <label class="btn btn-outline-success flex-fill" for="type-found">🟢 I found something</label>
      </div>
      <?= error_for($errors, 'type') ?>
    </fieldset>

    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label" for="title">Title</label>
        <input type="text" id="title" name="title" class="form-control<?= is_invalid($errors, 'title') ?>"
               value="<?= e(old('title')) ?>" maxlength="120" required
               data-required="1" data-msg="Title can't be empty."
               placeholder="e.g. Black Dell laptop with space-cat sticker">
        <?= error_for($errors, 'title') ?>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="category_id">Category</label>
        <select id="category_id" name="category_id" class="form-select<?= is_invalid($errors, 'category_id') ?>" required>
          <option value="">Choose…</option>
          <?php
          $oldCat = (int) old('category_id', '0');
          foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $oldCat === (int) $cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <?= error_for($errors, 'category_id') ?>
      </div>

      <div class="col-12">
        <label class="form-label" for="description">Description</label>
        <textarea id="description" name="description" rows="4" class="form-control<?= is_invalid($errors, 'description') ?>"
                  required data-required="1" data-msg="Description can't be empty."
                  placeholder="Color, brand, marks, contents — anything that helps identify it."><?= e(old('description')) ?></textarea>
        <?= error_for($errors, 'description') ?>
      </div>

      <div class="col-md-6">
        <label class="form-label" for="location">Location</label>
        <input type="text" id="location" name="location" class="form-control<?= is_invalid($errors, 'location') ?>"
               value="<?= e(old('location')) ?>" maxlength="120" required
               data-required="1" data-msg="Location can't be empty."
               placeholder="e.g. Central Library, 2nd floor">
        <?= error_for($errors, 'location') ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="item_date">Date</label>
        <input type="date" id="item_date" name="item_date" class="form-control<?= is_invalid($errors, 'item_date') ?>"
               value="<?= e(old('item_date', date('Y-m-d'))) ?>" required
               data-required="1" data-msg="Please pick a date.">
        <?= error_for($errors, 'item_date') ?>
      </div>

      <div class="col-12">
        <label class="form-label" for="photo">Photo <span class="text-secondary small">(JPG/PNG/WebP, max 3 MB)</span></label>
        <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp"
               class="form-control<?= is_invalid($errors, 'photo') ?>">
        <span id="photo-required-hint" class="text-danger small">A photo is required for found items.</span>
        <?= error_for($errors, 'photo') ?>
      </div>

      <!-- Proof question: only for FOUND posts (toggled by main.js) -->
      <div class="col-12" id="proof-fields">
        <div class="border rounded-3 p-3 bg-body-tertiary">
          <p class="small mb-2">
            <strong>Proof of ownership</strong> — set a question only the real owner can answer
            (e.g. <em>"What sticker is on the laptop?"</em>). Their answer is checked automatically;
            anything uncertain comes to you for review.
          </p>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="proof_question">Proof question</label>
              <input type="text" id="proof_question" name="proof_question" maxlength="255"
                     class="form-control<?= is_invalid($errors, 'proof_question') ?>"
                     value="<?= e(old('proof_question')) ?>">
              <?= error_for($errors, 'proof_question') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="proof_answer">Correct answer <span class="text-secondary small">(private — only you and admins)</span></label>
              <input type="text" id="proof_answer" name="proof_answer" maxlength="255"
                     class="form-control<?= is_invalid($errors, 'proof_answer') ?>"
                     value="<?= e(old('proof_answer')) ?>">
              <?= error_for($errors, 'proof_answer') ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-fi mt-4 px-4">Publish post</button>
  </div>
</form>

<?php require __DIR__ . '/partials/footer.php'; ?>
