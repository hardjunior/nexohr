<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Gere autenticação segura e Acesso Único (Single Active Session).
 * Um novo login revoga imediatamente qualquer sessão anterior do mesmo user_id.
 */
final class SessionManager
{
    private static ?array $cachedUser = null;

    /** @param array{name:string,ttl_seconds:int,secure_cookie:bool} $config */
    public static function start(array $config): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_name($config['name']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $config['secure_cookie'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function establishSingleSession(PDO $pdo, int $userId): string
    {
        session_regenerate_id(true);
        $newSessionId = session_id();
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $ip = client_ip();
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 255);

        $pdo->beginTransaction();
        try {
            // Revoga todas as sessões anteriores ativas do mesmo utilizador
            $revoke = $pdo->prepare(
                'UPDATE user_sessions SET revoked_at = NOW(), revoke_reason = ? WHERE user_id = ? AND revoked_at IS NULL'
            );
            $revoke->execute(['new_login', $userId]);

            // Regista a nova sessão única
            $insert = $pdo->prepare(
                'INSERT INTO user_sessions (user_id, session_id, token_hash, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$userId, $newSessionId, $tokenHash, $ip, $ua]);

            // Atualiza o ponteiro O(1) na tabela users
            $upd = $pdo->prepare(
                'UPDATE users SET active_session_id = ?, active_session_token_hash = ?, session_last_activity = NOW(), failed_attempts = 0, locked_until = NULL WHERE id = ?'
            );
            $upd->execute([$newSessionId, $tokenHash, $userId]);

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $_SESSION['user_id'] = $userId;
        $_SESSION['session_token'] = $rawToken;
        $_SESSION['last_activity'] = time();
        self::$cachedUser = null;

        return $rawToken;
    }

    /**
     * Valida em cada requisição se a sessão continua sendo a única sessão ativa na BD.
     * Retorna null se válida, ou código de motivo ('unauthenticated', 'session_replaced', 'session_expired', 'inactive').
     */
    public static function validateActiveSession(PDO $pdo, int $ttlSeconds): ?string
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $rawToken = (string) ($_SESSION['session_token'] ?? '');

        if ($userId <= 0 || $rawToken === '') {
            return 'unauthenticated';
        }

        $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
        if ($lastActivity > 0 && (time() - $lastActivity) > $ttlSeconds) {
            self::destroyCurrentSession($pdo, 'expired');
            return 'session_expired';
        }

        $stmt = $pdo->prepare(
            'SELECT u.*, c.name AS company_name, c.subscription_status, c.plan_id, c.trial_ends_at, c.subscription_ends_at,
                    p.name AS plan_name, p.max_employees, p.allow_expenses, p.allow_reports, p.allow_documents
             FROM users u
             LEFT JOIN companies c ON c.id = u.company_id
             LEFT JOIN plans p ON p.id = c.plan_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['is_active'] !== 1) {
            self::destroyLocalOnly();
            return 'inactive';
        }

        $expectedHash = (string) ($user['active_session_token_hash'] ?? '');
        $submittedHash = hash('sha256', $rawToken);

        if (
            $expectedHash === ''
            || !hash_equals($expectedHash, $submittedHash)
            || (string) $user['active_session_id'] !== session_id()
        ) {
            self::destroyLocalOnly();
            return 'session_replaced';
        }

        $_SESSION['last_activity'] = time();
        $pdo->prepare('UPDATE users SET session_last_activity = NOW() WHERE id = ?')->execute([$userId]);
        $pdo->prepare('UPDATE user_sessions SET last_seen_at = NOW() WHERE token_hash = ? AND revoked_at IS NULL')->execute([$submittedHash]);

        self::$cachedUser = $user;
        return null;
    }

    public static function user(): ?array
    {
        return self::$cachedUser;
    }

    public static function setCachedUser(?array $user): void
    {
        self::$cachedUser = $user;
    }

    public static function companyId(): ?int
    {
        $cid = self::$cachedUser['company_id'] ?? null;
        return $cid !== null ? (int) $cid : null;
    }

    public static function destroyCurrentSession(PDO $pdo, string $reason = 'logout'): void
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $rawToken = (string) ($_SESSION['session_token'] ?? '');

        if ($userId > 0 && $rawToken !== '') {
            $tokenHash = hash('sha256', $rawToken);
            $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW(), revoke_reason = ? WHERE token_hash = ? AND revoked_at IS NULL')
                ->execute([$reason, $tokenHash]);
            $pdo->prepare('UPDATE users SET active_session_id = NULL, active_session_token_hash = NULL WHERE id = ? AND active_session_token_hash = ?')
                ->execute([$userId, $tokenHash]);
        }

        self::destroyLocalOnly();
    }

    public static function destroyLocalOnly(): void
    {
        self::$cachedUser = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
