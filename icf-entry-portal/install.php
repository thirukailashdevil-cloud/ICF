<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
$alreadyInstalled = false;
try {
    $alreadyInstalled = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
} catch (Throwable $exception) {
    $error = 'Database connection failed. Import database/schema.sql and verify config/config.php before continuing.';
}

if ($alreadyInstalled) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    verify_csrf();
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) > 120) {
        $error = 'Enter a valid administrator name.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{4,40}$/', $username)) {
        $error = 'Username must be 4–40 characters and may contain letters, numbers, dot, underscore, or hyphen.';
    } elseif (strlen($password) < 10) {
        $error = 'Use a password with at least 10 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The passwords do not match.';
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO users (full_name, username, password_hash, role) VALUES (:full_name, :username, :password_hash, 'admin')");
            $stmt->execute([
                'full_name' => $fullName,
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            set_flash('success', 'Administrator account created. Please log in.');
            redirect('login.php');
        } catch (Throwable $exception) {
            $error = 'Unable to create the administrator. Check whether the username already exists.';
        }
    }
}

$flash = get_flash();
render_header('Initial Setup');
?>
<section class="auth-card">
    <h2>Initial Administrator Setup</h2>
    <p class="section-intro">Create the first administrator account for the ICF Entry Portal.</p>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="full_name">Administrator Name</label><input id="full_name" name="full_name" maxlength="120" required placeholder="Enter full name"></div>
        <div class="field"><label for="username">Username</label><input id="username" name="username" maxlength="40" required placeholder="Create username"></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" minlength="10" required placeholder="At least 10 characters"></div>
        <div class="field"><label for="confirm_password">Confirm Password</label><input id="confirm_password" name="confirm_password" type="password" minlength="10" required placeholder="Re-enter password"></div>
        <button class="btn btn-primary btn-block" type="submit">Create Administrator</button>
    </form>
</section>
<?php render_footer(); ?>
