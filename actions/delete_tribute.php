<?php
/**
 * actions/delete_tribute.php — Soft-delete a tribute
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role('superadmin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/tributes.php');
}

$tributeId = mg_clean_int($_POST['tribute_id'] ?? null);
if (!$tributeId) {
    mg_flash('error', 'Invalid request.');
    mg_redirect('views/tributes.php');
}

$stmt = $pdo->prepare('SELECT member_id FROM mg_tributes WHERE tribute_id = ? AND deleted_at IS NULL');
$stmt->execute([$tributeId]);
$tribute = $stmt->fetch();

if (!$tribute) {
    mg_flash('error', 'Tribute not found.');
    mg_redirect('views/tributes.php');
}

mg_soft_delete($pdo, 'mg_tributes', 'tribute_id', $tributeId);
mg_audit('DELETE_TRIBUTE', ['tribute_id' => $tributeId]);
mg_flash('info', 'Tribute removed.');
mg_redirect('views/tributes.php');
