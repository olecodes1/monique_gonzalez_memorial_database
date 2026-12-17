<?php
/**
 * actions/restore_deleted.php — Restore a soft-deleted item
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role('superadmin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/recycle_bin.php');
}

$deletedId = mg_clean_int($_POST['deleted_id'] ?? null);
if (!$deletedId) {
    mg_flash('error', 'Invalid request.');
    mg_redirect('views/recycle_bin.php');
}

if (mg_restore_deleted($pdo, $deletedId)) {
    mg_audit('RESTORE_ITEM', ['deleted_id' => $deletedId]);
    mg_flash('success', 'Item restored successfully.');
} else {
    mg_flash('error', 'Could not restore item. It may have already been restored.');
}

mg_redirect('views/recycle_bin.php');
