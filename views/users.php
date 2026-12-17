<?php
/**
 * views/users.php — Manage system administrators (superadmin only)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role('superadmin');

$users = $pdo->query(
    'SELECT u.*, c.conference_name
     FROM mg_users u
     LEFT JOIN mg_conferences c ON c.conference_id = u.conference_id
     ORDER BY u.role, u.username'
)->fetchAll();

$currentId = mg_current_user_id();

$pageTitle = 'System Administrators';
require_once MG_INCLUDES . '/header.php';
?>

<div class="mb-4">
  <h2 class="mg-page-title mb-1">
    <i class="fa-solid fa-user-shield me-2"></i>System Administrators
  </h2>
  <p class="text-muted small mb-0">View all admin accounts and add new system administrators.</p>
</div>

<div class="row g-4">

  <!-- Existing users -->
  <div class="col-lg-7">
    <div class="card mg-card h-100">
      <div class="card-header">
        <h5 class="mb-0"><i class="fa-solid fa-users-gear me-2 text-gold"></i>Admin Accounts</h5>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Username</th>
                <th>Full Name</th>
                <th>Role</th>
                <th>Last Login</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td class="fw-semibold"><?= e($u['username']) ?></td>
                <td>
                  <?= e($u['full_name'] ?? '—') ?>
                  <?php if (!empty($u['email'])): ?>
                  <div class="small text-muted"><?= e($u['email']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge <?= $u['role'] === 'superadmin' ? 'bg-primary' : 'bg-secondary' ?>">
                    <?= e($u['role']) ?>
                  </span>
                  <?php if ((int)$u['must_change_password'] === 1): ?>
                  <span class="badge bg-warning text-dark ms-1" title="Must change password on next login">Must change password</span>
                  <?php endif; ?>
                </td>
                <td class="small text-muted">
                  <?= $u['last_login_at'] ? date('d M Y H:i', strtotime($u['last_login_at'])) : 'Never' ?>
                </td>
                <td class="text-end">
                  <?php if ((int)$u['user_id'] !== $currentId): ?>
                  <form method="post" action="<?= mg_base_url('actions/process_user.php') ?>"
                        onsubmit="return confirmDelete('user <?= e($u['username']) ?>')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                      <i class="fa-solid fa-trash fa-xs me-1"></i>Remove
                    </button>
                  </form>
                  <?php else: ?>
                  <span class="small text-muted">You</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Add new admin -->
  <div class="col-lg-5">
    <div class="card mg-card h-100">
      <div class="card-header">
        <h5 class="mb-0"><i class="fa-solid fa-user-plus me-2 text-gold"></i>Add System Administrator</h5>
      </div>
      <div class="card-body">
        <form method="post" action="<?= mg_base_url('actions/process_user.php') ?>" novalidate>
          <input type="hidden" name="action" value="create">

          <div class="mb-3">
            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
            <input type="text" name="username" class="form-control" required maxlength="80"
                   pattern="[A-Za-z0-9._\-]{3,80}" placeholder="e.g. jsmith">
            <div class="form-text">3&ndash;80 characters. Letters, numbers, dot, dash and underscore.</div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="full_name" class="form-control" required maxlength="255">
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" maxlength="255">
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
            <input type="password" name="password" class="form-control" required minlength="8"
                   autocomplete="new-password">
            <div class="form-text">Minimum 8 characters. The admin must change it on first login.</div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
            <input type="password" name="confirm_password" class="form-control" required
                   autocomplete="new-password">
          </div>

          <button type="submit" class="btn btn-mg-primary w-100">
            <i class="fa-solid fa-user-plus me-1"></i>Add Administrator
          </button>
        </form>
      </div>
    </div>
  </div>

</div>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
