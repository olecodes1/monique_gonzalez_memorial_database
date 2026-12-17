<?php
/**
 * forms/mark_deceased.php — Mark a member as deceased + fill in details
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

$memberId = mg_clean_int($_GET['member_id'] ?? null);
if (!$memberId) {
    mg_flash('error', 'No member specified.');
    mg_redirect('views/deceased.php');
}

$stmt = $pdo->prepare('SELECT * FROM mg_members WHERE member_id = ? AND deleted_at IS NULL');
$stmt->execute([$memberId]);
$member = $stmt->fetch();

if (!$member) {
    mg_flash('error', 'Member not found.');
    mg_redirect('views/deceased.php');
}

if (mg_is_conference_admin() && (int)$member['conference_id'] !== (int)mg_current_conference_id()) {
    mg_flash('error', 'Permission denied.');
    mg_redirect('views/deceased.php');
}

// Existing deceased details (for pre-fill on re-edit)
$ddStmt = $pdo->prepare('SELECT * FROM mg_deceased_details WHERE member_id = ?');
$ddStmt->execute([$memberId]);
$existing = $ddStmt->fetch() ?: [];

$pageTitle = 'Mark as Deceased — ' . $member['name'] . ' ' . $member['surname_name'];
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title">
    <i class="fa-solid fa-cross me-2"></i>Deceased Details
  </h2>
  <a href="<?= mg_base_url('views/deceased.php') ?>" class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-arrow-left me-1"></i>Back
  </a>
</div>

<!-- Member summary banner -->
<div class="card mg-card mb-4 border-start border-4 border-gold">
  <div class="card-body d-flex align-items-center gap-3">
    <?php if ($member['profile_photo_path']): ?>
    <img src="<?= mg_base_url(e($member['profile_photo_path'])) ?>"
         alt="" class="rounded-circle" style="width:60px;height:60px;object-fit:cover;">
    <?php else: ?>
    <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center fw-bold"
         style="width:60px;height:60px;font-size:20px;">
      <?= strtoupper(substr($member['name'],0,1) . substr($member['surname_name'],0,1)) ?>
    </div>
    <?php endif; ?>
    <div>
      <h5 class="mb-0"><?= e($member['name'] . ' ' . $member['surname_name']) ?></h5>
      <small class="text-muted">
        <?= e($member['church_name'] ?? '') ?>
        <?= $member['component'] ? ' &middot; ' . e($member['component']) : '' ?>
        <?= $member['dob'] ? ' &middot; Born ' . date('d M Y', strtotime($member['dob'])) : '' ?>
      </small>
    </div>
  </div>
</div>

<div class="card mg-card">
  <div class="card-body">
    <form action="<?= mg_base_url('actions/process_deceased.php') ?>" method="post" novalidate>
      <input type="hidden" name="member_id" value="<?= (int)$memberId ?>">

      <!-- Passing details -->
      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-calendar-xmark me-2"></i>Passing Details</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <label class="form-label fw-semibold">Date of Passing <span class="text-danger">*</span></label>
          <input type="date" name="date_of_passing" class="form-control" required
                 value="<?= e($existing['date_of_passing'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Age at Passing</label>
          <input type="number" name="age_at_passing" class="form-control" min="0" max="130"
                 value="<?= e($existing['age_at_passing'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Place of Passing</label>
          <input type="text" name="place_of_passing" class="form-control"
                 placeholder="City, Country"
                 value="<?= e($existing['place_of_passing'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Cause of Passing <small class="text-muted">(optional — family consent)</small></label>
          <input type="text" name="cause_of_passing" class="form-control"
                 value="<?= e($existing['cause_of_passing'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Years in YPD</label>
          <input type="number" name="years_in_ypd" class="form-control" min="0" max="100"
                 value="<?= e($existing['years_in_ypd'] ?? '') ?>">
        </div>
      </div>

      <!-- Funeral details -->
      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-church me-2"></i>Funeral Details</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <label class="form-label fw-semibold">Date of Funeral</label>
          <input type="date" name="date_of_funeral" class="form-control"
                 value="<?= e($existing['date_of_funeral'] ?? '') ?>">
        </div>
        <div class="col-md-5">
          <label class="form-label fw-semibold">Place of Funeral</label>
          <input type="text" name="place_of_funeral" class="form-control"
                 placeholder="Church / Funeral Home name & location"
                 value="<?= e($existing['place_of_funeral'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Officiating Minister</label>
          <input type="text" name="officiating_minister" class="form-control"
                 value="<?= e($existing['officiating_minister'] ?? '') ?>">
        </div>
      </div>

      <!-- Memorial service -->
      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-dove me-2"></i>Memorial Service</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <label class="form-label fw-semibold">Memorial Year</label>
          <input type="number" name="memorial_year" class="form-control"
                 min="2000" max="<?= date('Y') + 2 ?>"
                 value="<?= e($existing['memorial_year'] ?? date('Y')) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Include in Service?</label>
          <select name="included_in_service" class="form-select">
            <option value="Pending" <?= ($existing['included_in_service'] ?? 'Pending') === 'Pending' ? 'selected' : '' ?>>Pending Review</option>
            <?php if (mg_is_superadmin()): ?>
            <option value="Yes" <?= ($existing['included_in_service'] ?? '') === 'Yes' ? 'selected' : '' ?>>Yes — Approved</option>
            <option value="No"  <?= ($existing['included_in_service'] ?? '') === 'No'  ? 'selected' : '' ?>>No — Excluded</option>
            <?php endif; ?>
          </select>
        </div>
      </div>

      <!-- Roles & achievements -->
      <h5 class="mg-section-title mb-3"><i class="fa-solid fa-award me-2"></i>Service Record</h5>
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Roles Held</label>
          <textarea name="roles_held" class="form-control" rows="4"
                    placeholder="Leadership positions, offices held in YPD…"><?= e($existing['roles_held'] ?? '') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Achievements & Contributions</label>
          <textarea name="achievements" class="form-control" rows="4"
                    placeholder="Key achievements and contributions to the YPD…"><?= e($existing['achievements'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Official Tribute Summary <small class="text-muted">(used in the memorial booklet)</small></label>
          <textarea name="tribute_summary" class="form-control" rows="5"
                    placeholder="A brief, dignified tribute to be read at the Monique Gonzalez Memorial Service…"><?= e($existing['tribute_summary'] ?? '') ?></textarea>
        </div>
      </div>

      <hr class="my-4">
      <div class="d-flex gap-2 justify-content-end">
        <a href="<?= mg_base_url('views/deceased.php') ?>" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-mg-primary">
          <i class="fa-solid fa-save me-1"></i>
          <?= $existing ? 'Update Deceased Record' : 'Save Deceased Record' ?>
        </button>
      </div>

    </form>
  </div>
</div>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
