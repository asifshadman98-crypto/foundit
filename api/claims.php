<?php

declare(strict_types=1);
/**
 * api/claims.php — create a claim on a found item.
 * POST {item_id, proof_answer, message} → {ok, message, status?}
 */
require_once __DIR__ . '/../app/helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_out(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

if (!is_logged_in()) {
    json_out(['ok' => false, 'message' => 'Please log in to claim items.'], 401);
}

if (!verify_csrf()) {
    json_out(['ok' => false, 'message' => 'Invalid or missing CSRF token.'], 403);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw !== false ? $raw : '', true);
if (!is_array($data)) {
    json_out(['ok' => false, 'message' => 'Invalid request.']);
}

$itemId      = (int) ($data['item_id'] ?? 0);
$proofAnswer = trim((string) ($data['proof_answer'] ?? ''));
$message     = trim((string) ($data['message'] ?? ''));

if ($itemId <= 0) {
    json_out(['ok' => false, 'message' => 'Invalid item.']);
}
if ($proofAnswer === '' || mb_strlen($proofAnswer) > 255) {
    json_out(['ok' => false, 'message' => 'Please answer the proof question.']);
}

try {
    $item = Item::find($itemId);
    if ($item === null) {
        json_out(['ok' => false, 'message' => 'That item no longer exists.']);
    }
    if ($item['type'] !== 'found') {
        json_out(['ok' => false, 'message' => 'Only found items can be claimed.']);
    }
    if ((int) $item['user_id'] === (int) $_SESSION['user_id']) {
        json_out(['ok' => false, 'message' => "It's your own post — no need to claim it."]);
    }
    if ($item['status'] !== 'open') {
        json_out(['ok' => false, 'message' => 'This item is no longer open for claims.']);
    }

    $status = Claim::create($itemId, (int) $_SESSION['user_id'], $proofAnswer, $message);

    json_out([
        'ok'      => true,
        'message' => $status === 'verified'
            ? 'Correct answer — your claim is verified! The owner can now approve it.'
            : 'Claim submitted. The owner will review your answer.',
        'status'  => $status,
    ]);
} catch (RuntimeException $e) {
    json_out(['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable) {
    json_out(['ok' => false, 'message' => 'Something went wrong, please try again.'], 500);
}
