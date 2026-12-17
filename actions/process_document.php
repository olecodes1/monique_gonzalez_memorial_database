<?php
/**
 * actions/process_document.php — Upload and save a PDF document
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/deceased.php');
}

$memberId     = mg_clean_int($_POST['member_id'] ?? null);
$title        = mg_clean_string($_POST['title'] ?? '');
$docType      = $_POST['document_type'] ?? '';
$description  = mg_clean_string($_POST['description'] ?? '', 500);

$errors = [];
if (!$memberId) $errors[] = 'Invalid member.';
mg_require_string($title, 'Document title', $errors);
mg_require_enum($docType, 'Document type',
    ['funeral_programme','order_of_service','obituary','tribute_booklet','other'], $errors);

if (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Please select a PDF file to upload.';
}

$uploadCfg = $GLOBALS['mg_config']['uploads']['documents'];

if (empty($errors) && isset($_FILES['document_file'])) {
    mg_validate_upload($_FILES['document_file'], $uploadCfg, $errors);
}

if ($errors) {
    mg_flash('error', implode('<br>', $errors));
    mg_redirect('forms/add_document.php?member_id=' . (int)$memberId);
}

$filename = mg_safe_filename($_FILES['document_file']['name']);
$destDir  = $uploadCfg['path'];
if (!is_dir($destDir)) mkdir($destDir, 0755, true);
$destPath = $destDir . $filename;

if (!move_uploaded_file($_FILES['document_file']['tmp_name'], $destPath)) {
    mg_flash('error', 'File upload failed.');
    mg_redirect('forms/add_document.php?member_id=' . (int)$memberId);
}

$relPath  = 'assets/uploads/documents/' . $filename;
$fileSize = filesize($destPath);

$pdo->prepare(
    'INSERT INTO mg_documents
        (member_id, document_type, title, description, file_path, file_size_bytes, uploaded_by)
     VALUES (?,?,?,?,?,?,?)'
)->execute([
    $memberId,
    $docType,
    $title,
    $description ?: null,
    $relPath,
    $fileSize ?: null,
    mg_current_user_id(),
]);

mg_audit('ADD_DOCUMENT', ['member_id' => $memberId, 'type' => $docType]);
mg_flash('success', 'Document uploaded successfully.');
mg_redirect('views/member_profile.php?member_id=' . $memberId);
