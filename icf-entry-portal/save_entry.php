<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff.php');
}
verify_csrf();

$visitorName = trim((string)($_POST['visitor_name'] ?? ''));
$phoneNumber = trim((string)($_POST['phone_number'] ?? ''));
$phoneDigits = preg_replace('/\D+/', '', $phoneNumber) ?? '';
$destinationUnit = (string)($_POST['destination_unit'] ?? '');
$place = trim((string)($_POST['place'] ?? ''));
$purpose = trim((string)($_POST['purpose_of_visit'] ?? ''));
$otherDetails = trim((string)($_POST['other_details'] ?? ''));

if ($visitorName === '' || mb_strlen($visitorName) > 120) {
    set_flash('error', 'Enter a valid visitor name (maximum 120 characters).');
    redirect('staff.php');
}
if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
    set_flash('error', 'Enter a valid phone number containing 10 to 15 digits.');
    redirect('staff.php');
}
if (!in_array($destinationUnit, ['LHB', 'SHL', 'FUR'], true)) {
    set_flash('error', 'Select a valid destination unit.');
    redirect('staff.php');
}
if ($place === '' || mb_strlen($place) > 160 || $purpose === '' || mb_strlen($purpose) > 500 || mb_strlen($otherDetails) > 2000) {
    set_flash('error', 'Check the Place, Purpose of Visit, and Other Details fields.');
    redirect('staff.php');
}

$documentTypes = [
    'aadhaar' => 'aadhaar',
    'pan' => 'pan',
    'ration_card' => 'ration_card',
    'driving_licence' => 'driving_licence',
    'employee_id' => 'employee_id',
    'other' => 'other',
];
$mimeExtensions = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
];
$preparedUploads = [];
$finfo = new finfo(FILEINFO_MIME_TYPE);

foreach ($documentTypes as $field => $documentType) {
    if (!isset($_FILES[$field]) || (int)$_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        continue;
    }

    $file = $_FILES[$field];
    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        set_flash('error', 'One of the document uploads failed. Check the file size and try again.');
        redirect('staff.php');
    }
    if ((int)$file['size'] <= 0 || (int)$file['size'] > MAX_UPLOAD_BYTES || !is_uploaded_file($file['tmp_name'])) {
        set_flash('error', 'Each attachment must be a valid file not larger than 5 MB.');
        redirect('staff.php');
    }

    $mimeType = $finfo->file($file['tmp_name']);
    if (!isset($mimeExtensions[$mimeType])) {
        set_flash('error', 'Only PDF, JPG, JPEG, and PNG attachments are allowed.');
        redirect('staff.php');
    }

    $originalName = basename((string)$file['name']);
    $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?? 'document';
    $preparedUploads[$documentType] = [
        'tmp_name' => $file['tmp_name'],
        'original_name' => mb_substr($originalName, 0, 255),
        'mime_type' => $mimeType,
        'file_size' => (int)$file['size'],
        'extension' => $mimeExtensions[$mimeType],
    ];
}

if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0700, true) && !is_dir(UPLOAD_DIR)) {
    set_flash('error', 'The private upload folder could not be created. Contact the system administrator.');
    redirect('staff.php');
}

$pdo = db();
$movedFiles = [];
try {
    $pdo->beginTransaction();
    $entryCode = 'ICF-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $insertEntry = $pdo->prepare('INSERT INTO entries (entry_code, visitor_name, phone_number, destination_unit, place, purpose_of_visit, other_details, created_by) VALUES (:entry_code, :visitor_name, :phone_number, :destination_unit, :place, :purpose, :other_details, :created_by)');
    $insertEntry->execute([
        'entry_code' => $entryCode,
        'visitor_name' => $visitorName,
        'phone_number' => $phoneDigits,
        'destination_unit' => $destinationUnit,
        'place' => $place,
        'purpose' => $purpose,
        'other_details' => $otherDetails !== '' ? $otherDetails : null,
        'created_by' => (int)current_user()['id'],
    ]);
    $entryId = (int)$pdo->lastInsertId();

    $insertFile = $pdo->prepare('INSERT INTO entry_attachments (entry_id, document_type, original_name, stored_name, mime_type, file_size) VALUES (:entry_id, :document_type, :original_name, :stored_name, :mime_type, :file_size)');
    foreach ($preparedUploads as $documentType => $fileData) {
        $storedName = bin2hex(random_bytes(20)) . '.' . $fileData['extension'];
        $destination = UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($fileData['tmp_name'], $destination)) {
            throw new RuntimeException('A document could not be stored.');
        }
        $movedFiles[] = $destination;
        $insertFile->execute([
            'entry_id' => $entryId,
            'document_type' => $documentType,
            'original_name' => $fileData['original_name'],
            'stored_name' => $storedName,
            'mime_type' => $fileData['mime_type'],
            'file_size' => $fileData['file_size'],
        ]);
    }

    $pdo->commit();
    set_flash('success', 'Entry saved successfully. Reference No: ' . $entryCode);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($movedFiles as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }
    set_flash('error', 'The entry could not be saved. Verify the database and upload-folder permissions, then try again.');
}

redirect('staff.php');
