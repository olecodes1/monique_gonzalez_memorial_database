<?php
/**
 * actions/change_password.php — Process password change
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('forms/change_password.php');
}

$forced          = mg_must_change_password();
$newPassword     = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$currentPassword = $_POST['current_password'] ?? '';

$errors = [];

if (!$forced) {
    // Verify current password
    $stmt = $pdo->prepare('SELECT password_hash FROM mg_users WHERE user_id = ?');
    $stmt->execute([mg_current_user_id()]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    }
}

if (strlen($newPassword) < 8) {
    $errors[] = 'New password must be at least 8 characters.';
}
if ($newPassword !== $confirmPassword) {
    $errors[] = 'Passwords do not match.';
}

if ($errors) {
    mg_flash('error', implode('<br>', $errors));
    mg_redirect('forms/change_password.php');
}

$cost = $GLOBALS['mg_config']['security']['bcrypt_cost'];
$hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => $cost]);

$pdo->prepare(
    'UPDATE mg_users SET password_hash = ?, must_change_password = 0 WHERE user_id = ?'
)->execute([$hash, mg_current_user_id()]);

// Update session flag
$_SESSION['mg_must_change'] = false;

mg_audit('CHANGE_PASSWORD');
mg_flash('success', 'Password changed successfully.');
mg_redirect('index.php');
