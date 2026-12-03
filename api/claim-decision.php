<?php

declare(strict_types=1);
/**
 * api/claim-decision.php — item owner approves or rejects a claim.
 * POST {claim_id, decision: approve|reject} → {ok, message}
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

$claimId  = (int) ($data['claim_id'] ?? 0);
$decision = (string) ($data['decision'] ?? '');

if ($claimId <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
    json_out(['ok' => false, 'message' => 'Invalid request.']);
}

try {
    $claim = Claim::find($claimId);
    if ($claim === null) {
        json_out(['ok' => false, 'message' => 'That claim no longer exists.']);
    }

    $item = Item::find((int) $claim['item_id']);
    if ($item === null) {
        json_out(['ok' => false, 'message' => 'That item no longer exists.']);
    }

    // Owner-only decision (spec). Admins confirm hand-overs separately.
    if ((int) $item['user_id'] !== (int) $_SESSION['user_id']) {
        json_out(['ok' => false, 'message' => 'Only the item owner can decide this claim.'], 403);
    }

    [$ok, $message] = Claim::decide($claimId, $decision);
    json_out(['ok' => $ok, 'message' => $message]);
} catch (Throwable) {
    json_out(['ok' => false, 'message' => 'Something went wrong, please try again.'], 500);
}
