<?php
/**
 * actions/delete_member.php — Soft-delete a member
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role('superadmin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/deceased.php');
}

$memberId = mg_clean_int($_POST['member_id'] ?? null);
if (!$memberId) {
    mg_flash('error', 'Invalid request.');
    mg_redirect('views/deceased.php');
}

$stmt = $pdo->prepare('SELECT name, surname_name FROM mg_members WHERE member_id = ? AND deleted_at IS NULL');
$stmt->execute([$memberId]);
$m = $stmt->fetch();

if (!$m) {
    mg_flash('error', 'Member not found.');
    mg_redirect('views/deceased.php');
}

mg_soft_delete($pdo, 'mg_members', 'member_id', $memberId);
mg_audit('DELETE_MEMBER', ['member_id' => $memberId, 'name' => $m['name'] . ' ' . $m['surname_name']]);

mg_flash('success', e($m['name'] . ' ' . $m['surname_name']) . ' moved to recycle bin.');
mg_redirect('views/deceased.php');
