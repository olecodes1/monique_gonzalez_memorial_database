<?php
/**
 * forms/edit_member.php — Edit an existing member
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

$memberId = mg_clean_int($_GET['member_id'] ?? null);
if (!$memberId) {
    mg_flash('error', 'No member specified.');
    mg_redirect('views/deceased.php');
}

// Fetch member
$stmt = $pdo->prepare('SELECT * FROM mg_members WHERE member_id = ? AND deleted_at IS NULL');
$stmt->execute([$memberId]);
$member = $stmt->fetch();

if (!$member) {
    mg_flash('error', 'Member not found.');
    mg_redirect('views/deceased.php');
}

// Conference_admin can only edit their own conference's members
if (mg_is_conference_admin() && (int)$member['conference_id'] !== (int)mg_current_conference_id()) {
    mg_flash('error', 'You do not have permission to edit this member.');
    mg_redirect('views/deceased.php');
}

$conferences = $pdo->query('SELECT conference_id, conference_name FROM mg_conferences ORDER BY conference_name')->fetchAll();

$pageTitle = 'Edit Member — ' . $member['name'] . ' ' . $member['surname_name'];
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title">
    <i class="fa-solid fa-user-pen me-2"></i>Edit Member
  </h2>
  <a href="<?= mg_base_url('views/deceased.php') ?>" class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-arrow-left me-1"></i>Back
  </a>
</div>

<div class="card mg-card">
  <div class="card-body">
    <form action="<?= mg_base_url('actions/update_member.php') ?>" method="post"
          enctype="multipart/form-data" novalidate>
      <input type="hidden" name="member_id" value="<?= (int)$memberId ?>">

      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-id-card me-2"></i>Personal Details</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control" required maxlength="120"
                 value="<?= e($member['name']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Surname <span class="text-danger">*</span></label>
          <input type="text" name="surname_name" class="form-control" required maxlength="120"
                 value="<?= e($member['surname_name']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Preferred Name</label>
          <input type="text" name="preferred_name" class="form-control" maxlength="120"
                 value="<?= e($member['preferred_name'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Gender</label>
          <select name="gender" class="form-select">
            <option value="">— Select —</option>
            <?php foreach (['M' => 'Male', 'F' => 'Female', 'Other' => 'Other'] as $val => $label): ?>
            <option value="<?= $val ?>" <?= $member['gender'] === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Date of Birth</label>
          <input type="date" name="dob" class="form-control" value="<?= e($member['dob'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Contact</label>
          <input type="tel" name="contact" class="form-control" maxlength="30"
                 value="<?= e($member['contact'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Email</label>
          <input type="email" name="email" class="form-control"
                 value="<?= e($member['email'] ?? '') ?>">
        </div>
      </div>

      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-church me-2"></i>Church & Conference</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label class="form-label fw-semibold">Conference</label>
          <select name="conference_id" class="form-select"
                  <?= mg_is_conference_admin() ? 'disabled' : '' ?>>
            <option value="">— Select —</option>
            <?php foreach ($conferences as $c): ?>
            <option value="<?= (int)$c['conference_id'] ?>"
              <?= ((int)$member['conference_id'] === (int)$c['conference_id']) ? 'selected' : '' ?>>
              <?= e($c['conference_name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
          <?php if (mg_is_conference_admin()): ?>
          <input type="hidden" name="conference_id" value="<?= (int)$member['conference_id'] ?>">
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Church Name</label>
          <input type="text" name="church_name" class="form-control"
                 value="<?= e($member['church_name'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Area / Circuit</label>
          <input type="text" name="area_name" class="form-control"
                 value="<?= e($member['area_name'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Member No.</label>
          <input type="text" name="member_no" class="form-control" maxlength="30"
                 value="<?= e($member['member_no'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">YPD Component</label>
          <select name="component" class="form-select">
            <option value="">— Select —</option>
            <?php foreach (['MB' => 'Mite Box', 'AS' => 'Amos Society', 'Y' => 'Youth', 'YA' => 'Young Adults'] as $val => $label): ?>
            <option value="<?= $val ?>" <?= $member['component'] === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Joined YPD?</label>
          <select name="joined_ypd" class="form-select">
            <option value="">— Select —</option>
            <option value="Yes" <?= $member['joined_ypd'] === 'Yes' ? 'selected' : '' ?>>Yes</option>
            <option value="No"  <?= $member['joined_ypd'] === 'No'  ? 'selected' : '' ?>>No</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Full Church Member?</label>
          <select name="full_member_of_church" class="form-select">
            <option value="">— Select —</option>
            <option value="Yes" <?= $member['full_member_of_church'] === 'Yes' ? 'selected' : '' ?>>Yes</option>
            <option value="No"  <?= $member['full_member_of_church'] === 'No'  ? 'selected' : '' ?>>No</option>
          </select>
        </div>
      </div>

      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-circle-info me-2"></i>Status</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <label class="form-label fw-semibold">Robbed?</label>
          <select name="robbed" class="form-select">
            <option value="No" <?= $member['robbed'] === 'No' ? 'selected' : '' ?>>No</option>
            <option value="Yes" <?= $member['robbed'] === 'Yes' ? 'selected' : '' ?>>Yes</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Year Robbed</label>
          <input type="number" name="year_robbed" class="form-control"
                 value="<?= e($member['year_robbed'] ?? '') ?>"
                 min="1900" max="<?= date('Y') ?>">
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Notes</label>
          <textarea name="notes" class="form-control" rows="3"><?= e($member['notes'] ?? '') ?></textarea>
        </div>
      </div>

      <?php if ($member['profile_photo_path']): ?>
      <div class="mb-3">
        <label class="form-label fw-semibold">Current Photo</label><br>
        <img src="<?= mg_base_url(e($member['profile_photo_path'])) ?>"
             alt="Profile photo" class="img-thumbnail" style="max-height:120px;">
      </div>
      <?php endif; ?>

      <div class="mb-4">
        <label class="form-label fw-semibold">Replace Profile Photo</label>
        <input type="file" name="profile_photo" class="form-control"
               accept=".jpg,.jpeg,.png,.webp">
        <div class="form-text">Leave blank to keep current photo. JPG/PNG/WEBP · Max 5 MB</div>
      </div>

      <hr class="my-4">
      <div class="d-flex gap-2 justify-content-end">
        <a href="<?= mg_base_url('views/deceased.php') ?>" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-mg-primary">
          <i class="fa-solid fa-save me-1"></i>Update Member
        </button>
      </div>

    </form>
  </div>
</div>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
