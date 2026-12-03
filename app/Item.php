<?php

declare(strict_types=1);

/**
 * Item model — lost reports and found posts: search, latest, CRUD,
 * possible matches and the statistics used by the admin dashboard.
 */
final class Item
{
    /** Joined columns shared by most reads. */
    private const SELECT = '
        SELECT i.id, i.user_id, i.category_id, i.type, i.title, i.description,
               i.photo, i.location, i.item_date, i.status, i.handed_over_at,
               i.proof_question, i.proof_answer, i.created_at,
               c.name AS category_name, u.name AS owner_name, u.email AS owner_email
          FROM items i
          JOIN categories c ON c.id = i.category_id
          JOIN users u      ON u.id = i.user_id';

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE i.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Filtered + paginated listing for browse.php.
     * $q matches title/description; $type is '' | lost | found.
     * Returns [rows, totalCount].
     */
    public static function search(string $q, int $categoryId, string $type, int $page, int $perPage): array
    {
        $where  = [];
        $params = [];

        if ($q !== '') {
            $where[]  = '(i.title LIKE ? OR i.description LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($categoryId > 0) {
            $where[]  = 'i.category_id = ?';
            $params[] = $categoryId;
        }
        if ($type === 'lost' || $type === 'found') {
            $where[]  = 'i.type = ?';
            $params[] = $type;
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $countStmt = Database::pdo()->prepare('SELECT COUNT(*) FROM items i' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset    = max(0, ($page - 1) * $perPage);
        $listStmt  = Database::pdo()->prepare(
            self::SELECT . $whereSql . ' ORDER BY i.created_at DESC, i.id DESC LIMIT ' . (int) $perPage
            . ' OFFSET ' . (int) $offset
        );
        $listStmt->execute($params);
        $rows = $listStmt->fetchAll();

        return [$rows, $total];
    }

    /** Latest posts of one type for the home page. */
    public static function latest(string $type, int $limit): array
    {
        $stmt = Database::pdo()->prepare(
            self::SELECT . ' WHERE i.type = ? ORDER BY i.created_at DESC, i.id DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$type]);
        return $stmt->fetchAll();
    }

    /** The signed-in user's own posts with claim counts. */
    public static function mine(int $userId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT i.id, i.type, i.title, i.location, i.item_date, i.status, i.photo, i.created_at,
                    c.name AS category_name,
                    (SELECT COUNT(*) FROM claims cl WHERE cl.item_id = i.id) AS claim_count
               FROM items i
               JOIN categories c ON c.id = i.category_id
              WHERE i.user_id = ?
              ORDER BY i.created_at DESC, i.id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** All items for a single user (used by admin CSV export). */
    public static function all_for_export(): array
    {
        return Database::pdo()->query(
            'SELECT i.id, i.type, i.title, c.name AS category_name, i.location, i.item_date,
                    i.status, u.name AS owner_name
               FROM items i
               JOIN categories c ON c.id = i.category_id
               JOIN users u      ON u.id = i.user_id
              ORDER BY i.id'
        )->fetchAll();
    }

    /** Create a post; returns the new id. */
    public static function create(array $d): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO items (user_id, category_id, type, title, description, photo, location,
                                item_date, status, proof_question, proof_answer)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'open\', ?, ?)'
        );
        $stmt->execute([
            $d['user_id'], $d['category_id'], $d['type'], $d['title'], $d['description'],
            $d['photo'], $d['location'], $d['item_date'],
            $d['type'] === 'found' ? $d['proof_question'] : null,
            $d['type'] === 'found' ? $d['proof_answer'] : null,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** Update a post; a null photo keeps the existing file. */
    public static function update(int $id, array $d): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE items SET category_id = ?, type = ?, title = ?, description = ?,
                    photo = COALESCE(?, photo), location = ?, item_date = ?,
                    proof_question = ?, proof_answer = ?
              WHERE id = ?'
        );
        $stmt->execute([
            $d['category_id'], $d['type'], $d['title'], $d['description'],
            $d['photo'], $d['location'], $d['item_date'],
            $d['type'] === 'found' ? $d['proof_question'] : null,
            $d['type'] === 'found' ? $d['proof_answer'] : null,
            $id,
        ]);
    }

    /** "Possible matches": open found items in the same category sharing keywords. */
    public static function possible_matches(array $item, int $limit = 5): array
    {
        $words = preg_split('/[^A-Za-z0-9]+/u', strtolower($item['title'] . ' ' . $item['description'])) ?: [];
        $words = array_values(array_unique(array_filter(
            $words,
            static fn (string $w): bool => strlen($w) >= 3 && !is_numeric($w)
        )));
        $words = array_slice($words, 0, 4);
        if ($words === []) {
            return [];
        }

        $groups = [];
        $params = [(int) $item['id'], (int) $item['category_id']];
        foreach ($words as $w) {
            $groups[] = '(i.title LIKE ? OR i.description LIKE ?)';
            $params[] = '%' . $w . '%';
            $params[] = '%' . $w . '%';
        }

        $sql = self::SELECT
            . ' WHERE i.id <> ? AND i.category_id = ? AND i.type = \'found\' AND i.status = \'open\''
            . ' AND (' . implode(' OR ', $groups) . ')'
            . ' ORDER BY i.created_at DESC LIMIT ' . (int) $limit;

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------
    // Statistics for the admin dashboard
    // ------------------------------------------------------------------

    public static function count_by_status(string $status): int
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM items WHERE status = ?');
        $stmt->execute([$status]);
        return (int) $stmt->fetchColumn();
    }

    /** Items per category — bar chart data. */
    public static function items_per_category(): array
    {
        $stmt = Database::pdo()->query(
            'SELECT c.name, COUNT(i.id) AS total
               FROM categories c
               LEFT JOIN items i ON i.category_id = c.id
              GROUP BY c.id, c.name
              ORDER BY c.name'
        );
        return $stmt->fetchAll();
    }

    /** Posts per day for the last N days — line chart data (gaps filled). */
    public static function posts_last_days(int $days): array
    {
        $since = date('Y-m-d', strtotime('-' . max(0, $days - 1) . ' day'));
        $stmt  = Database::pdo()->prepare(
            'SELECT substr(created_at, 1, 10) AS d, COUNT(*) AS total
               FROM items
              WHERE substr(created_at, 1, 10) >= ?
              GROUP BY substr(created_at, 1, 10)'
        );
        $stmt->execute([$since]);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['d']] = (int) $row['total'];
        }

        $labels = [];
        $totals = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day      = date('Y-m-d', strtotime("-$i day"));
            $labels[] = date('M j', strtotime($day));
            $totals[] = $counts[$day] ?? 0;
        }
        return ['labels' => $labels, 'totals' => $totals];
    }

    /** Hand-over queue: items waiting for the admin's physical confirmation. */
    public static function handover_queue(): array
    {
        return Database::pdo()->query(
            'SELECT i.id, i.title, i.location, i.photo, i.type, i.created_at,
                    c.name AS category_name, u.name AS owner_name,
                    cl.claimant_id, cu.name AS claimant_name
               FROM items i
               JOIN categories c ON c.id = i.category_id
               JOIN users u      ON u.id = i.user_id
               LEFT JOIN claims cl ON cl.item_id = i.id AND cl.status = \'approved\'
               LEFT JOIN users cu  ON cu.id = cl.claimant_id
              WHERE i.status = \'claimed\'
              ORDER BY i.created_at'
        )->fetchAll();
    }

    public static function handovers_this_month(): int
    {
        $monthStart = date('Y-m-01');
        $stmt       = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM items
              WHERE status = 'handed_over'
                AND handed_over_at >= ?"
        );
        $stmt->execute([$monthStart]);
        return (int) $stmt->fetchColumn();
    }

    public static function count_all(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM items')->fetchColumn();
    }
}
