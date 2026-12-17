<?php
/**
 * index.php — Dashboard
 */
require_once __DIR__ . '/includes/bootstrap.php';
mg_require_login();

// If forced password change — block everything else
if (mg_must_change_password()) {
    mg_redirect('forms/change_password.php');
}

// ---- Stats ----
$totalDeceased  = $pdo->query("SELECT COUNT(*) FROM mg_members WHERE current_status='Deceased' AND deleted_at IS NULL")->fetchColumn();
$pendingApproval = $pdo->query("SELECT COUNT(*) FROM mg_deceased_details WHERE included_in_service='Pending'")->fetchColumn();

// ---- Recent deceased (last 5) ----
$recentDeceased = $pdo->query(
    "SELECT m.member_id, m.name, m.surname_name, m.conference_id,
            d.date_of_passing, d.included_in_service,
            c.conference_name
     FROM mg_members m
     JOIN mg_deceased_details d ON d.member_id = m.member_id
     LEFT JOIN mg_conferences c ON c.conference_id = m.conference_id
     WHERE m.deleted_at IS NULL
     ORDER BY d.date_of_passing DESC
     LIMIT 5"
)->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="mg-page-title mb-1">
      <i class="fa-solid fa-gauge-high me-2"></i>Dashboard
    </h2>
    <p class="text-muted small mb-0">Welcome back, <?= e(mg_current_full_name()) ?></p>
  </div>
  <?php if (!mg_is_viewer()): ?>
  <div class="d-flex gap-2">
    <a href="<?= mg_base_url('forms/add_member.php') ?>" class="btn btn-mg-primary btn-sm">
      <i class="fa-solid fa-plus me-1"></i>Add Deceased Member
    </a>
  </div>
  <?php endif; ?>
</div>

<!-- ---- Stat cards ---- -->
<div class="row g-4 mb-4">


  <div class="col-sm-6 col-xl-6">
    <div class="card mg-stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="mg-stat-icon bg-gold-soft">
          <i class="fa-solid fa-cross"></i>
        </div>
        <div>
          <div class="mg-stat-number"><?= number_format((int)$totalDeceased) ?></div>
          <div class="mg-stat-label">Deceased Members</div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-6">
    <div class="card mg-stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="mg-stat-icon bg-warning-soft">
          <i class="fa-solid fa-clock"></i>
        </div>
        <div>
          <div class="mg-stat-number"><?= (int)$pendingApproval ?></div>
          <div class="mg-stat-label">Pending Approval</div>
        </div>
      </div>
    </div>
  </div>


</div>

<!-- ---- Recent Deceased ---- -->
<div class="card mg-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="fa-solid fa-cross me-2 text-gold"></i>Recent Deceased Members</h5>
    <a href="<?= mg_base_url('views/deceased.php') ?>" class="btn btn-sm btn-outline-secondary">View All</a>
  </div>
  <div class="card-body p-0">
    <?php if ($recentDeceased): ?>
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th>Name</th>
            <th>Conference</th>
            <th>Date of Passing</th>
            <th>Service Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($recentDeceased as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['name'] . ' ' . $r['surname_name']) ?></td>
            <td><?= e($r['conference_name'] ?? '—') ?></td>
            <td><?= $r['date_of_passing'] ? date('d M Y', strtotime($r['date_of_passing'])) : '—' ?></td>
            <td>
              <?php
              $badge = match($r['included_in_service']) {
                  'Yes'     => 'bg-success',
                  'No'      => 'bg-danger',
                  'Pending' => 'bg-warning text-dark',
                  default   => 'bg-secondary',
              };
              ?>
              <span class="badge <?= $badge ?>"><?= e($r['included_in_service']) ?></span>
            </td>
            <td>
              <a href="<?= mg_base_url('views/member_profile.php?member_id=' . (int)$r['member_id']) ?>"
                 class="btn btn-sm btn-outline-primary">View</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="p-4 text-center text-muted">
      <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i>
      No deceased members recorded yet.
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
