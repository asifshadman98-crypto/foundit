<?php

declare(strict_types=1);

/**
 * Auth — session state plus the login/logout flows.
 *
 * Includes the failed-login lockout rule: after 5 failed attempts for the
 * same email+IP within 15 minutes, further attempts are refused until the
 * window clears. Every failure is recorded in the login_attempts table.
 */
final class Auth
{
    public const MAX_ATTEMPTS  = 5;
    public const LOCK_MINUTES  = 15;

    /** Sign the user into the session (fresh session id every login). */
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
    }

    /** Destroy the session completely. */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => $p['secure'] ?? false,
                'httponly' => $p['httponly'] ?? true,
                'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }

    /**
     * Try to log in with email + password.
     * Returns [ok, message, user|null].
     */
    public static function attempt(string $email, string $password): array
    {
        $ip = client_ip();

        if (self::is_locked_out($email, $ip)) {
            return [false, 'Too many failed logins. Please wait ' . self::LOCK_MINUTES . ' minutes and try again.', null];
        }

        $user = User::find_by_email($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            self::record_failure($email, $ip);
            $remaining = self::MAX_ATTEMPTS - self::recent_failure_count($email, $ip);
            $hint = $remaining > 0 && $remaining <= 2
                ? ' (' . $remaining . ' attempt' . ($remaining === 1 ? '' : 's') . ' left before a short lock)'
                : '';
            return [false, 'Invalid email or password.' . $hint, null];
        }

        self::clear_failures($email, $ip);
        self::login($user);
        return [true, 'Welcome back, ' . $user['name'] . '!', $user];
    }

    /** Failed attempts for this email+IP inside the lockout window. */
    private static function recent_failure_count(string $email, string $ip): int
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM login_attempts
              WHERE email = ? AND ip = ?
                AND attempted_at > datetime('now', 'localtime', '-" . self::LOCK_MINUTES . " minutes')"
        );
        $stmt->execute([$email, $ip]);
        return (int) $stmt->fetchColumn();
    }

    public static function is_locked_out(string $email, string $ip): bool
    {
        return self::recent_failure_count($email, $ip) >= self::MAX_ATTEMPTS;
    }

    private static function record_failure(string $email, string $ip): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO login_attempts (email, ip) VALUES (?, ?)'
        );
        $stmt->execute([$email, $ip]);
    }

    private static function clear_failures(string $email, string $ip): void
    {
        $stmt = Database::pdo()->prepare(
            'DELETE FROM login_attempts WHERE email = ? AND ip = ?'
        );
        $stmt->execute([$email, $ip]);
    }
}
