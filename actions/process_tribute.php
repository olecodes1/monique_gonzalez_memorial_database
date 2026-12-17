<?php
/**
 * actions/process_tribute.php — Save a new tribute
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/tributes.php');
}

$memberId          = mg_clean_int($_POST['member_id'] ?? null);
$submittedByName   = mg_clean_string($_POST['submitted_by_name'] ?? '');
$submittedByChurch = mg_clean_string($_POST['submitted_by_church'] ?? '');
$submittedByConf   = mg_clean_string($_POST['submitted_by_conference'] ?? '');
$relationship      = mg_clean_string($_POST['relationship'] ?? '');
$tributeText       = mg_clean_string($_POST['tribute_text'] ?? '', 3000);

$errors = [];
if (!$memberId) $errors[] = 'Invalid member.';
mg_require_string($submittedByName, 'Your name', $errors);
mg_require_string($tributeText, 'Tribute text', $errors);
mg_max_length($tributeText, 3000, 'Tribute text', $errors);

if ($errors) {
    mg_flash('error', implode('<br>', $errors));
    mg_redirect('forms/add_tribute.php?member_id=' . (int)$memberId);
}

// Superadmin tributes are auto-approved
$isApproved = mg_is_superadmin() ? 1 : 0;

$pdo->prepare(
    'INSERT INTO mg_tributes
        (member_id, submitted_by_name, submitted_by_church, submitted_by_conference,
         relationship, tribute_text, is_approved)
     VALUES (?,?,?,?,?,?,?)'
)->execute([
    $memberId,
    $submittedByName,
    $submittedByChurch ?: null,
    $submittedByConf ?: null,
    $relationship ?: null,
    $tributeText,
    $isApproved,
]);

mg_audit('ADD_TRIBUTE', ['member_id' => $memberId]);

if ($isApproved) {
    mg_flash('success', 'Tribute added and published.');
} else {
    mg_flash('success', 'Thank you. Your tribute has been submitted and will appear after review.');
}
mg_redirect('views/member_profile.php?member_id=' . $memberId);
