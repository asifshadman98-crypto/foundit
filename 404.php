<?php

declare(strict_types=1);
/**
 * 404.php — friendly custom not-found page.
 * Served by Apache (.htaccess ErrorDocument) and by router.php for
 * the PHP built-in server. Standalone: renders its own full page.
 */
require_once __DIR__ . '/app/helpers.php';

http_response_code(404);
$title = 'Page Not Found';
require __DIR__ . '/partials/nav.php';
?>

<div class="text-center py-5 my-5">
  <div style="font-size:4rem" aria-hidden="true">🕵️</div>
  <h1 class="display-6 fw-bold mt-3">404 — page not found</h1>
  <p class="text-secondary mb-4">
    We looked everywhere, but this page seems to be lost too.<br>
    Maybe it was never here — or someone already claimed it. 😉
  </p>
  <div class="d-flex justify-content-center gap-2 flex-wrap">
    <a class="btn btn-fi" href="<?= e(base_url('index.php')) ?>">Go home</a>
    <a class="btn btn-outline-fi" href="<?= e(base_url('browse.php')) ?>">Browse items</a>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
