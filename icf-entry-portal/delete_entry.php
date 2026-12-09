<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin.php');
}
verify_csrf();

/**
 * Remove stored attachment files from private storage after DB commit.
 *
 * @param list<string> $storedNames
 */
function remove_attachment_files(array $storedNames): void
{
    foreach ($storedNames as $storedName) {
        if (!preg_match('/^[a-f0-9]{40}\.(pdf|jpg|png)$/', $storedName)) {
            continue;
        }
        $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedName;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function admin_return_url(): string
{
    $allowed = ['q', 'unit', 'from', 'to', 'page'];
    $params = [];
    foreach ($allowed as $key) {
        $value = trim((string)($_POST[$key] ?? ''));
        if ($value !== '') {
            $params[$key] = $value;
        }
    }
    return $params ? 'admin.php?' . http_build_query($params) : 'admin.php';
}

$action = (string)($_POST['action'] ?? '');
$pdo = db();

if ($action === 'all') {
    try {
        $storedNames = $pdo->query('SELECT stored_name FROM entry_attachments')->fetchAll(PDO::FETCH_COLUMN);
        $pdo->beginTransaction();
        $pdo->exec('DELETE FROM entry_attachments');
        $deletedCount = (int)$pdo->exec('DELETE FROM entries');
        $pdo->commit();

        remove_attachment_files($storedNames);
        if ($deletedCount > 0) {
            set_flash('success', 'All ' . $deletedCount . ' record(s) and their attachments were deleted.');
        } else {
            set_flash('error', 'There are no records to delete.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Could not delete all records. Please try again.');
    }
    redirect('admin.php');
}

if ($action === 'single') {
    $entryId = filter_var($_POST['entry_id'] ?? null, FILTER_VALIDATE_INT);
    $returnUrl = admin_return_url();
    if (!$entryId || $entryId < 1) {
        set_flash('error', 'Invalid record selected.');
        redirect($returnUrl);
    }

    try {
        $entryStmt = $pdo->prepare('SELECT id, entry_code FROM entries WHERE id = :id LIMIT 1');
        $entryStmt->execute(['id' => $entryId]);
        $entry = $entryStmt->fetch();
        if (!$entry) {
            set_flash('error', 'Record not found or already deleted.');
            redirect($returnUrl);
        }

        $filesStmt = $pdo->prepare('SELECT stored_name FROM entry_attachments WHERE entry_id = :id');
        $filesStmt->execute(['id' => $entryId]);
        $storedNames = $filesStmt->fetchAll(PDO::FETCH_COLUMN);

        $pdo->beginTransaction();
        $delAttachments = $pdo->prepare('DELETE FROM entry_attachments WHERE entry_id = :id');
        $delAttachments->execute(['id' => $entryId]);
        $delEntry = $pdo->prepare('DELETE FROM entries WHERE id = :id LIMIT 1');
        $delEntry->execute(['id' => $entryId]);
        $pdo->commit();

        remove_attachment_files($storedNames);
        set_flash('success', 'Record ' . $entry['entry_code'] . ' deleted successfully.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Could not delete the selected record. Please try again.');
    }
    redirect($returnUrl);
}

set_flash('error', 'Invalid delete action.');
redirect('admin.php');
