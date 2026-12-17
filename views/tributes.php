<?php
/**
 * views/tributes.php — All tributes across all members
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

$memberId  = mg_clean_int($_GET['member_id'] ?? null);
$approved  = $_GET['approved'] ?? '';   // '' | '1' | '0'
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 20;

$where  = ['t.deleted_at IS NULL', 'm.deleted_at IS NULL'];
$params = [];

if ($memberId) {
    $where[]  = 't.member_id = ?';
    $params[] = $memberId;
}
if ($approved !== '') {
    $where[]  = 't.is_approved = ?';
    $params[] = (int)$approved;
}
// Viewer: only approved
if (mg_is_viewer()) {
    $where[]  = 't.is_approved = 1';
}
// Conference admin scope
if (mg_is_conference_admin()) {
    $where[]  = 'm.conference_id = ?';
    $params[] = mg_current_conference_id();
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM mg_tributes t JOIN mg_members m ON m.member_id = t.member_id $whereSQL"
);
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$paging = mg_paginate($total, $page, $perPage);

$dataStmt = $pdo->prepare(
    "SELECT t.*, m.name AS member_name, m.surname_name AS member_surname,
            m.profile_photo_path
     FROM mg_tributes t
     JOIN mg_members m ON m.member_id = t.member_id
     $whereSQL
     ORDER BY t.is_approved ASC, t.created_at DESC
     LIMIT ? OFFSET ?"
);
$dataStmt->execute(array_merge($params, [$perPage, $paging['offset']]));
$tributes = $dataStmt->fetchAll();

// Pending count for badge
$pendingCount = $pdo->query('SELECT COUNT(*) FROM mg_tributes WHERE is_approved=0 AND deleted_at IS NULL')->fetchColumn();

$pageTitle = 'Tributes';
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title">
    <i class="fa-solid fa-heart me-2"></i>Tributes
    <?php if ($pendingCount && !mg_is_viewer()): ?>
    <span class="badge bg-warning text-dark ms-2"><?= (int)$pendingCount ?> pending</span>
    <?php endif; ?>
  </h2>
</div>

<!-- Filters -->
<?php if (!mg_is_viewer()): ?>
<div class="card mg-card mb-4">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Approval Status</label>
        <select name="approved" class="form-select form-select-sm">
          <option value="">All</option>
          <option value="1" <?= $approved === '1' ? 'selected' : '' ?>>Approved</option>
          <option value="0" <?= $approved === '0' ? 'selected' : '' ?>>Pending Review</option>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-mg-primary btn-sm">Filter</button>
      </div>
      <?php if ($approved !== '' || $memberId): ?>
      <div class="col-auto">
        <a href="<?= mg_base_url('views/tributes.php') ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>
<?php endif; ?>

<p class="text-muted small mb-3"><?= number_format($total) ?> tribute<?= $total !== 1 ? 's' : '' ?></p>

<?php if ($tributes): ?>
<div class="row g-4">
  <?php foreach ($tributes as $t): ?>
  <div class="col-md-6 col-xl-4">
    <div class="card mg-card h-100 <?= !$t['is_approved'] ? 'border-warning' : '' ?>">
      <div class="card-body">

        <!-- Member link -->
        <div class="d-flex align-items-center gap-2 mb-3">
          <?php if ($t['profile_photo_path']): ?>
          <img src="<?= mg_base_url(e($t['profile_photo_path'])) ?>"
               alt="" class="rounded-circle" style="width:36px;height:36px;object-fit:cover;">
          <?php else: ?>
          <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center"
               style="width:36px;height:36px;font-size:12px;">
            <?= strtoupper(substr($t['member_name'],0,1) . substr($t['member_surname'],0,1)) ?>
          </div>
          <?php endif; ?>
          <div>
            <a href="<?= mg_base_url('views/member_profile.php?member_id=' . (int)$t['member_id']) ?>"
               class="fw-semibold text-decoration-none small">
              <?= e($t['member_name'] . ' ' . $t['member_surname']) ?>
            </a>
            <?php if (!$t['is_approved']): ?>
            <span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">Pending</span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Tribute text -->
        <blockquote class="blockquote fst-italic mb-2" style="font-size:0.9rem;line-height:1.6;">
          "<?= nl2br(e(mb_substr($t['tribute_text'], 0, 300))) ?><?= mb_strlen($t['tribute_text']) > 300 ? '…' : '' ?>"
        </blockquote>

        <footer class="blockquote-footer small">
          <?= e($t['submitted_by_name']) ?>
          <?php if ($t['submitted_by_church']): ?>, <?= e($t['submitted_by_church']) ?><?php endif; ?>
          <?php if ($t['relationship']): ?>
          <em>(<?= e($t['relationship']) ?>)</em>
          <?php endif; ?>
          <div class="text-muted" style="font-size:0.72rem;">
            <?= date('d M Y', strtotime($t['created_at'])) ?>
          </div>
        </footer>

      </div>

      <!-- Approval actions -->
      <?php if (!$t['is_approved'] && mg_is_superadmin()): ?>
      <div class="card-footer bg-warning-subtle d-flex gap-2 py-2">
        <form method="post" action="<?= mg_base_url('actions/update_tribute.php') ?>" class="d-inline">
          <input type="hidden" name="tribute_id" value="<?= (int)$t['tribute_id'] ?>">
          <input type="hidden" name="action" value="approve">
          <input type="hidden" name="return_to" value="views/tributes.php">
          <button class="btn btn-sm btn-success">
            <i class="fa-solid fa-check me-1"></i>Approve
          </button>
        </form>
        <form method="post" action="<?= mg_base_url('actions/update_tribute.php') ?>" class="d-inline"
              onsubmit="return confirmDelete('this tribute')">
          <input type="hidden" name="tribute_id" value="<?= (int)$t['tribute_id'] ?>">
          <input type="hidden" name="action" value="reject">
          <input type="hidden" name="return_to" value="views/tributes.php">
          <button class="btn btn-sm btn-outline-danger">
            <i class="fa-solid fa-times me-1"></i>Reject
          </button>
        </form>
      </div>
      <?php endif; ?>

    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="mt-4">
  <?= mg_pagination_html($paging, mg_base_url('views/tributes.php') . mg_build_query(['approved'=>$approved,'member_id'=>$memberId]) . '&') ?>
</div>

<?php else: ?>
<div class="text-center py-5 text-muted">
  <i class="fa-solid fa-heart-crack fa-4x mb-3 d-block"></i>
  No tributes found.
</div>
<?php endif; ?>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
