<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Csrf;
use App\Core\Session;

final class Auth
{
    public const MIN_PASSWORD = 10;

    /** bcrypt ignores everything after this many bytes. */
    public const MAX_PASSWORD_BYTES = 72;

    private const SESSION_KEY = 'admin_user';

    /** @var array<string, mixed>|null */
    private ?array $user = null;

    private bool $loaded = false;

    public function __construct(private Db $db, private Session $session, private Csrf $csrf)
    {
    }

    /** @return array<string, mixed>|null the signed-in, still active account */
    public function user(): ?array
    {
        if ($this->loaded) {
            return $this->user;
        }
        $this->loaded = true;
        $stored = $this->session->get(self::SESSION_KEY);
        if (!is_array($stored)) {
            return null;
        }
        $row = $this->db->row(
            'SELECT id, name, email, role, password_hash FROM users WHERE id = ? AND is_active = 1',
            [(int) ($stored['id'] ?? 0)]
        );
        // Changing the password signs out every other device.
        if ($row === null || !hash_equals(self::stamp((string) $row['password_hash']), (string) ($stored['stamp'] ?? ''))) {
            $this->session->remove(self::SESSION_KEY);

            return null;
        }
        unset($row['password_hash']);

        return $this->user = $row;
    }

    public function isAdmin(): bool
    {
        return ($this->user()['role'] ?? '') === 'admin';
    }

    public function attempt(string $email, string $password): bool
    {
        $row = $this->db->row('SELECT id, password_hash, is_active FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
        if ($row === null) {
            self::hash($password); // Takes as long as a real check, so timing does not reveal which emails exist.

            return false;
        }
        if (!password_verify($password, (string) $row['password_hash']) || (int) $row['is_active'] !== 1) {
            return false;
        }
        if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
            $this->db->update('users', (int) $row['id'], ['password_hash' => self::hash($password)]);
        }
        $this->db->run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [(int) $row['id']]);
        $this->signIn((int) $row['id']);

        return true;
    }

    public function signIn(int $userId): void
    {
        $hash = (string) $this->db->value('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        $this->session->regenerate();
        $this->csrf->regenerate();
        $this->session->set(self::SESSION_KEY, ['id' => $userId, 'stamp' => self::stamp($hash)]);
        $this->loaded = false;
        $this->user = null;
    }

    public function signOut(): void
    {
        $this->session->remove(self::SESSION_KEY);
        $this->session->regenerate();
        $this->csrf->regenerate();
        $this->loaded = false;
        $this->user = null;
    }

    public function needsSetup(): bool
    {
        return $this->db->value('SELECT 1 FROM users LIMIT 1') === null;
    }

    /** Creates the first administrator only while no account exists; safe against two requests at once. */
    public function createFirstAdmin(string $name, string $email, string $password): bool
    {
        $created = $this->db->run(
            "INSERT INTO users (name, email, password_hash, role)
             SELECT ?, ?, ?, 'admin' FROM (SELECT 1) AS one
             WHERE NOT EXISTS (SELECT 1 FROM (SELECT id FROM users) AS existing)",
            [$name, mb_strtolower($email), self::hash($password)]
        );
        if ($created !== 1) {
            return false;
        }
        $this->signIn((int) $this->db->value('SELECT id FROM users ORDER BY id LIMIT 1'));

        return true;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function passwordProblem(string $password): ?string
    {
        if (mb_strlen($password) < self::MIN_PASSWORD) {
            return 'كلمة المرور يجب ألا تقل عن ' . self::MIN_PASSWORD . ' أحرف.';
        }
        if (strlen($password) > self::MAX_PASSWORD_BYTES) {
            return 'كلمة المرور طويلة جدًا.';
        }

        return null;
    }

    private static function stamp(string $hash): string
    {
        return hash('sha256', $hash);
    }
}
