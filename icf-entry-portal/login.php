<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin.php' : 'staff.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    try {
        $stmt = db()->prepare('SELECT id, full_name, username, password_hash, role, is_active FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'full_name' => $user['full_name'],
                'username' => $user['username'],
                'role' => $user['role'],
            ];
            redirect($user['role'] === 'admin' ? 'admin.php' : 'staff.php');
        }
        $error = 'Invalid username or password, or this account is inactive.';
    } catch (Throwable $exception) {
        $error = 'Unable to connect to the database. Check config/config.php and import database/schema.sql.';
    }
}

$flash = get_flash();
render_header('Staff and Admin Login');
?>
<section class="auth-card">
    <h2>Portal Login</h2>
    <p class="section-intro">Sign in with your staff or administrator account.</p>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" maxlength="40" required autocomplete="username" placeholder="Enter username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter password">
        </div>
        <button class="btn btn-primary btn-block" type="submit">Login</button>
    </form>
    <p class="auth-help">First-time setup? Import the database and open <strong>install.php</strong> to create the first administrator.</p>
</section>
<?php render_footer(); ?>
