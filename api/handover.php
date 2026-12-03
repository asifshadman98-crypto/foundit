<?php

declare(strict_types=1);
/**
 * api/handover.php — admin confirms the physical hand-over.
 * POST {item_id} → {ok, message}  (claimed → handed_over)
 */
require_once __DIR__ . '/../app/helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_out(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

if (!is_logged_in() || !is_admin()) {
    json_out(['ok' => false, 'message' => 'Admins only.'], 403);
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
    $stmt = Database::pdo()->prepare(
        "UPDATE items SET status = 'handed_over', handed_over_at = datetime('now', 'localtime')
          WHERE id = ? AND status = 'claimed'"
    );
    $stmt->execute([$itemId]);

    if ($stmt->rowCount() !== 1) {
        json_out(['ok' => false, 'message' => 'This item is not waiting for a hand-over.']);
    }

    json_out(['ok' => true, 'message' => 'Hand-over confirmed. The item is marked as returned. 🎉']);
} catch (Throwable) {
    json_out(['ok' => false, 'message' => 'Something went wrong, please try again.'], 500);
}
