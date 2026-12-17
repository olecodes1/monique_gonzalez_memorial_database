<?php
/**
 * forms/add_member.php — Add a new member
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

// Load conferences for dropdown
$conferences = $pdo->query('SELECT conference_id, conference_name FROM mg_conferences ORDER BY conference_name')->fetchAll();

// Pre-fill conference for conference_admin
$myConferenceId = mg_current_conference_id();

$pageTitle = 'Add Member';
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title"><i class="fa-solid fa-user-plus me-2"></i>Add Member</h2>
  <a href="<?= mg_base_url('views/deceased.php') ?>" class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-arrow-left me-1"></i>Back to Deceased
  </a>
</div>

<div class="card mg-card">
  <div class="card-body">
    <form action="<?= mg_base_url('actions/process_member.php') ?>" method="post"
          enctype="multipart/form-data" novalidate id="addMemberForm">

      <!-- Personal details -->
      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-id-card me-2"></i>Personal Details</h5>
      <div class="row g-3 mb-4">

        <div class="col-md-4">
          <label class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control" required maxlength="120">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Surname <span class="text-danger">*</span></label>
          <input type="text" name="surname_name" class="form-control" required maxlength="120">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Preferred Name</label>
          <input type="text" name="preferred_name" class="form-control" maxlength="120"
                 placeholder="Nickname / known as">
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Gender</label>
          <select name="gender" class="form-select">
            <option value="">— Select —</option>
            <option value="M">Male</option>
            <option value="F">Female</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Date of Birth</label>
          <input type="date" name="dob" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Contact Number</label>
          <input type="tel" name="contact" class="form-control" maxlength="30">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Email</label>
          <input type="email" name="email" class="form-control" maxlength="255">
        </div>

      </div>

      <!-- Church & conference -->
      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-church me-2"></i>Church & Conference</h5>
      <div class="row g-3 mb-4">

        <div class="col-md-4">
          <label class="form-label fw-semibold">Conference</label>
          <select name="conference_id" class="form-select"
                  <?= $myConferenceId ? 'disabled' : '' ?>>
            <option value="">— Select Conference —</option>
            <?php foreach ($conferences as $c): ?>
            <option value="<?= (int)$c['conference_id'] ?>"
              <?= ((int)($myConferenceId ?? 0) === (int)$c['conference_id']) ? 'selected' : '' ?>>
              <?= e($c['conference_name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
          <?php if ($myConferenceId): ?>
          <input type="hidden" name="conference_id" value="<?= (int)$myConferenceId ?>">
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Church Name</label>
          <input type="text" name="church_name" class="form-control" maxlength="255">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Area</label>
          <input type="text" name="area_name" class="form-control" maxlength="255">
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Member No.</label>
          <input type="text" name="member_no" class="form-control" maxlength="30"
                 placeholder="From AdminDash">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">YPD Component</label>
          <select name="component" class="form-select">
            <option value="">— Select —</option>
            <option value="MB">MotherSunBeam (MB)</option>
            <option value="AS">Allen Stars (AS)</option>
            <option value="Y">Youth (Y)</option>
            <option value="YA">Young Adults (YA)</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Joined YPD?</label>
          <select name="joined_ypd" class="form-select">
            <option value="">— Select —</option>
            <option value="Yes">Yes</option>
            <option value="No">No</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Full Church Member?</label>
          <select name="full_member_of_church" class="form-select">
            <option value="">— Select —</option>
            <option value="Yes">Yes</option>
            <option value="No">No</option>
          </select>
        </div>

      </div>

      <!-- Status -->
      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-circle-info me-2"></i>Status</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <label class="form-label fw-semibold">Robbed?</label>
          <select name="robbed" class="form-select">
            <option value="No" selected>No</option>
            <option value="Yes">Yes</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Year Robbed</label>
          <input type="number" name="year_robbed" class="form-control" min="1900" max="<?= date('Y') ?>">
        </div>
        <div class="col-md-12">
          <label class="form-label fw-semibold">Notes</label>
          <textarea name="notes" class="form-control" rows="3" maxlength="2000"></textarea>
        </div>
      </div>

      <!-- Profile photo -->
      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-camera me-2"></i>Profile Photo</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Upload Photo</label>
          <input type="file" name="profile_photo" class="form-control"
                 accept=".jpg,.jpeg,.png,.webp">
          <div class="form-text">JPG, PNG or WEBP · Max 5 MB</div>
        </div>
      </div>

      <hr class="my-4">
      <div class="d-flex gap-2 justify-content-end">
        <a href="<?= mg_base_url('views/deceased.php') ?>" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-mg-primary">
          <i class="fa-solid fa-save me-1"></i>Save Member
        </button>
      </div>

    </form>
  </div>
</div>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
