<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? 'create');

    if ($action === 'remove') {
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$userId || $userId < 1) {
            set_flash('error', 'Invalid staff account selected.');
            redirect('users.php');
        }

        try {
            $findStmt = db()->prepare("SELECT id, username FROM users WHERE id = :id AND role = 'staff' LIMIT 1");
            $findStmt->execute(['id' => $userId]);
            $target = $findStmt->fetch();
            if (!$target) {
                set_flash('error', 'Staff account not found.');
                redirect('users.php');
            }

            $delStmt = db()->prepare("DELETE FROM users WHERE id = :id AND role = 'staff' LIMIT 1");
            $delStmt->execute(['id' => $userId]);
            set_flash('success', 'Staff account "' . $target['username'] . '" removed successfully.');
        } catch (Throwable $exception) {
            set_flash('error', 'Could not remove the staff account.');
        }
        redirect('users.php');
    }

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($fullName === '' || mb_strlen($fullName) > 120) {
        $error = 'Enter a valid staff name.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{4,40}$/', $username)) {
        $error = 'Username must be 4–40 characters and may contain letters, numbers, dot, underscore, or hyphen.';
    } elseif (strlen($password) < 10) {
        $error = 'Use a password with at least 10 characters.';
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO users (full_name, username, password_hash, role) VALUES (:full_name, :username, :password_hash, 'staff')");
            $stmt->execute(['full_name' => $fullName, 'username' => $username, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
            set_flash('success', 'Staff account created successfully.');
            redirect('users.php');
        } catch (Throwable $exception) {
            $error = 'The username already exists or the account could not be created.';
        }
    }
}

$staff = db()->query("SELECT id, full_name, username, is_active, created_at FROM users WHERE role = 'staff' ORDER BY created_at DESC")->fetchAll();
$flash = get_flash();
$openAddModal = $error !== '' || (($_GET['add'] ?? '') === '1');
$postedFullName = $error !== '' ? trim((string)($_POST['full_name'] ?? '')) : '';
$postedUsername = $error !== '' ? trim((string)($_POST['username'] ?? '')) : '';
render_header('Manage Staff');
?>
<div class="content-heading">
    <div><h2>Manage Staff</h2><p class="section-intro">Create and manage login accounts for staff members who enter records.</p></div>
    <div class="heading-actions">
        <a class="btn btn-secondary btn-small" href="admin.php">Back to Admin Panel</a>
        <a class="btn btn-primary btn-small" href="users.php?add=1" id="open-add-staff-btn">+ Add Staff</a>
    </div>
</div>
<?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<section class="table-card staff-list-card">
    <div class="table-heading">
        <div><h3>Staff Accounts</h3><p><?= count($staff) ?> staff account(s)</p></div>
    </div>
    <div class="table-scroll">
        <table class="data-table"><thead><tr><th>Name</th><th>Username</th><th>Status</th><th>Created</th><th>Action</th></tr></thead><tbody>
        <?php if (!$staff): ?><tr><td colspan="5" class="empty-state">No staff accounts created yet.</td></tr>
        <?php else: foreach ($staff as $member): ?>
            <tr>
                <td><?= e($member['full_name']) ?></td>
                <td><?= e($member['username']) ?></td>
                <td><span class="status-pill <?= (int)$member['is_active'] === 1 ? 'status-active' : 'status-inactive' ?>"><?= (int)$member['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                <td><?= e(format_datetime($member['created_at'])) ?></td>
                <td>
                    <form method="post" class="inline-form" data-confirm="Remove staff account <?= e($member['username']) ?>? This cannot be undone.">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="user_id" value="<?= (int)$member['id'] ?>">
                        <button class="table-action-danger" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table>
    </div>
</section>

<div class="modal-backdrop<?= $openAddModal ? ' is-open' : '' ?>" id="add-staff-modal" role="dialog" aria-modal="true" aria-labelledby="add-staff-title"<?= $openAddModal ? '' : ' hidden' ?>>
    <section class="form-card modal-card">
        <div class="modal-header">
            <h3 id="add-staff-title">Create Staff Account</h3>
            <button class="modal-close" type="button" id="close-add-staff-btn" aria-label="Close">&times;</button>
        </div>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="users.php" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="field"><label for="full_name">Name</label><input id="full_name" name="full_name" maxlength="120" required value="<?= e($postedFullName) ?>" placeholder="Enter staff full name"></div>
            <div class="field"><label for="username">Username</label><input id="username" name="username" maxlength="40" required value="<?= e($postedUsername) ?>" placeholder="Create username"></div>
            <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" minlength="10" required placeholder="At least 10 characters"></div>
            <div class="modal-actions">
                <button class="btn btn-secondary btn-small" type="button" id="cancel-add-staff-btn">Cancel</button>
                <button class="btn btn-primary btn-small" type="submit">Create Staff Account</button>
            </div>
        </form>
    </section>
</div>
<?php render_footer(); ?>
