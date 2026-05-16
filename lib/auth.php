<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

db_ensure_users_approval_schema();

function auth_start_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function current_user(): ?array
{
    auth_start_session();
    if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }
    return $_SESSION['user'];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /pegi/login.php');
        exit;
    }
}

function require_role(string $role): void
{
    require_login();
    $user = current_user();
    if (($user['role'] ?? null) !== $role) {
        http_response_code(403);
        echo '403 Forbidden';
        exit;
    }
}

function login_user_by_id(int $userId): void
{
    $stmt = db()->prepare('SELECT id, name, email, role, status FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user) {
        throw new RuntimeException('User not found');
    }
    if ((string)($user['status'] ?? 'active') !== 'active') {
        throw new RuntimeException('User not active');
    }
    auth_start_session();
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
}

function logout_user(): void
{
    auth_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'] ?? '/', $params['domain'] ?? '', (bool)($params['secure'] ?? false), (bool)($params['httponly'] ?? true));
    }
    session_destroy();
}
