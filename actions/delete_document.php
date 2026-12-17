<?php
/**
 * actions/delete_document.php — Soft-delete a document
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/deceased.php');
}

$docId    = mg_clean_int($_POST['document_id'] ?? null);
$memberId = mg_clean_int($_POST['member_id'] ?? null);

if (!$docId) {
    mg_flash('error', 'Invalid request.');
    mg_redirect('views/deceased.php');
}

$stmt = $pdo->prepare('SELECT * FROM mg_documents WHERE document_id = ? AND deleted_at IS NULL');
$stmt->execute([$docId]);
$doc = $stmt->fetch();

if (!$doc) {
    mg_flash('error', 'Document not found.');
    mg_redirect('views/deceased.php');
}

mg_soft_delete($pdo, 'mg_documents', 'document_id', $docId, $doc['file_path']);
mg_audit('DELETE_DOCUMENT', ['document_id' => $docId]);
mg_flash('success', 'Document removed.');

mg_redirect('views/member_profile.php?member_id=' . (int)($memberId ?? $doc['member_id']));
