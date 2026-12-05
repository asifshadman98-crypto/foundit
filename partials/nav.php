<?php

declare(strict_types=1);
/**
 * Page shell: <head>, sticky navbar and the opening <main>.
 * Every page sets optional $title before requiring this file.
 * FoundIt is a night-mode-first app: data-bs-theme is fixed to dark.
 */
if (!isset($title)) {
    $title = 'FoundIt';
}
$user       = current_user();
$isLoggedIn = $user !== null;
?>
<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · FoundIt</title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(base_url()) ?>">
<meta name="description" content="FoundIt — the campus lost &amp; found portal. Report lost items, post found items, prove ownership and get things back.">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🔎</text></svg>">
</head>
<body data-user="<?= $isLoggedIn ? 'member' : 'guest' ?>" class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-fi sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= e(base_url('index.php')) ?>">
      <span aria-hidden="true">🔎</span> FoundIt
      <span class="badge badge-brand d-none d-sm-inline ms-1">campus lost &amp; found</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="<?= e(base_url('index.php')) ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(base_url('browse.php')) ?>">Browse</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(base_url('post-item.php')) ?>">Post Item</a></li>
        <?php if ($isLoggedIn): ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(base_url('my-items.php')) ?>">My Items</a></li>
        <?php if (($user['role'] ?? '') === 'admin'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(base_url('admin/index.php')) ?>">Admin</a></li>
        <?php endif; ?>
        <?php endif; ?>
      </ul>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if ($isLoggedIn): ?>
        <div class="dropdown">
          <button class="btn btn-sm btn-fi dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <?= e($user['name']) ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= e(base_url('profile.php')) ?>">Profile</a></li>
            <li><a class="dropdown-item" href="<?= e(base_url('my-items.php')) ?>">My items</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(base_url('logout.php')) ?>">Log out</a></li>
          </ul>
        </div>
        <?php else: ?>
        <a class="btn btn-sm btn-outline-fi" href="<?= e(base_url('login.php')) ?>">Log in</a>
        <a class="btn btn-sm btn-fi" href="<?= e(base_url('signup.php')) ?>">Sign up</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<main class="container py-4 flex-grow-1">
<?php require __DIR__ . '/flash.php'; ?>
