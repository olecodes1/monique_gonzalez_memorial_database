<?php
/**
 * actions/process_public_tribute.php — Save a public condolence message
 *
 * No login required. Messages are stored with is_approved = 0 and only
 * appear on the public site after a superadmin approves them.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('public/index.php');
}

$memberId = mg_clean_int($_POST['member_id'] ?? null);
if (!$memberId) {
    mg_flash('error', 'Invalid member.');
    mg_redirect('public/deceased.php');
}

$back = 'public/memorial.php?member_id=' . $memberId . '#condolences';

// Member must be a public, non-deleted deceased record
$stmt = $pdo->prepare(
    "SELECT member_id FROM mg_members
     WHERE member_id = ? AND current_status = 'Deceased' AND deleted_at IS NULL"
);
$stmt->execute([$memberId]);
if (!$stmt->fetch()) {
    mg_flash('error', 'Memorial profile not found.');
    mg_redirect('public/deceased.php');
}

// Honeypot — silently accept, do not store
if (!empty($_POST['website'])) {
    mg_flash('success', 'Thank you. Your message has been sent and will appear after review.');
    mg_redirect($back);
}

// Simple rate limit: one message every 30 seconds per session
if (!empty($_SESSION['mg_public_tribute_at']) && (time() - (int)$_SESSION['mg_public_tribute_at']) < 30) {
    mg_flash('warning', 'Please wait a moment before sending another message.');
    mg_redirect($back);
}

$name         = mg_clean_string($_POST['submitted_by_name'] ?? '', 255);
$church       = mg_clean_string($_POST['submitted_by_church'] ?? '', 255);
$relationship = mg_clean_string($_POST['relationship'] ?? '', 120);
$text         = mg_clean_string($_POST['tribute_text'] ?? '', 1500);

$errors = [];
mg_require_string($name, 'Your name', $errors);
mg_require_string($text, 'Your message', $errors);
mg_max_length($text, 1500, 'Your message', $errors);

if ($errors) {
    mg_flash('error', implode('<br>', $errors));
    mg_redirect($back);
}

$pdo->prepare(
    'INSERT INTO mg_tributes
        (member_id, submitted_by_name, submitted_by_church, relationship, tribute_text, is_approved)
     VALUES (?,?,?,?,?,0)'
)->execute([
    $memberId,
    $name,
    $church ?: null,
    $relationship ?: null,
    $text,
]);

$_SESSION['mg_public_tribute_at'] = time();
mg_audit('PUBLIC_CONDOLENCE', ['member_id' => $memberId]);

mg_flash('success', 'Thank you. Your message has been sent and will appear after review.');
mg_redirect($back);
