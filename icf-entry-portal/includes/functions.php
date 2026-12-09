<?php

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+05:30'");
    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = (string)($_POST['csrf_token'] ?? '');
    $saved = (string)($_SESSION['csrf_token'] ?? '');
    if ($submitted === '' || $saved === '' || !hash_equals($saved, $submitted)) {
        http_response_code(419);
        exit('Your form session has expired. Go back, refresh the page, and try again.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }

    $stmt = db()->prepare('SELECT id, full_name, username, role, is_active FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int)($user['id'] ?? 0)]);
    $freshUser = $stmt->fetch();
    if (!$freshUser || (int)$freshUser['is_active'] !== 1) {
        unset($_SESSION['user']);
        set_flash('error', 'Your account is no longer active. Please sign in again.');
        redirect('login.php');
    }

    $_SESSION['user'] = [
        'id' => (int)$freshUser['id'],
        'full_name' => $freshUser['full_name'],
        'username' => $freshUser['username'],
        'role' => $freshUser['role'],
    ];
}

function require_role(string|array $roles): void
{
    require_login();
    $allowedRoles = is_array($roles) ? $roles : [$roles];
    $currentRole = (string)(current_user()['role'] ?? '');
    if (!in_array($currentRole, $allowedRoles, true)) {
        http_response_code(403);
        $needsStaffLogin = $currentRole === 'admin' && in_array('staff', $allowedRoles, true);
        render_header($needsStaffLogin ? 'Staff Login Required' : 'Access Denied');
        ?>
        <section class="auth-card">
            <h2><?= $needsStaffLogin ? 'Staff Login Required' : 'Access Denied' ?></h2>
            <p class="section-intro">
                <?= $needsStaffLogin
                    ? 'Only staff accounts created under Manage Staff can access the Data Entry Portal. Sign out of the administrator account and log in with a staff username and password.'
                    : 'You do not have permission to access this page.' ?>
            </p>
            <div class="form-stack">
                <?php if ($needsStaffLogin): ?>
                    <form method="post" action="logout.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button class="btn btn-primary btn-block" type="submit">Logout &amp; Sign In as Staff</button>
                    </form>
                    <a class="btn btn-secondary btn-block" href="admin.php">Back to Admin Panel</a>
                <?php else: ?>
                    <a class="btn btn-secondary btn-block" href="staff.php">Back to Data Entry Form</a>
                <?php endif; ?>
            </div>
        </section>
        <?php
        render_footer();
        exit;
    }
}

function render_header(string $pageTitle): void
{
    $user = current_user();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($pageTitle) ?> | ICF Entry Portal</title>
        <link rel="stylesheet" href="assets/styles.css?v=2">
    </head>
    <body>
    <header class="site-header">
        <div class="header-inner">
            <div class="brand-lockup">
                <img class="brand-seal" src="assets/icf-logo.png" alt="Integral Coach Factory emblem">
                <div class="brand-copy">
                    <h1>INTEGRAL COACH FACTORY</h1>
                    <p>CHENNAI · INDIAN RAILWAYS — ENTRY DATA PORTAL</p>
                </div>
            </div>
            <?php if ($user): ?>
                <div class="header-account">
                    <span><?= e($user['full_name']) ?> <small>(<?= e(strtoupper($user['role'])) ?>)</small></span>
                    <form method="post" action="logout.php" class="logout-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="logout-link">Logout</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <main class="page-shell">
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <footer class="site-footer">Integral Coach Factory · Entry Data Portal · <?= date('Y') ?></footer>
    <script src="assets/portal.js?v=1" defer></script>
    </body>
    </html>
    <?php
}

function format_datetime(?string $value): string
{
    if (!$value) {
        return '—';
    }
    return date('d-m-Y, h:i A', strtotime($value));
}
