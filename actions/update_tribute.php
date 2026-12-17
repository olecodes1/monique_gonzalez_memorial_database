<?php
/**
 * actions/update_tribute.php — Approve or delete a tribute (superadmin only)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role('superadmin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/tributes.php');
}

$tributeId = mg_clean_int($_POST['tribute_id'] ?? null);
$action    = mg_clean_string($_POST['action'] ?? '');

if (!$tributeId || !in_array($action, ['approve', 'reject'], true)) {
    mg_flash('error', 'Invalid request.');
    mg_redirect('views/tributes.php');
}

// Fetch tribute for redirect
$stmt = $pdo->prepare('SELECT * FROM mg_tributes WHERE tribute_id = ? AND deleted_at IS NULL');
$stmt->execute([$tributeId]);
$tribute = $stmt->fetch();

if (!$tribute) {
    mg_flash('error', 'Tribute not found.');
    mg_redirect('views/tributes.php');
}

if ($action === 'approve') {
    $pdo->prepare('UPDATE mg_tributes SET is_approved = 1 WHERE tribute_id = ?')->execute([$tributeId]);
    mg_audit('APPROVE_TRIBUTE', ['tribute_id' => $tributeId]);
    mg_flash('success', 'Tribute approved and published.');
} else {
    // Soft-delete the tribute
    mg_soft_delete($pdo, 'mg_tributes', 'tribute_id', $tributeId);
    mg_audit('REJECT_TRIBUTE', ['tribute_id' => $tributeId]);
    mg_flash('info', 'Tribute removed.');
}

$returnTo = $_POST['return_to'] ?? 'views/tributes.php';
// Safety: only allow relative paths
if (!str_starts_with(ltrim($returnTo, '/'), 'views/') && !str_starts_with(ltrim($returnTo, '/'), 'forms/')) {
    $returnTo = 'views/member_profile.php?member_id=' . (int)$tribute['member_id'];
}
mg_redirect($returnTo);
