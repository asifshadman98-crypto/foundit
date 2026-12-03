<?php

declare(strict_types=1);

/**
 * Category model — lookup list + admin CRUD (name must stay unique;
 * categories still used by items cannot be deleted).
 */
final class Category
{
    public static function all(): array
    {
        $stmt = Database::pdo()->query(
            'SELECT c.id, c.name, COUNT(i.id) AS item_count
               FROM categories c
               LEFT JOIN items i ON i.category_id = c.id
              GROUP BY c.id, c.name
              ORDER BY c.name'
        );
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT id, name FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function create(string $name): void
    {
        try {
            $stmt = Database::pdo()->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('That category already exists.');
            }
            throw new RuntimeException('Could not create the category right now.');
        }
    }

    public static function rename(int $id, string $name): void
    {
        try {
            $stmt = Database::pdo()->prepare('UPDATE categories SET name = ? WHERE id = ?');
            $stmt->execute([$name, $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('That category name is already taken.');
            }
            throw new RuntimeException('Could not rename the category right now.');
        }
    }

    /** Returns [ok, message] — deletion is blocked while items reference it. */
    public static function delete(int $id): array
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM items WHERE category_id = ?');
        $stmt->execute([$id]);
        $inUse = (int) $stmt->fetchColumn();
        if ($inUse > 0) {
            return [false, 'This category still has ' . $inUse . ' item'
                . ($inUse === 1 ? '' : 's') . ' and cannot be deleted. Move those items first.'];
        }
        $stmt = Database::pdo()->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return [true, 'Category deleted.'];
    }
}
