<?php
/**
 * actions/process_user.php — Create or remove a system administrator
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role('superadmin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/users.php');
}

$action = mg_clean_string($_POST['action'] ?? 'create');

// ---------------------------------------------------------------------------
// Delete a user
// ---------------------------------------------------------------------------
if ($action === 'delete') {
    $userId = mg_clean_int($_POST['user_id'] ?? null);

    if (!$userId || $userId === mg_current_user_id()) {
        mg_flash('error', 'You cannot remove your own account.');
        mg_redirect('views/users.php');
    }

    $stmt = $pdo->prepare('SELECT user_id, username, role FROM mg_users WHERE user_id = ?');
    $stmt->execute([$userId]);
    $target = $stmt->fetch();

    if (!$target) {
        mg_flash('error', 'User not found.');
        mg_redirect('views/users.php');
    }

    if ($target['role'] === 'superadmin') {
        $superCount = (int)$pdo->query("SELECT COUNT(*) FROM mg_users WHERE role = 'superadmin'")->fetchColumn();
        if ($superCount <= 1) {
            mg_flash('error', 'You cannot remove the last system administrator.');
            mg_redirect('views/users.php');
        }
    }

    $pdo->prepare('DELETE FROM mg_users WHERE user_id = ?')->execute([$userId]);
    mg_audit('DELETE_USER', ['user_id' => $userId, 'username' => $target['username']]);
    mg_flash('success', 'Administrator "' . $target['username'] . '" removed.');
    mg_redirect('views/users.php');
}

// ---------------------------------------------------------------------------
// Create a new system administrator
// ---------------------------------------------------------------------------
$username = mg_clean_string($_POST['username'] ?? '', 80);
$fullName = mg_clean_string($_POST['full_name'] ?? '', 255);
$emailRaw = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$confirm  = (string)($_POST['confirm_password'] ?? '');

$errors = [];
if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
    $errors[] = 'Username must be 3–80 characters: letters, numbers, dot, dash or underscore.';
}
mg_require_string($fullName, 'Full name', $errors);
if ($emailRaw !== '' && !filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}
if ($password !== $confirm) {
    $errors[] = 'Passwords do not match.';
}

// Username must be unique
if (!$errors) {
    $check = $pdo->prepare('SELECT COUNT(*) FROM mg_users WHERE username = ?');
    $check->execute([$username]);
    if ((int)$check->fetchColumn() > 0) {
        $errors[] = 'That username is already taken.';
    }
}

if ($errors) {
    mg_flash('error', implode('<br>', $errors));
    mg_redirect('views/users.php');
}

$cost = $GLOBALS['mg_config']['security']['bcrypt_cost'];
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => $cost]);

$pdo->prepare(
    'INSERT INTO mg_users (username, password_hash, role, full_name, email, must_change_password)
     VALUES (?, ?, ?, ?, ?, 1)'
)->execute([
    $username,
    $hash,
    'superadmin',
    $fullName,
    $emailRaw ?: null,
]);

mg_audit('CREATE_USER', ['username' => $username, 'role' => 'superadmin']);
mg_flash('success', 'System administrator "' . $username . '" added. They must change the password on first login.');
mg_redirect('views/users.php');
