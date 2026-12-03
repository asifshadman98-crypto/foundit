<?php

declare(strict_types=1);
/**
 * api/item-delete.php — owner or admin deletes an item (photo unlinked).
 * POST {item_id} → {ok, message}
 */
require_once __DIR__ . '/../app/helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_out(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

if (!is_logged_in()) {
    json_out(['ok' => false, 'message' => 'Please log in first.'], 401);
}

if (!verify_csrf()) {
    json_out(['ok' => false, 'message' => 'Invalid or missing CSRF token.'], 403);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw !== false ? $raw : '', true);
if (!is_array($data)) {
    json_out(['ok' => false, 'message' => 'Invalid request.']);
}

$itemId = (int) ($data['item_id'] ?? 0);
if ($itemId <= 0) {
    json_out(['ok' => false, 'message' => 'Invalid item.']);
}

try {
    $item = Item::find($itemId);
    if ($item === null) {
        json_out(['ok' => false, 'message' => 'That item no longer exists.']);
    }

    if ((int) $item['user_id'] !== (int) $_SESSION['user_id'] && !is_admin()) {
        json_out(['ok' => false, 'message' => 'You can only delete your own items.'], 403);
    }

    $photo = $item['photo'];
    $stmt  = Database::pdo()->prepare('DELETE FROM items WHERE id = ?');
    $stmt->execute([$itemId]); // claims cascade via FK

    if ($photo !== null && is_file(photo_path($photo))) {
        unlink(photo_path($photo));
    }

    json_out(['ok' => true, 'message' => 'Item deleted.']);
} catch (Throwable) {
    json_out(['ok' => false, 'message' => 'Something went wrong, please try again.'], 500);
}
