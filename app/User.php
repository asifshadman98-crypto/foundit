<?php

declare(strict_types=1);

/**
 * User model — all user table access lives here (prepared statements only).
 */
final class User
{
    /** Public columns for a signed-in user (no password hash). */
    private const PUBLIC_COLUMNS = 'id, name, email, role, theme, created_at';

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT ' . self::PUBLIC_COLUMNS . ' FROM users WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** Includes password_hash — used only by the login flow. */
    public static function find_by_email(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** Hash of the stored password — used when changing passwords. */
    public static function password_hash_for(int $id): ?string
    {
        $stmt = Database::pdo()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row['password_hash'];
    }

    /**
     * Create an account. Returns the new user id.
     * Throws RuntimeException on duplicate email (caller shows a friendly message).
     */
    public static function create(string $name, string $email, string $password): int
    {
        $pdo = Database::pdo();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
            );
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            return (int) $pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('That email is already registered. Try logging in instead.');
            }
            throw new RuntimeException('Could not create the account right now.');
        }
    }

    /**
     * Update name/email from the profile page.
     * Throws RuntimeException if the new email is taken by someone else.
     */
    public static function update_profile(int $id, string $name, string $email): void
    {
        $pdo = Database::pdo();
        try {
            $stmt = $pdo->prepare(
                'UPDATE users SET name = ?, email = ? WHERE id = ?'
            );
            $stmt->execute([$name, $email, $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('That email is already used by another account.');
            }
            throw new RuntimeException('Could not save your profile right now.');
        }
    }

    /**
     * Change password after verifying the current one.
     * Returns [ok, message].
     */
    public static function change_password(int $id, string $current, string $new): array
    {
        $hash = self::password_hash_for($id);
        if ($hash === null || !password_verify($current, $hash)) {
            return [false, 'Your current password is not correct.'];
        }
        $stmt = Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $id]);
        return [true, 'Password updated.'];
    }

    /** Persist the light/dark preference. */
    public static function set_theme(int $id, string $theme): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET theme = ? WHERE id = ?');
        $stmt->execute([$theme, $id]);
    }

    /** Total account count — admin dashboard stat. */
    public static function count_all(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
