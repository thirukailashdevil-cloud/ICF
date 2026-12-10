<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
$success = '';

// If the database is already ready, continue to administrator setup or login.
try {
    $userCount = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    redirect($userCount > 0 ? 'login.php' : 'install.php');
} catch (Throwable $exception) {
    // Database may not yet exist. The setup action below creates it.
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
            throw new RuntimeException('The database name in config/config.php contains unsupported characters.');
        }

        // Connect to the MySQL server first and create the database if permitted.
        // Managed cloud databases may pre-create DB_NAME without CREATE DATABASE privileges.
        try {
            $serverDsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
            $server = new PDO($serverDsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $ignored) {
            // Proceed to connect directly to DB_NAME below.
        }

        $pdo = db();
        $schemaPath = __DIR__ . '/database/schema.sql';
        $schema = file_get_contents($schemaPath);
        if ($schema === false) {
            throw new RuntimeException('The database/schema.sql file could not be read.');
        }

        // The schema file also contains CREATE DATABASE and USE statements.
        // These are skipped because the selected database has already been created.
        $statements = preg_split('/;\s*(?:\r?\n|$)/', trim($schema)) ?: [];
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement === '' || preg_match('/^(CREATE\s+DATABASE|USE\s+)/i', $statement)) {
                continue;
            }
            $pdo->exec($statement);
        }

        $success = 'Database and tables created successfully. Create the first administrator account next.';
        set_flash('success', $success);
        redirect('install.php');
    } catch (Throwable $exception) {
        $error = 'Database setup could not be completed. Check that MySQL is running, PDO MySQL is enabled, and the database account in config/config.php has permission to create a database. Details: ' . $exception->getMessage();
    }
}

render_header('Database Setup');
?>
<section class="auth-card">
    <h2>Set Up ICF Entry Portal</h2>
    <p class="section-intro">Create the MySQL database and tables required for Staff Entry and the Admin Panel.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="setup-steps">
        <p><strong>Step 1.</strong> Start Apache and MySQL in XAMPP.</p>
        <p><strong>Step 2.</strong> Confirm the database account in <code>config/config.php</code>.</p>
        <p><strong>Step 3.</strong> Click the button below to create the database and tables.</p>
    </div>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-primary btn-block" type="submit">Create Database & Tables</button>
    </form>
    <p class="auth-help">After database setup, the portal will take you to the first Admin account creation page.</p>
</section>
<?php render_footer(); ?>
