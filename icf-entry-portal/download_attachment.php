<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(404);
    exit('File not found.');
}
$stmt = db()->prepare('SELECT original_name, stored_name, mime_type, file_size FROM entry_attachments WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$file = $stmt->fetch();
if (!$file || !preg_match('/^[a-f0-9]{40}\.(pdf|jpg|png)$/', $file['stored_name'])) {
    http_response_code(404);
    exit('File not found.');
}
$path = UPLOAD_DIR . DIRECTORY_SEPARATOR . $file['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    exit('The stored file is missing.');
}
$originalName = basename(str_replace('\\', '/', (string)$file['original_name']));
$asciiName = preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName) ?: 'document';
$utf8Name = rawurlencode($originalName);
header('Content-Type: ' . $file['mime_type']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . $asciiName . '"; filename*=UTF-8\'\'' . $utf8Name);
header('Cache-Control: private, no-store, max-age=0');
readfile($path);
exit;
