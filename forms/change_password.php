<?php
/**
 * forms/change_password.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

$forced = mg_must_change_password();

$pageTitle = 'Change Password';
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title"><i class="fa-solid fa-key me-2"></i>Change Password</h2>
  <?php if (!$forced): ?>
  <a href="<?= mg_base_url('index.php') ?>" class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-arrow-left me-1"></i>Back
  </a>
  <?php endif; ?>
</div>

<?php if ($forced): ?>
<div class="alert alert-warning d-flex gap-2 mb-4">
  <i class="fa-solid fa-lock mt-1"></i>
  <span>You must change your password before continuing. This is required on first login.</span>
</div>
<?php endif; ?>

<div class="card mg-card" style="max-width:480px;">
  <div class="card-body">
    <form action="<?= mg_base_url('actions/change_password.php') ?>" method="post" novalidate>

      <?php if (!$forced): ?>
      <div class="mb-3">
        <label class="form-label fw-semibold">Current Password <span class="text-danger">*</span></label>
        <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
      </div>
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
        <input type="password" name="new_password" class="form-control" required
               minlength="8" autocomplete="new-password" id="newPwd">
        <div class="form-text">Minimum 8 characters.</div>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
        <input type="password" name="confirm_password" class="form-control" required
               autocomplete="new-password" id="confirmPwd">
      </div>

      <button type="submit" class="btn btn-mg-primary w-100">
        <i class="fa-solid fa-save me-1"></i>Update Password
      </button>

    </form>
  </div>
</div>

<script>
document.querySelector('form').addEventListener('submit', function (e) {
  const p1 = document.getElementById('newPwd').value;
  const p2 = document.getElementById('confirmPwd').value;
  if (p1 !== p2) {
    e.preventDefault();
    alert('Passwords do not match. Please try again.');
  }
});
</script>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
