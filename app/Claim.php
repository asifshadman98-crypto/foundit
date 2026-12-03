<?php

declare(strict_types=1);

/**
 * Claim model — proof-of-ownership claims on found items.
 * The auto-check rule lives in create(): the claimant's answer is
 * normalized and compared against the finder's stored answer.
 */
final class Claim
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM claims WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** Claims on one item, newest first, with claimant info. */
    public static function for_item(int $itemId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT cl.*, u.name AS claimant_name, u.email AS claimant_email
               FROM claims cl
               JOIN users u ON u.id = cl.claimant_id
              WHERE cl.item_id = ?
              ORDER BY cl.created_at DESC, cl.id DESC'
        );
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    /**
     * Create a claim and run the auto-check.
     * Returns the resulting status: 'verified' | 'pending'.
     *
     * @throws RuntimeException when the user already claimed this item,
     *          or the item is not open.
     */
    public static function create(int $itemId, int $claimantId, string $answer, string $message): string
    {
        $pdo  = Database::pdo();
        $stmt = $pdo->prepare('SELECT status, proof_answer FROM items WHERE id = ?');
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();

        if ($item === false) {
            throw new RuntimeException('That item no longer exists.');
        }
        if ($item['status'] !== 'open') {
            throw new RuntimeException('This item is no longer open for claims.');
        }

        $status = normalize_answer($answer) === normalize_answer((string) $item['proof_answer'])
            ? 'verified'
            : 'pending';

        try {
            $insert = $pdo->prepare(
                'INSERT INTO claims (item_id, claimant_id, proof_answer, message, status)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$itemId, $claimantId, $answer, $message !== '' ? $message : null, $status]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('You already claimed this item.');
            }
            throw new RuntimeException('Could not save your claim right now.');
        }

        return $status;
    }

    /**
     * Owner decision. Approving one claim marks the item claimed and
     * auto-rejects every other open claim on it.
     * Returns [ok, message].
     */
    public static function decide(int $claimId, string $decision): array
    {
        $pdo    = Database::pdo();
        $stmt   = $pdo->prepare('SELECT * FROM claims WHERE id = ?');
        $stmt->execute([$claimId]);
        $claim = $stmt->fetch();

        if ($claim === false) {
            return [false, 'That claim no longer exists.'];
        }
        if (!in_array($claim['status'], ['pending', 'verified'], true)) {
            return [false, 'This claim has already been decided.'];
        }

        if ($decision === 'reject') {
            $upd = $pdo->prepare('UPDATE claims SET status = \'rejected\' WHERE id = ?');
            $upd->execute([$claimId]);
            return [true, 'Claim rejected.'];
        }

        // Approve: item must still be open; everything in one transaction.
        $pdo->beginTransaction();
        try {
            $lockItem = $pdo->prepare(
                'UPDATE items SET status = \'claimed\' WHERE id = ? AND status = \'open\''
            );
            $lockItem->execute([$claim['item_id']]);
            if ($lockItem->rowCount() !== 1) {
                $pdo->rollBack();
                return [false, 'The item is no longer open — another claim was already approved.'];
            }

            $upd = $pdo->prepare('UPDATE claims SET status = \'approved\' WHERE id = ?');
            $upd->execute([$claimId]);

            $others = $pdo->prepare(
                'UPDATE claims SET status = \'rejected\'
                  WHERE item_id = ? AND id <> ? AND status IN (\'pending\', \'verified\')'
            );
            $others->execute([$claim['item_id'], $claimId]);
            $rejected = $others->rowCount();

            $pdo->commit();
        } catch (Throwable) {
            $pdo->rollBack();
            return [false, 'Something went wrong, please try again.'];
        }

        return [true, 'Claim approved. The item is now claimed'
            . ($rejected > 0 ? ' and ' . $rejected . ' other claim' . ($rejected === 1 ? '' : 's')
                . ' auto-rejected.' : '.')];
    }

    /** Claims awaiting a decision (dashboard stat). */
    public static function count_awaiting(): int
    {
        return (int) Database::pdo()->query(
            'SELECT COUNT(*) FROM claims WHERE status IN (\'pending\', \'verified\')'
        )->fetchColumn();
    }
}
