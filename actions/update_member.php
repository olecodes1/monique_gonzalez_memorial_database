<?php
/**
 * actions/update_member.php — Update an existing member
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

// Fetch existing
$stmt = $pdo->prepare('SELECT * FROM mg_members WHERE member_id = ? AND deleted_at IS NULL');
$stmt->execute([$memberId]);
$existing = $stmt->fetch();

if (!$existing) {
    mg_flash('error', 'Member not found.');
    mg_redirect('views/deceased.php');
}

// Conference scoping
if (mg_is_conference_admin() && (int)$existing['conference_id'] !== (int)mg_current_conference_id()) {
    mg_flash('error', 'Permission denied.');
    mg_redirect('views/deceased.php');
}

$errors = [];

$name         = mg_clean_string($_POST['name'] ?? '');
$surnameNname = mg_clean_string($_POST['surname_name'] ?? '');
mg_require_string($name, 'First name', $errors);
mg_require_string($surnameNname, 'Surname', $errors);

$preferredName      = mg_clean_string($_POST['preferred_name'] ?? '');
$gender             = $_POST['gender'] ?? null;
$dob                = mg_clean_date($_POST['dob'] ?? null);
$contact            = mg_clean_string($_POST['contact'] ?? '', 30);
$email              = mg_clean_email($_POST['email'] ?? null);
$conferenceId       = mg_is_conference_admin() ? mg_current_conference_id() : mg_clean_int($_POST['conference_id'] ?? null);
$churchName         = mg_clean_string($_POST['church_name'] ?? '');
$areaName           = mg_clean_string($_POST['area_name'] ?? '');
$memberNo           = mg_clean_string($_POST['member_no'] ?? '', 30);
$component          = $_POST['component'] ?? null;
$joinedYpd          = $_POST['joined_ypd'] ?? null;
$fullMemberOfChurch = $_POST['full_member_of_church'] ?? null;
$currentStatus      = 'Deceased';
$robbed             = $_POST['robbed'] ?? 'No';
$yearRobbed         = mg_clean_int($_POST['year_robbed'] ?? null);
$notes              = mg_clean_string($_POST['notes'] ?? '', 2000);

if ($gender !== null && $gender !== '')
    mg_require_enum($gender, 'Gender', ['M', 'F', 'Other'], $errors);
if ($component !== null && $component !== '')
    mg_require_enum($component, 'Component', ['MB', 'AS', 'Y', 'YA'], $errors);
mg_require_enum($robbed, 'Robbed', ['Yes', 'No'], $errors);

// Photo upload
$profilePhotoPath = $existing['profile_photo_path'];
$uploadCfg = $GLOBALS['mg_config']['uploads']['profile_photos'];

if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    if (mg_validate_upload($_FILES['profile_photo'], $uploadCfg, $errors)) {
        $filename = mg_safe_filename($_FILES['profile_photo']['name']);
        $destDir  = $uploadCfg['path'];
        if (!is_dir($destDir)) mkdir($destDir, 0755, true);
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $destDir . $filename)) {
            $profilePhotoPath = 'assets/uploads/profile_photos/' . $filename;
        } else {
            $errors[] = 'Photo upload failed.';
        }
    }
}

if ($errors) {
    mg_flash('error', implode('<br>', $errors));
    mg_redirect('forms/edit_member.php?member_id=' . $memberId);
}

$stmt = $pdo->prepare(
    'UPDATE mg_members SET
        member_no=?, conference_id=?, church_name=?, area_name=?,
        name=?, surname_name=?, preferred_name=?, gender=?, dob=?,
        contact=?, email=?, component=?, joined_ypd=?, full_member_of_church=?,
        robbed=?, year_robbed=?, current_status=?, profile_photo_path=?, notes=?
     WHERE member_id=?'
);

$stmt->execute([
    $memberNo ?: null,
    $conferenceId,
    $churchName ?: null,
    $areaName ?: null,
    $name,
    $surnameNname,
    $preferredName ?: null,
    ($gender !== '') ? $gender : null,
    $dob,
    $contact ?: null,
    $email,
    ($component !== '') ? $component : null,
    ($joinedYpd !== '') ? $joinedYpd : null,
    ($fullMemberOfChurch !== '') ? $fullMemberOfChurch : null,
    $robbed,
    $yearRobbed,
    $currentStatus,
    $profilePhotoPath,
    $notes ?: null,
    $memberId,
]);

mg_audit('UPDATE_MEMBER', ['member_id' => $memberId]);

// If no deceased details exist yet, complete them now
$hasDeceasedRecord = $pdo->prepare('SELECT 1 FROM mg_deceased_details WHERE member_id = ?');
$hasDeceasedRecord->execute([$memberId]);
if (!$hasDeceasedRecord->fetchColumn()) {
    mg_flash('success', 'Member updated. Please complete the deceased details.');
    mg_redirect('forms/mark_deceased.php?member_id=' . $memberId);
}

mg_flash('success', 'Member updated successfully.');
mg_redirect('views/deceased.php');
