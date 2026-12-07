<?php
/** Login sessions, role checks and CSRF protection. */

function current_user(): ?array
{
    static $cache = [];
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = row('SELECT * FROM users WHERE id = ? AND is_active = 1', [$id]);
    }
    return $cache[$id];
}

function attempt_login(string $email, string $password): ?string
{
    $user = row('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return 'Invalid email or password.';
    }
    if (!$user['is_active']) {
        return 'This account has been deactivated. Please contact the hostel office.';
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    return null;
}

function logout(): void
{
    $_SESSION = [];
    session_destroy();
}

/** Stop the page unless a user with one of these roles is signed in. */
function require_role(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please sign in first.');
        redirect('login.php');
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('<h1>403 Forbidden</h1><p>You do not have access to this page.</p>');
    }
    return $user;
}

function home_for(array $user): string
{
    return match ($user['role']) {
        'student' => 'student/dashboard.php',
        'warden'  => 'warden/dashboard.php',
        default   => 'admin/reports.php',
    };
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form token. Please go back, reload the page and try again.');
    }
}
