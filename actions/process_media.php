<?php
/**
 * actions/process_media.php — Upload and save a media file
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/deceased.php');
}

$memberId  = mg_clean_int($_POST['member_id'] ?? null);
$mediaType = $_POST['media_type'] ?? '';
$title     = mg_clean_string($_POST['title'] ?? '');
$category  = mg_clean_string($_POST['category'] ?? '');
$caption   = mg_clean_string($_POST['caption'] ?? '', 500);
$takenDate = mg_clean_date($_POST['taken_date'] ?? null);

$errors = [];
if (!$memberId) $errors[] = 'Invalid member.';
mg_require_string($title, 'Title', $errors);
mg_require_enum($mediaType, 'Media type', ['image', 'video'], $errors);

if (!isset($_FILES['media_file']) || $_FILES['media_file']['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Please select a file to upload.';
}

// Determine upload config group based on type
$uploadCfg = $GLOBALS['mg_config']['uploads']['media'];

if (empty($errors) && isset($_FILES['media_file'])) {
    if (!mg_validate_upload($_FILES['media_file'], $uploadCfg, $errors)) {
        // errors already added
    }
}

if ($errors) {
    mg_flash('error', implode('<br>', $errors));
    mg_redirect('forms/add_media.php?member_id=' . (int)$memberId);
}

$filename   = mg_safe_filename($_FILES['media_file']['name']);
$destDir    = $uploadCfg['path'];
if (!is_dir($destDir)) mkdir($destDir, 0755, true);
$destPath   = $destDir . $filename;

if (!move_uploaded_file($_FILES['media_file']['tmp_name'], $destPath)) {
    mg_flash('error', 'File upload failed. Please try again.');
    mg_redirect('forms/add_media.php?member_id=' . (int)$memberId);
}

$relPath  = 'assets/uploads/media/' . $filename;
$fileSize = filesize($destPath);

$pdo->prepare(
    'INSERT INTO mg_media
        (member_id, title, media_type, category, caption, file_path, file_size_bytes, taken_date, uploaded_by)
     VALUES (?,?,?,?,?,?,?,?,?)'
)->execute([
    $memberId,
    $title,
    $mediaType,
    $category ?: null,
    $caption ?: null,
    $relPath,
    $fileSize ?: null,
    $takenDate,
    mg_current_user_id(),
]);

mg_audit('ADD_MEDIA', ['member_id' => $memberId, 'type' => $mediaType]);
mg_flash('success', 'Media uploaded successfully.');
mg_redirect('views/member_profile.php?member_id=' . $memberId);
