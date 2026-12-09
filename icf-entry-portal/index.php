<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Guide first-time installation instead of sending a new user to a login page.
if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin.php' : 'staff.php');
}

try {
    $userCount = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    redirect($userCount > 0 ? 'login.php' : 'install.php');
} catch (Throwable $exception) {
    redirect('setup.php');
}
