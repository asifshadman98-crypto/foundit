<?php

declare(strict_types=1);
/**
 * item.php — item detail: photo + meta, claim modal, possible matches,
 * owner claims panel and owner/admin edit/delete.
 */
require_once __DIR__ . '/app/helpers.php';

$id   = (int) ($_GET['id'] ?? 0);
$item = null;

try {
    $item = Item::find($id);
} catch (Throwable) {
    flash('error', 'Something went wrong, please try again.');
    redirect(base_url('index.php'));
}

if ($item === null) {
    http_response_code(404);
    $title = 'Item not found';
    require __DIR__ . '/partials/nav.php';
    ?>
    <div class="text-center py-5 my-4">
      <div style="font-size:3rem" aria-hidden="true">🕵️</div>
      <h1 class="h4 mt-3">This item doesn't exist (or was deleted)</h1>
      <p class="text-secondary">It may have been removed by its owner, or the link is out of date.</p>
      <a class="btn btn-fi mt-2" href="<?= e(base_url('browse.php')) ?>">Browse all items</a>
    </div>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

$title     = $item['title'];
$user      = current_user();
$isOwner   = $user !== null && (int) $user['id'] === (int) $item['user_id'];
$isAdmin   = is_admin();
$canManage = $isOwner || $isAdmin;
$canClaim  = $user !== null && !$isOwner && $item['type'] === 'found' && $item['status'] === 'open';

try {
    $claims = $canManage ? Claim::for_item($id) : [];
    $matches = (!$canManage && $item['type'] === 'lost') ? Item::possible_matches($item) : [];
} catch (Throwable) {
    $claims  = [];
    $matches = [];
}

require __DIR__ . '/partials/nav.php';
?>

<div class="row g-4">
  <!-- Photo column -->
  <div class="col-lg-6">
    <div class="card shadow-sm border-0 overflow-hidden">
      <?php $img = photo_url($item['photo']); ?>
      <?php if ($img !== null): ?>
      <img src="<?= e($img) ?>" class="img-fluid w-100" style="max-height:460px;object-fit:cover"
           alt="Photo of <?= e($item['title']) ?>">
      <?php else: ?>
      <div class="item-photo-empty d-flex align-items-center justify-content-center" style="height:300px">
        <span class="fs-1" aria-hidden="true">📦</span>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($item['type'] === 'lost' && $matches !== []): ?>
    <section class="mt-4">
      <h2 class="h5 mb-3">Possible matches <span class="text-secondary small">— open found items that look similar</span></h2>
      <div class="row g-3">
        <?php foreach ($matches as $m): ?>
        <div class="col-sm-6">
          <div class="card h-100 shadow-sm border-0">
            <?php $mImg = photo_url($m['photo']); ?>
            <?php if ($mImg !== null): ?>
            <img src="<?= e($mImg) ?>" class="card-img-top item-photo" alt="<?= e($m['title']) ?>">
            <?php else: ?>
            <div class="item-photo item-photo-empty d-flex align-items-center justify-content-center"><span class="fs-1" aria-hidden="true">📦</span></div>
            <?php endif; ?>
            <div class="card-body py-2">
              <span class="badge badge-type-found">FOUND</span>
              <h3 class="h6 mt-1 mb-0">
                <a class="text-decoration-none" href="<?= e(base_url('item.php?id=' . (int) $m['id'])) ?>"><?= e($m['title']) ?></a>
              </h3>
              <p class="small text-secondary mb-0">📍 <?= e($m['location']) ?> · 🗓 <?= e(format_date($m['item_date'])) ?></p>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
  </div>

  <!-- Info column -->
  <div class="col-lg-6">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
      <?= type_badge($item['type']) ?>
      <span data-item-status="1"><?= status_badge($item['status']) ?></span>
      <span class="badge text-bg-light border"><?= e($item['category_name']) ?></span>
    </div>

    <h1 class="h3 mb-2"><?= e($item['title']) ?></h1>

    <p class="text-secondary small mb-3">
      📍 <strong><?= e($item['location']) ?></strong>
      &nbsp;·&nbsp; 🗓 <?= e(format_date($item['item_date'])) ?>
      &nbsp;·&nbsp; posted by <strong><?= e($item['owner_name']) ?></strong>
      on <?= e(format_date(substr((string) $item['created_at'], 0, 10))) ?>
    </p>

    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <h2 class="h6 text-secondary">Description</h2>
        <p class="mb-0" style="white-space:pre-line"><?= e($item['description']) ?></p>
      </div>
    </div>

    <?php if ($item['type'] === 'found' && $canManage): ?>
    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <h2 class="h6 text-secondary">Proof question <span class="text-secondary">(private to you<?= $isAdmin && !$isOwner ? ' — admin' : '' ?>)</span></h2>
        <p class="mb-1"><strong><?= e($item['proof_question'] ?? '—') ?></strong></p>
        <p class="mb-0 small text-secondary">Correct answer: <code><?= e($item['proof_answer'] ?? '—') ?></code></p>
      </div>
    </div>
    <?php endif; ?>

    <!-- Claim area -->
    <div id="claim-button-area">
      <?php if ($canClaim): ?>
      <button type="button" class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#claimModal">
        ✅ This is mine — Claim it
      </button>
      <?php elseif ($item['type'] === 'found' && $item['status'] === 'open' && $user === null): ?>
      <a class="btn btn-outline-fi btn-lg" href="<?= e(base_url('login.php')) ?>">
        Log in to claim this item
      </a>
      <?php elseif ($item['type'] === 'found' && $item['status'] === 'open' && $isOwner): ?>
      <div class="alert alert-info mb-0">This is your post — claims will appear below.</div>
      <?php elseif ($item['status'] === 'claimed'): ?>
      <div class="alert alert-warning mb-0">A claim was approved — waiting for campus admin to confirm the hand-over.</div>
      <?php elseif ($item['status'] === 'handed_over'): ?>
      <div class="alert alert-secondary mb-0">This item was returned to its owner and handed over. 🎉</div>
      <?php elseif ($item['type'] === 'lost'): ?>
      <div class="alert alert-light border mb-0">This is a lost report — if you <strong>found</strong> this item, post it as found and it will show up as a match.</div>
      <?php endif; ?>
    </div>

    <!-- Owner/admin actions -->
    <?php if ($canManage): ?>
    <div class="d-flex flex-wrap gap-2 mt-3" data-item-wrapper="1">
      <a class="btn btn-outline-fi" href="<?= e(base_url('edit-item.php?id=' . $id)) ?>">✏️ Edit</a>
      <button type="button" class="btn btn-outline-danger" data-delete-item="<?= $id ?>"
              data-after-delete="redirect" data-redirect-url="<?= e(base_url('my-items.php')) ?>">
        🗑 Delete
      </button>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Claims panel (owner/admin) -->
<?php if ($canManage && $claims !== []): ?>
<section class="mt-5" id="claims">
  <h2 class="h5 mb-3">Claims on this item <span class="badge text-bg-light border"><?= count($claims) ?></span></h2>

  <?php foreach ($claims as $claim):
      $status = $claim['status'];
      $rowCls = in_array($status, ['verified', 'pending', 'approved', 'rejected'], true) ? 'claim-' . $status : '';
      $decided = !in_array($status, ['pending', 'verified'], true);
      $itemOpen = $item['status'] === 'open';
  ?>
  <div class="card shadow-sm border-0 mb-2 claim-row <?= $rowCls ?>" data-claim-id="<?= (int) $claim['id'] ?>">
    <div class="card-body py-3">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
          <strong><?= e($claim['claimant_name']) ?></strong>
          <span class="text-secondary small">· <?= e(format_date(substr((string) $claim['created_at'], 0, 10))) ?></span>
          <div class="mt-1">
            Answer: <em>"<?= e($claim['proof_answer']) ?>"</em>
            <?php if ($status === 'verified'): ?>
            <span class="badge text-bg-success ms-1">✓ matched</span>
            <?php elseif ($status === 'pending'): ?>
            <span class="badge text-bg-warning ms-1">needs review</span>
            <?php endif; ?>
            <span data-claim-state="1" class="ms-1">
              <?php if ($status === 'approved'): ?><span class="badge text-bg-success">APPROVED</span>
              <?php elseif ($status === 'rejected'): ?><span class="badge text-bg-danger">REJECTED</span><?php endif; ?>
            </span>
          </div>
          <?php if (!empty($claim['message'])): ?>
          <p class="small text-secondary mt-1 mb-0">“<?= e($claim['message']) ?>”</p>
          <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
          <?php if (!$decided): ?>
          <button type="button" class="btn btn-sm btn-success" data-decide="approve"
                  <?= $itemOpen ? '' : 'disabled title="The item is no longer open"' ?>>Approve</button>
          <button type="button" class="btn btn-sm btn-outline-danger" data-decide="reject"
                  <?= $itemOpen ? '' : 'disabled' ?>>Reject</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <p class="small text-secondary">
    Approving one claim marks the item as <strong>claimed</strong> and automatically rejects the others.
    Campus admin then confirms the physical hand-over.
  </p>
</section>
<?php endif; ?>

<!-- Claim modal -->
<?php if ($canClaim): ?>
<div class="modal fade" id="claimModal" tabindex="-1" aria-labelledby="claimModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="claim-form" data-item="<?= $id ?>" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="claimModalLabel">Prove it's yours</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="small text-secondary">
            The finder set a proof question. Answer it correctly and your claim is verified instantly;
            otherwise it goes to them for review.
          </p>
          <div class="alert alert-danger d-none" id="claim-form-error"></div>
          <div class="mb-3">
            <label class="form-label fw-semibold" for="claim_q_display"><?= e($item['proof_question'] ?? 'Proof question') ?></label>
            <input type="text" class="form-control" id="claim_q_display" value="Your answer" disabled hidden>
            <input type="text" class="form-control" name="proof_answer" id="proof_answer"
                   placeholder="Type your answer here…" maxlength="255" autocomplete="off">
          </div>
          <div class="mb-0">
            <label class="form-label" for="claim_message">Message to the owner <span class="text-secondary small">(optional)</span></label>
            <textarea class="form-control" name="message" id="claim_message" rows="2" maxlength="1000"
                      placeholder="Anything that helps — e.g. when/where you lost it."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Submit claim</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
