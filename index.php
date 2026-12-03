<?php

declare(strict_types=1);
/**
 * index.php — home: hero + search, how it works, latest found/lost.
 */
require_once __DIR__ . '/app/helpers.php';

$title = 'Home';
$found = [];
$lost  = [];
$dbDown = false;

try {
    $found = Item::latest('found', 6);
    $lost  = Item::latest('lost', 3);
} catch (Throwable) {
    $dbDown = true;
}

require __DIR__ . '/partials/nav.php';
?>

<!-- Hero -->
<section class="hero-fi p-4 p-md-5 mb-4">
  <div class="row align-items-center g-4">
    <div class="col-lg-7">
      <h1 class="fw-bold mb-2">Lost something on campus? Someone may have found it.</h1>
      <p class="lead-text mb-4">
        FoundIt is the campus lost &amp; found portal. Report what you lost, post what you found,
        and get things back safely — every hand-over is proven with a proof question.
      </p>
      <form method="get" action="<?= e(base_url('browse.php')) ?>" class="row row-cols-sm-auto g-2 align-items-center">
        <div class="col-12">
          <label class="visually-hidden" for="hero-q">Search items</label>
          <input type="search" class="form-control" id="hero-q" name="q"
                 placeholder="Search by keyword — e.g. laptop, keys…">
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-light fw-semibold">Search items</button>
        </div>
      </form>
    </div>
    <div class="col-lg-5 text-center d-none d-lg-block">
      <div style="font-size:6rem" aria-hidden="true">🎒🔑📱</div>
    </div>
  </div>
</section>

<?php if ($dbDown): ?>
<div class="alert alert-warning">
  The database isn't reachable right now. If you just installed the app, import
  <code>sql/schema.sql</code> and <code>sql/seed.sql</code> — see the README.
</div>
<?php else: ?>

<!-- How it works -->
<section class="mb-5">
  <h2 class="h4 mb-3">How it works</h2>
  <div class="row g-3">
    <div class="col-md-4">
      <div class="card h-100 shadow-sm border-0">
        <div class="card-body">
          <span class="step-num mb-2">1</span>
          <h3 class="h6">Post it</h3>
          <p class="small text-secondary mb-0">
            Lost something? Report it with a photo and location. Found something? Post it and
            set a <strong>proof question</strong> only the real owner can answer.
          </p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card h-100 shadow-sm border-0">
        <div class="card-body">
          <span class="step-num mb-2">2</span>
          <h3 class="h6">Prove it</h3>
          <p class="small text-secondary mb-0">
            See a match? Claim the item and answer the proof question. Answers are checked
            automatically; the owner reviews anything uncertain.
          </p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card h-100 shadow-sm border-0">
        <div class="card-body">
          <span class="step-num mb-2">3</span>
          <h3 class="h6">Get it back</h3>
          <p class="small text-secondary mb-0">
            The owner approves one claim, then campus admin confirms the hand-over.
            No more "that's mine" arguments.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Latest found -->
<section class="mb-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Latest found items</h2>
    <a class="btn btn-sm btn-outline-fi" href="<?= e(base_url('browse.php?type=found')) ?>">See all found</a>
  </div>
  <?php if ($found === []): ?>
  <div class="text-secondary small">Nothing has been posted yet — be the first!</div>
  <?php else: ?>
  <div class="row g-3"><?= implode('', array_map('render_item_card', $found)) ?></div>
  <?php endif; ?>
</section>

<!-- Latest lost -->
<section class="mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Latest lost reports</h2>
    <a class="btn btn-sm btn-outline-fi" href="<?= e(base_url('browse.php?type=lost')) ?>">See all lost</a>
  </div>
  <?php if ($lost === []): ?>
  <div class="text-secondary small">No lost reports yet — hopefully it stays that way.</div>
  <?php else: ?>
  <div class="row g-3"><?= implode('', array_map('render_item_card', $lost)) ?></div>
  <?php endif; ?>
</section>

<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
