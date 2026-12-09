<?php
/**
 * ICF Entry Portal configuration.
 * Update these database values to match your local/server MySQL account.
 */

define('APP_NAME', 'Integral Coach Factory');

// Keep portal dates and timestamps aligned with the Chennai office timezone.
date_default_timezone_set('Asia/Kolkata');
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'icf_entry_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

// Keep this folder blocked from direct browser access. Files are served only
// through download_attachment.php after an administrator has logged in.
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private_uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB per document
