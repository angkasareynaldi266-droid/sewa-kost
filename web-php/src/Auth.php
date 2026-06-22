<?php
declare(strict_types=1);

/**
 * Autentikasi & otorisasi berbasis session.
 * Password di-hash bcrypt; query pakai prepared statements.
 */
final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    /** Wajib login, kalau tidak diarahkan ke halaman login. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            set_flash('error', 'Silakan login terlebih dahulu.');
            redirect('login');
        }
    }

    /** Wajib role tertentu (mis. resepsionis). */
    public static function requireRole(string $role): void
    {
        self::requireLogin();
        if (self::role() !== $role) {
            http_response_code(403);
            set_flash('error', 'Anda tidak punya akses ke halaman tersebut.');
            redirect('home');
        }
    }

    /** Coba login. Return true bila berhasil. */
    public static function attempt(string $email, string $password): bool
    {
        $stmt = Database::conn()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if ($u && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'   => (int) $u['id'],
                'nama' => $u['nama'],
                'email' => $u['email'],
                'role' => $u['role'],
            ];
            return true;
        }
        return false;
    }

    /** Daftar penyewa baru. Return id user. */
    public static function register(string $nama, string $email, string $password): int
    {
        $pdo = Database::conn();
        $stmt = $pdo->prepare(
            "INSERT INTO users (nama, email, password_hash, role) VALUES (?, ?, ?, 'penyewa')"
        );
        $stmt->execute([$nama, $email, password_hash($password, PASSWORD_BCRYPT)]);
        return (int) $pdo->lastInsertId();
    }

    public static function emailExists(string $email): bool
    {
        $stmt = Database::conn()->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return (bool) $stmt->fetchColumn();
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
