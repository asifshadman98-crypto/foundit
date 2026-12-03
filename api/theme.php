<?php

declare(strict_types=1);
/**
 * api/theme.php — save the signed-in user's light/dark preference.
 * POST {theme: 'light'|'dark'} → {ok, message}
 */
require_once __DIR__ . '/../app/helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_out(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

if (!is_logged_in()) {
    json_out(['ok' => false, 'message' => 'Please log in to save your theme.'], 401);
}

if (!verify_csrf()) {
    json_out(['ok' => false, 'message' => 'Invalid or missing CSRF token.'], 403);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw !== false ? $raw : '', true);
$theme = is_array($data) ? ($data['theme'] ?? '') : '';

if (!in_array($theme, ['light', 'dark'], true)) {
    json_out(['ok' => false, 'message' => 'Theme must be light or dark.']);
}

try {
    User::set_theme((int) $_SESSION['user_id'], $theme);
    json_out(['ok' => true, 'message' => 'Theme saved.', 'theme' => $theme]);
} catch (Throwable) {
    json_out(['ok' => false, 'message' => 'Something went wrong, please try again.'], 500);
}
