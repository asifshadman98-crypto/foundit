<?php

declare(strict_types=1);

/**
 * Shared helpers: session bootstrap, autoloader, escaping, flash messages,
 * CSRF protection, auth guards and small view utilities.
 *
 * Every page and API endpoint requires this file first.
 */

// ----------------------------------------------------------------------
// Autoloader: app/User.php, app/Item.php, ... load on demand
// ----------------------------------------------------------------------
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// ----------------------------------------------------------------------
// Session
// ----------------------------------------------------------------------
function foundit_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('foundit_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}
foundit_session_start();

// ----------------------------------------------------------------------
// Output escaping
// ----------------------------------------------------------------------
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ----------------------------------------------------------------------
// URLs — the app may live in a subfolder (htdocs/foundit) or at the root
// ----------------------------------------------------------------------
function base_url(string $path = ''): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $leaf = basename($dir);
    if ($leaf === 'admin' || $leaf === 'api') {
        // dirname() returns backslash-prefixed paths on Windows — normalize again.
        $dir = str_replace('\\', '/', dirname($dir));
    }
    return rtrim($dir, '/') . '/' . ltrim($path, '/');
}

function current_url(): string
{
    return $_SERVER['REQUEST_URI'] ?? base_url('index.php');
}

// ----------------------------------------------------------------------
// Redirects
// ----------------------------------------------------------------------
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// ----------------------------------------------------------------------
// Flash messages (rendered by partials/flash.php)
// ----------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// ----------------------------------------------------------------------
// Form repopulation ("old input") after failed validation
// ----------------------------------------------------------------------
function set_old(array $values): void
{
    $_SESSION['old'] = $values;
}

function old(string $key, string $default = ''): string
{
    $value = $_SESSION['old'][$key] ?? $default;
    return is_string($value) ? $value : $default;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

// ----------------------------------------------------------------------
// CSRF protection — token lives in the session; forms send it in a hidden
// field, Fetch calls send it as the X-CSRF-Token header.
// ----------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    return is_string($sent) && $sent !== ''
        && hash_equals(csrf_token(), $sent);
}

// ----------------------------------------------------------------------
// Auth helpers + guards
// ----------------------------------------------------------------------
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array
{
    static $user = null;
    if ($user !== null) {
        return $user;
    }
    if (!is_logged_in()) {
        return null;
    }
    try {
        $user = User::find((int) $_SESSION['user_id']);
    } catch (RuntimeException) {
        $user = null;
    }
    if ($user === null) {
        // Account disappeared (e.g. DB reset) — drop the stale session.
        unset($_SESSION['user_id']);
    }
    return $user;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/** Page guard: redirect guests to login, remember where they were going. */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['intended_url'] = current_url();
        flash('warning', 'Please log in first.');
        redirect(base_url('login.php'));
    }
}

/** Page guard: admins only. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('warning', 'That page is for admins only.');
        redirect(base_url('index.php'));
    }
}

/** Where to send the user after a successful login (local paths only). */
function intended_url(): string
{
    $url = $_SESSION['intended_url'] ?? '';
    unset($_SESSION['intended_url']);
    if (is_string($url) && preg_match('#^/[^\r\n\\\\]*$#', $url) && !str_starts_with($url, '//')) {
        return $url;
    }
    return base_url('index.php');
}

// ----------------------------------------------------------------------
// JSON output for the API endpoints
// ----------------------------------------------------------------------
function json_out(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

// ----------------------------------------------------------------------
// Proof-answer normalization: trim, lowercase (UTF-8), collapse spaces
// ----------------------------------------------------------------------
function normalize_answer(string $answer): string
{
    $answer = trim($answer);
    $answer = preg_replace('/\s+/u', ' ', $answer) ?? $answer;
    return function_exists('mb_strtolower')
        ? mb_strtolower($answer, 'UTF-8')
        : strtolower($answer);
}

// ----------------------------------------------------------------------
// Small view utilities
// ----------------------------------------------------------------------
function format_date(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $ts = strtotime($date);
    return $ts === false ? '' : date('M j, Y', $ts);
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

// ----------------------------------------------------------------------
// Inline form errors — shown next to fields after a failed POST (PRG)
// ----------------------------------------------------------------------
function set_form_errors(array $errors): void
{
    $_SESSION['form_errors'] = $errors;
}

function take_form_errors(): array
{
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);
    return $errors;
}

/** Bootstrap class for an invalid field. */
function is_invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}

/** Inline error text for a field (always visible under the input). */
function error_for(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>'
        : '';
}

// ----------------------------------------------------------------------
// Photo uploads — type/size checked, MIME verified, randomized filename
// ----------------------------------------------------------------------
function save_uploaded_photo(?array $file): array
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [true, '', null]; // no file chosen — optional for lost items
    }
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
        return [false, 'The photo upload failed. Please try a different image.', null];
    }
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        return [false, 'Photos must be 3 MB or smaller.', null];
    }
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return [false, 'Only JPG, PNG or WebP photos are allowed.', null];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return [false, 'That file does not look like a real image.', null];
    }
    $dir = dirname(__DIR__) . '/uploads/items';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [false, 'Could not save the photo. Please try again.', null];
    }
    return [true, '', $name];
}

/** Absolute path of a stored photo (used when deleting files). */
function photo_path(string $photo): string
{
    return dirname(__DIR__) . '/uploads/items/' . basename($photo);
}

/** Public URL of a stored photo, or null. */
function photo_url(?string $photo): ?string
{
    return $photo ? base_url('uploads/items/' . rawurlencode(basename($photo))) : null;
}

// ----------------------------------------------------------------------
// Badges + item card (shared by home, browse and my-items)
// ----------------------------------------------------------------------
function type_badge(string $type): string
{
    return $type === 'found'
        ? '<span class="badge badge-type-found">FOUND</span>'
        : '<span class="badge badge-type-lost">LOST</span>';
}

function status_badge(string $status): string
{
    return match ($status) {
        'claimed'     => '<span class="badge badge-status-claimed">CLAIMED</span>',
        'handed_over' => '<span class="badge badge-status-handed">HANDED OVER</span>',
        default       => '<span class="badge badge-status-open">OPEN</span>',
    };
}

function render_item_card(array $item): string
{
    $img   = photo_url($item['photo'] ?? null);
    $title = e($item['title']);
    $link  = e(base_url('item.php?id=' . (int) $item['id']));
    $photo = $img
        ? '<a href="' . $link . '"><img src="' . e($img) . '" class="card-img-top item-photo" alt="' . $title . '" loading="lazy"></a>'
        : '<a href="' . $link . '" class="d-block"><div class="item-photo item-photo-empty d-flex align-items-center justify-content-center"><span class="fs-1" aria-hidden="true">📦</span></div></a>';

    $claimsBadge = '';
    if (isset($item['claim_count'])) {
        $n = (int) $item['claim_count'];
        $claimsBadge = '<span class="badge text-bg-light border">' . $n . ' claim' . ($n === 1 ? '' : 's')
                     . '</span> ';
    }

    $category = e($item['category_name'] ?? '');
    $location = e($item['location'] ?? '');
    $date     = e(format_date($item['item_date'] ?? null));
    $status   = ($item['status'] ?? 'open') !== 'open' ? status_badge($item['status']) : '';
    $type     = type_badge($item['type'] ?? 'lost');

    return <<<HTML
<div class="col-sm-6 col-lg-4">
  <div class="card item-card h-100 shadow-sm">
    {$photo}
    <div class="card-body d-flex flex-column">
      <div class="d-flex flex-wrap gap-1 align-items-center mb-2">
        {$type}{$status}{$claimsBadge}
      </div>
      <h3 class="h6 card-title mb-1"><a class="text-decoration-none stretched-link" href="{$link}">{$title}</a></h3>
      <p class="card-text small text-secondary mb-0">
        <span class="badge text-bg-light border">{$category}</span>
      </p>
    </div>
    <div class="card-footer bg-transparent small text-secondary d-flex justify-content-between">
      <span>📍 {$location}</span>
      <span>🗓 {$date}</span>
    </div>
  </div>
</div>
HTML;
}
