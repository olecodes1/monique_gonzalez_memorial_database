<?php
/**
 * forms/add_document.php — Upload a PDF document for a member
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

$pageTitle = 'Upload Document — ' . $member['name'] . ' ' . $member['surname_name'];
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title"><i class="fa-solid fa-file-pdf me-2"></i>Upload Document</h2>
  <a href="<?= mg_base_url('views/member_profile.php?member_id=' . $memberId) ?>"
     class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-arrow-left me-1"></i>Back to Profile
  </a>
</div>

<p class="text-muted mb-4">
  Uploading document for: <strong><?= e($member['name'] . ' ' . $member['surname_name']) ?></strong>
</p>

<div class="card mg-card" style="max-width:600px;">
  <div class="card-body">
    <form action="<?= mg_base_url('actions/process_document.php') ?>" method="post"
          enctype="multipart/form-data" novalidate>
      <input type="hidden" name="member_id" value="<?= $memberId ?>">

      <div class="mb-3">
        <label class="form-label fw-semibold">Document Title <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control" required maxlength="255">
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Document Type <span class="text-danger">*</span></label>
        <select name="document_type" class="form-select" required>
          <option value="">— Select —</option>
          <option value="funeral_programme">Funeral Programme</option>
          <option value="order_of_service">Order of Service</option>
          <option value="obituary">Obituary</option>
          <option value="tribute_booklet">Tribute Booklet</option>
          <option value="other">Other</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Description</label>
        <textarea name="description" class="form-control" rows="2" maxlength="500"></textarea>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">PDF File <span class="text-danger">*</span></label>
        <input type="file" name="document_file" class="form-control" required accept=".pdf">
        <div class="form-text">PDF only · Max 25 MB</div>
      </div>

      <div class="d-flex gap-2 justify-content-end">
        <a href="<?= mg_base_url('views/member_profile.php?member_id=' . $memberId) ?>"
           class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-mg-primary">
          <i class="fa-solid fa-upload me-1"></i>Upload Document
        </button>
      </div>

    </form>
  </div>
</div>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
