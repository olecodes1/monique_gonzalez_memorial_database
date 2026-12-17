<?php
/**
 * forms/add_tribute.php — Submit a tribute for a deceased member
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

$memberId = mg_clean_int($_GET['member_id'] ?? null);
if (!$memberId) {
    mg_flash('error', 'No member specified.');
    mg_redirect('views/deceased.php');
}

$stmt = $pdo->prepare(
    "SELECT m.member_id, m.name, m.surname_name, m.profile_photo_path
     FROM mg_members m
     WHERE m.member_id = ? AND m.current_status = 'Deceased' AND m.deleted_at IS NULL"
);
$stmt->execute([$memberId]);
$member = $stmt->fetch();

if (!$member) {
    mg_flash('error', 'Deceased member not found.');
    mg_redirect('views/deceased.php');
}

$pageTitle = 'Add Tribute — ' . $member['name'] . ' ' . $member['surname_name'];
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title"><i class="fa-solid fa-heart me-2"></i>Add Tribute</h2>
  <a href="<?= mg_base_url('views/member_profile.php?member_id=' . $memberId) ?>"
     class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-arrow-left me-1"></i>Back to Profile
  </a>
</div>

<!-- Member mini-banner -->
<div class="card mg-card mb-4 border-start border-4 border-gold">
  <div class="card-body d-flex align-items-center gap-3 py-3">
    <?php if ($member['profile_photo_path']): ?>
    <img src="<?= mg_base_url(e($member['profile_photo_path'])) ?>"
         alt="" class="rounded-circle" style="width:50px;height:50px;object-fit:cover;">
    <?php else: ?>
    <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center fw-bold"
         style="width:50px;height:50px;">
      <?= strtoupper(substr($member['name'],0,1) . substr($member['surname_name'],0,1)) ?>
    </div>
    <?php endif; ?>
    <div>
      <strong><?= e($member['name'] . ' ' . $member['surname_name']) ?></strong>
      <div class="small text-muted">In loving memory</div>
    </div>
  </div>
</div>

<div class="card mg-card" style="max-width:680px;">
  <div class="card-body">
    <form action="<?= mg_base_url('actions/process_tribute.php') ?>" method="post" novalidate>
      <input type="hidden" name="member_id" value="<?= $memberId ?>">

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Your Name <span class="text-danger">*</span></label>
          <input type="text" name="submitted_by_name" class="form-control" required maxlength="255">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Your Relationship</label>
          <input type="text" name="relationship" class="form-control" maxlength="120"
                 placeholder="e.g. Fellow YPDer, Friend, Mentor…">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Your Church</label>
          <input type="text" name="submitted_by_church" class="form-control" maxlength="255">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Your Conference</label>
          <input type="text" name="submitted_by_conference" class="form-control" maxlength="255">
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">
          Your Tribute <span class="text-danger">*</span>
        </label>
        <textarea name="tribute_text" class="form-control" rows="7" required maxlength="3000"
                  placeholder="Share a memory, a word of tribute, or a reflection on the life of this beloved YPD member…"></textarea>
        <div class="form-text text-end"><span id="charCount">0</span> / 3000 characters</div>
      </div>

      <?php if (!mg_is_superadmin()): ?>
      <div class="alert alert-info d-flex gap-2 py-2 small">
        <i class="fa-solid fa-circle-info mt-1"></i>
        <span>Tributes are reviewed before being displayed on the memorial profile.</span>
      </div>
      <?php endif; ?>

      <div class="d-flex gap-2 justify-content-end">
        <a href="<?= mg_base_url('views/member_profile.php?member_id=' . $memberId) ?>"
           class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-mg-primary">
          <i class="fa-solid fa-heart me-1"></i>Submit Tribute
        </button>
      </div>

    </form>
  </div>
</div>

<script>
const textArea  = document.querySelector('[name="tribute_text"]');
const charCount = document.getElementById('charCount');
function updateCount() { charCount.textContent = textArea.value.length; }
textArea.addEventListener('input', updateCount);
updateCount();
</script>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
