<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');

$q = trim((string)($_GET['q'] ?? ''));
$unit = (string)($_GET['unit'] ?? '');
$fromDate = (string)($_GET['from'] ?? '');
$toDate = (string)($_GET['to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(e.entry_code LIKE :q1 OR e.visitor_name LIKE :q2 OR e.phone_number LIKE :q3 OR e.place LIKE :q4 OR e.purpose_of_visit LIKE :q5 OR e.other_details LIKE :q6)';
    $like = '%' . $q . '%';
    $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like, 'q6' => $like];
}
if (in_array($unit, ['LHB', 'SHL', 'FUR'], true)) {
    $where[] = 'e.destination_unit = :unit';
    $params['unit'] = $unit;
} else {
    $unit = '';
}
if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $where[] = 'DATE(e.created_at) >= :from_date';
    $params['from_date'] = $fromDate;
} else {
    $fromDate = '';
}
if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $where[] = 'DATE(e.created_at) <= :to_date';
    $params['to_date'] = $toDate;
} else {
    $toDate = '';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$pdo = db();
$totalEntries = (int)$pdo->query('SELECT COUNT(*) FROM entries')->fetchColumn();
$todayEntries = (int)$pdo->query('SELECT COUNT(*) FROM entries WHERE DATE(created_at) = CURDATE()')->fetchColumn();
$totalStaff = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff' AND is_active = 1")->fetchColumn();
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM entries e $whereSql");
$countStmt->execute($params);
$filteredCount = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($filteredCount / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$listStmt = $pdo->prepare("SELECT e.id, e.entry_code, e.visitor_name, e.phone_number, e.destination_unit, e.place, e.purpose_of_visit, e.other_details, e.created_at, COALESCE(u.full_name, 'Removed Staff') AS staff_name, (SELECT COUNT(*) FROM entry_attachments a WHERE a.entry_id = e.id) AS attachment_count FROM entries e LEFT JOIN users u ON u.id = e.created_by $whereSql ORDER BY e.created_at DESC LIMIT :limit_rows OFFSET :offset_rows");
foreach ($params as $key => $value) {
    $listStmt->bindValue(':' . $key, $value);
}
$listStmt->bindValue(':limit_rows', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset_rows', $offset, PDO::PARAM_INT);
$listStmt->execute();
$entries = $listStmt->fetchAll();
$flash = get_flash();

render_header('Admin Panel');
?>
<div class="content-heading">
    <div>
        <h2>Admin Panel</h2>
        <p class="section-intro">View and manage the entry records submitted by staff.</p>
    </div>
    <div class="heading-actions"><a class="btn btn-primary btn-small" href="users.php">Manage Staff</a></div>
</div>
<?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<div class="stat-grid">
    <div class="stat-card"><span>Total Entries</span><strong><?= number_format($totalEntries) ?></strong></div>
    <div class="stat-card"><span>Today's Entries</span><strong><?= number_format($todayEntries) ?></strong></div>
    <div class="stat-card"><span>Active Staff</span><strong><?= number_format($totalStaff) ?></strong></div>
</div>
<section class="table-card">
    <div class="table-heading">
        <div><h3>Entry Records</h3><p><?= number_format($filteredCount) ?> record(s) found</p></div>
        <?php if ($totalEntries > 0): ?>
            <form method="post" action="delete_entry.php" class="inline-form" data-confirm="Delete ALL <?= (int)$totalEntries ?> record(s) and their uploaded attachments? This action cannot be undone.">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="all">
                <button class="btn btn-danger btn-small" type="submit">Delete All Records</button>
            </form>
        <?php endif; ?>
    </div>
    <form method="get" class="filter-bar">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, phone, place or entry no.">
        <select name="unit">
            <option value="">All Units (LHB / SHL / FUR)</option>
            <?php foreach (['LHB', 'SHL', 'FUR'] as $option): ?><option value="<?= $option ?>" <?= $unit === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?>
        </select>
        <input type="date" name="from" value="<?= e($fromDate) ?>" aria-label="From date">
        <input type="date" name="to" value="<?= e($toDate) ?>" aria-label="To date">
        <button class="btn btn-primary btn-small" type="submit">Search</button>
        <a class="btn btn-secondary btn-small" href="admin.php">Reset</a>
    </form>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Entry No</th><th>Name</th><th>Phone No</th><th>To Where</th><th>Place</th><th>Purpose of Visit</th><th>Other Details</th><th>Attachments</th><th>Entry Date</th><th>Entered By</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$entries): ?>
                <tr><td colspan="11" class="empty-state">No records found for the selected filters.</td></tr>
            <?php else: foreach ($entries as $entry): ?>
                <tr>
                    <td class="code-cell"><?= e($entry['entry_code']) ?></td>
                    <td><?= e($entry['visitor_name']) ?></td>
                    <td><?= e($entry['phone_number']) ?></td>
                    <td><span class="unit-pill"><?= e($entry['destination_unit']) ?></span></td>
                    <td><?= e($entry['place']) ?></td>
                    <td class="purpose-cell"><?= e($entry['purpose_of_visit']) ?></td>
                    <td class="other-details-cell"><?= $entry['other_details'] !== null && $entry['other_details'] !== '' ? e($entry['other_details']) : '—' ?></td>
                    <td><span class="docs-pill"><?= (int)$entry['attachment_count'] ?> file(s)</span></td>
                    <td><?= e(format_datetime($entry['created_at'])) ?></td>
                    <td><?= e($entry['staff_name']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a class="table-action" href="entry_view.php?id=<?= (int)$entry['id'] ?>">View</a>
                            <form method="post" action="delete_entry.php" class="inline-form" data-confirm="Delete record <?= e($entry['entry_code']) ?>? This cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="single">
                                <input type="hidden" name="entry_id" value="<?= (int)$entry['id'] ?>">
                                <input type="hidden" name="q" value="<?= e($q) ?>">
                                <input type="hidden" name="unit" value="<?= e($unit) ?>">
                                <input type="hidden" name="from" value="<?= e($fromDate) ?>">
                                <input type="hidden" name="to" value="<?= e($toDate) ?>">
                                <input type="hidden" name="page" value="<?= (int)$page ?>">
                                <button class="table-action-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
            <div>
                <?php if ($page > 1): ?><a class="btn btn-secondary btn-small" href="?<?= e(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>">Previous</a><?php endif; ?>
                <?php if ($page < $totalPages): ?><a class="btn btn-secondary btn-small" href="?<?= e(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>">Next</a><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
