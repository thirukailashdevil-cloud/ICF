<?php
/**
 * ICF Entry Portal configuration.
 * Update these database values to match your local/server MySQL account.
 */

define('APP_NAME', 'Integral Coach Factory');

// Keep portal dates and timestamps aligned with the Chennai office timezone.
date_default_timezone_set('Asia/Kolkata');

$dbUrl = getenv('DATABASE_URL') ?: (getenv('MYSQL_URL') ?: '');
$parsedDb = $dbUrl !== '' ? parse_url($dbUrl) : false;
$parsedPath = is_array($parsedDb) && isset($parsedDb['path']) ? ltrim($parsedDb['path'], '/') : '';

define('DB_HOST', getenv('DB_HOST') ?: (is_array($parsedDb) && isset($parsedDb['host']) ? $parsedDb['host'] : '127.0.0.1'));
define('DB_PORT', getenv('DB_PORT') ?: (is_array($parsedDb) && isset($parsedDb['port']) ? (string)$parsedDb['port'] : '3306'));
define('DB_NAME', getenv('DB_NAME') ?: ($parsedPath !== '' ? $parsedPath : 'icf_entry_portal'));
define('DB_USER', getenv('DB_USER') ?: (is_array($parsedDb) && isset($parsedDb['user']) ? urldecode($parsedDb['user']) : 'root'));
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : (is_array($parsedDb) && isset($parsedDb['pass']) ? urldecode($parsedDb['pass']) : ''));

// Keep this folder blocked from direct browser access. Files are served only
// through download_attachment.php after an administrator has logged in.
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private_uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB per document
