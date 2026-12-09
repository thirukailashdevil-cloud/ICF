<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(404);
    exit('Entry not found.');
}
$stmt = db()->prepare("SELECT e.*, COALESCE(u.full_name, 'Removed Staff') AS staff_name, u.username AS staff_username FROM entries e LEFT JOIN users u ON u.id = e.created_by WHERE e.id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$entry = $stmt->fetch();
if (!$entry) {
    http_response_code(404);
    exit('Entry not found.');
}
$filesStmt = db()->prepare('SELECT id, document_type, original_name, mime_type, file_size, uploaded_at FROM entry_attachments WHERE entry_id = :entry_id ORDER BY id');
$filesStmt->execute(['entry_id' => $id]);
$attachments = $filesStmt->fetchAll();
$labels = ['aadhaar' => 'Aadhaar Card', 'pan' => 'PAN Card', 'ration_card' => 'Ration Card', 'driving_licence' => 'Driving Licence', 'employee_id' => 'Employee ID', 'other' => 'Other Document'];
render_header('Entry Details');
?>
<div class="content-heading">
    <div><h2>Entry Details</h2><p class="section-intro">Reference No: <strong><?= e($entry['entry_code']) ?></strong></p></div>
    <div class="heading-actions">
        <a class="btn btn-secondary btn-small" href="admin.php">Back to Records</a>
        <form method="post" action="delete_entry.php" class="inline-form" data-confirm="Delete record <?= e($entry['entry_code']) ?>? This cannot be undone.">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="single">
            <input type="hidden" name="entry_id" value="<?= (int)$entry['id'] ?>">
            <button class="btn btn-danger btn-small" type="submit">Delete Record</button>
        </form>
    </div>
</div>
<section class="detail-card">
    <div class="detail-grid">
        <div class="detail-item"><span>Name</span><strong><?= e($entry['visitor_name']) ?></strong></div>
        <div class="detail-item"><span>Phone No</span><strong><?= e($entry['phone_number']) ?></strong></div>
        <div class="detail-item"><span>To Where</span><strong><?= e($entry['destination_unit']) ?></strong></div>
        <div class="detail-item"><span>Place</span><strong><?= e($entry['place']) ?></strong></div>
        <div class="detail-item detail-full"><span>Purpose of Visit</span><strong><?= nl2br(e($entry['purpose_of_visit'])) ?></strong></div>
        <div class="detail-item detail-full"><span>Other Details</span><strong><?= $entry['other_details'] ? nl2br(e($entry['other_details'])) : '—' ?></strong></div>
        <div class="detail-item"><span>Entry Date</span><strong><?= e(format_datetime($entry['created_at'])) ?></strong></div>
        <div class="detail-item"><span>Entered By</span><strong><?= e($entry['staff_name']) ?><?= $entry['staff_username'] ? ' (' . e($entry['staff_username']) . ')' : '' ?></strong></div>
    </div>
    <div class="section-divider"></div>
    <div class="subsection-heading"><div><h3>Attachments</h3><p>Only administrators can download the uploaded documents.</p></div></div>
    <?php if (!$attachments): ?>
        <p class="muted-note">No documents were uploaded for this entry.</p>
    <?php else: ?>
        <div class="attachment-list">
            <?php foreach ($attachments as $attachment): ?>
                <div class="attachment-row">
                    <div><strong><?= e($labels[$attachment['document_type']] ?? 'Document') ?></strong><span><?= e($attachment['original_name']) ?> · <?= number_format((int)$attachment['file_size'] / 1024, 1) ?> KB</span></div>
                    <a class="btn btn-secondary btn-small" href="download_attachment.php?id=<?= (int)$attachment['id'] ?>">Download</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
