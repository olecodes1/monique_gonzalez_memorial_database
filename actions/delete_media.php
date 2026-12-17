<?php
/**
 * actions/delete_media.php — Soft-delete a media item
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/media_gallery.php');
}

$mediaId  = mg_clean_int($_POST['media_id'] ?? null);
$returnTo = mg_clean_string($_POST['return_to'] ?? '', 255);

if (!$mediaId) {
    mg_flash('error', 'Invalid request.');
    mg_redirect('views/media_gallery.php');
}

$stmt = $pdo->prepare('SELECT * FROM mg_media WHERE media_id = ? AND deleted_at IS NULL');
$stmt->execute([$mediaId]);
$media = $stmt->fetch();

if (!$media) {
    mg_flash('error', 'Media not found.');
    mg_redirect('views/media_gallery.php');
}

mg_soft_delete($pdo, 'mg_media', 'media_id', $mediaId, $media['file_path']);
mg_audit('DELETE_MEDIA', ['media_id' => $mediaId]);
mg_flash('success', 'Media item removed.');

// Safe redirect
if ($returnTo && str_contains($returnTo, 'member_id=')) {
    header('Location: ' . $returnTo);
    exit;
}
mg_redirect('views/media_gallery.php');
