<?php
/**
 * forms/add_media.php — Upload a photo or video for a member
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role(['superadmin', 'conference_admin']);

$memberId = mg_clean_int($_GET['member_id'] ?? null);
if (!$memberId) {
    mg_flash('error', 'No member specified.');
    mg_redirect('views/deceased.php');
}

$stmt = $pdo->prepare('SELECT member_id, name, surname_name FROM mg_members WHERE member_id = ? AND deleted_at IS NULL');
$stmt->execute([$memberId]);
$member = $stmt->fetch();
if (!$member) {
    mg_flash('error', 'Member not found.');
    mg_redirect('views/deceased.php');
}

$pageTitle = 'Add Media — ' . $member['name'] . ' ' . $member['surname_name'];
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title"><i class="fa-solid fa-camera me-2"></i>Add Media</h2>
  <a href="<?= mg_base_url('views/member_profile.php?member_id=' . $memberId) ?>"
     class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-arrow-left me-1"></i>Back to Profile
  </a>
</div>

<p class="text-muted mb-4">
  Uploading media for: <strong><?= e($member['name'] . ' ' . $member['surname_name']) ?></strong>
</p>

<div class="card mg-card" style="max-width:600px;">
  <div class="card-body">
    <form action="<?= mg_base_url('actions/process_media.php') ?>" method="post"
          enctype="multipart/form-data" novalidate>
      <input type="hidden" name="member_id" value="<?= $memberId ?>">

      <div class="mb-3">
        <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control" required maxlength="255">
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Media Type <span class="text-danger">*</span></label>
        <select name="media_type" class="form-select" id="mediaTypeSelect" required>
          <option value="">— Select type —</option>
          <option value="image">Image (Photo)</option>
          <option value="video">Video</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Category</label>
        <select name="category" class="form-select">
          <option value="">— Select —</option>
          <option value="Memorial Service">Memorial Service</option>
          <option value="Portrait">Portrait</option>
          <option value="Life Event">Life Event</option>
          <option value="Convention">Convention</option>
          <option value="Other">Other</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Caption</label>
        <textarea name="caption" class="form-control" rows="2" maxlength="500"></textarea>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Date Taken</label>
        <input type="date" name="taken_date" class="form-control">
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">File <span class="text-danger">*</span></label>
        <input type="file" name="media_file" class="form-control" required id="mediaFileInput"
               accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.mov">
        <div class="form-text" id="mediaHint">
          Images: JPG, PNG, WEBP, GIF (max 15 MB) · Videos: MP4, WEBM, MOV (max 100 MB)
        </div>
      </div>

      <div class="d-flex gap-2 justify-content-end">
        <a href="<?= mg_base_url('views/member_profile.php?member_id=' . $memberId) ?>"
           class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-mg-primary">
          <i class="fa-solid fa-upload me-1"></i>Upload
        </button>
      </div>

    </form>
  </div>
</div>

<script>
// Update accept and hint based on type selection
document.getElementById('mediaTypeSelect').addEventListener('change', function () {
  const inp  = document.getElementById('mediaFileInput');
  const hint = document.getElementById('mediaHint');
  if (this.value === 'image') {
    inp.accept = '.jpg,.jpeg,.png,.webp,.gif';
    hint.textContent = 'Images: JPG, PNG, WEBP, GIF (max 15 MB)';
  } else if (this.value === 'video') {
    inp.accept = '.mp4,.webm,.mov';
    hint.textContent = 'Videos: MP4, WEBM, MOV (max 100 MB)';
  }
});
</script>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
