<?php
/**
 * actions/process_deceased.php — Save or update deceased details record
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('views/deceased.php');
}

$memberId = mg_clean_int($_POST['member_id'] ?? null);
if (!$memberId) {
    mg_flash('error', 'Invalid request.');
    mg_redirect('views/deceased.php');
}

// Verify member exists and permission
$mStmt = $pdo->prepare('SELECT * FROM mg_members WHERE member_id = ? AND deleted_at IS NULL');
$mStmt->execute([$memberId]);
$member = $mStmt->fetch();
if (!$member) {
    mg_flash('error', 'Member not found.');
    mg_redirect('views/deceased.php');
}
if (mg_is_conference_admin() && (int)$member['conference_id'] !== (int)mg_current_conference_id()) {
    mg_flash('error', 'Permission denied.');
    mg_redirect('views/deceased.php');
}

$errors = [];

$dateOfPassing      = mg_clean_date($_POST['date_of_passing'] ?? null);
mg_require_date($dateOfPassing, 'Date of Passing', $errors);

$placeOfPassing     = mg_clean_string($_POST['place_of_passing'] ?? '');
$causeOfPassing     = mg_clean_string($_POST['cause_of_passing'] ?? '');
$dateOfFuneral      = mg_clean_date($_POST['date_of_funeral'] ?? null);
$placeOfFuneral     = mg_clean_string($_POST['place_of_funeral'] ?? '');
$officMins          = mg_clean_string($_POST['officiating_minister'] ?? '');
$ageAtPassing       = mg_clean_int($_POST['age_at_passing'] ?? null);
$yearsInYpd         = mg_clean_int($_POST['years_in_ypd'] ?? null);
$rolesHeld          = mg_clean_string($_POST['roles_held'] ?? '', 5000);
$achievements       = mg_clean_string($_POST['achievements'] ?? '', 5000);
$tributeSummary     = mg_clean_string($_POST['tribute_summary'] ?? '', 5000);
$memorialYear       = mg_clean_int($_POST['memorial_year'] ?? null) ?? (int)date('Y');
$includedInService  = $_POST['included_in_service'] ?? 'Pending';

// Only superadmin can set Yes/No
if (!mg_is_superadmin()) {
    $includedInService = 'Pending';
}
mg_require_enum($includedInService, 'Service status', ['Yes', 'No', 'Pending'], $errors);

if ($errors) {
    mg_flash('error', implode('<br>', $errors));
    mg_redirect('forms/mark_deceased.php?member_id=' . $memberId);
}

// Check if record already exists
$existing = $pdo->prepare('SELECT detail_id FROM mg_deceased_details WHERE member_id = ?');
$existing->execute([$memberId]);
$existingId = $existing->fetchColumn();

if ($existingId) {
    // Update
    $pdo->prepare(
        'UPDATE mg_deceased_details SET
            date_of_passing=?, place_of_passing=?, cause_of_passing=?,
            date_of_funeral=?, place_of_funeral=?, officiating_minister=?,
            age_at_passing=?, years_in_ypd=?, roles_held=?, achievements=?,
            tribute_summary=?, memorial_year=?, included_in_service=?
         WHERE member_id=?'
    )->execute([
        $dateOfPassing,
        $placeOfPassing ?: null,
        $causeOfPassing ?: null,
        $dateOfFuneral,
        $placeOfFuneral ?: null,
        $officMins ?: null,
        $ageAtPassing,
        $yearsInYpd,
        $rolesHeld ?: null,
        $achievements ?: null,
        $tributeSummary ?: null,
        $memorialYear,
        $includedInService,
        $memberId,
    ]);
    mg_audit('UPDATE_DECEASED', ['member_id' => $memberId]);
    $msg = 'Deceased record updated.';
} else {
    // Insert
    $pdo->prepare(
        'INSERT INTO mg_deceased_details
            (member_id, date_of_passing, place_of_passing, cause_of_passing,
             date_of_funeral, place_of_funeral, officiating_minister,
             age_at_passing, years_in_ypd, roles_held, achievements,
             tribute_summary, memorial_year, included_in_service)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $memberId,
        $dateOfPassing,
        $placeOfPassing ?: null,
        $causeOfPassing ?: null,
        $dateOfFuneral,
        $placeOfFuneral ?: null,
        $officMins ?: null,
        $ageAtPassing,
        $yearsInYpd,
        $rolesHeld ?: null,
        $achievements ?: null,
        $tributeSummary ?: null,
        $memorialYear,
        $includedInService,
    ]);
    mg_audit('MARK_DECEASED', ['member_id' => $memberId]);
    $msg = 'Deceased record saved.';
}

// Ensure member status is set to Deceased
$pdo->prepare("UPDATE mg_members SET current_status='Deceased' WHERE member_id=?")
    ->execute([$memberId]);

mg_flash('success', $msg);
mg_redirect('views/member_profile.php?member_id=' . $memberId);
