<?php
/**
 * public/deceased.php — Public list of remembered (deceased) members
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$search  = mg_clean_string($_GET['search'] ?? '', 100);
$confId  = mg_clean_int($_GET['conference_id'] ?? null);
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$where  = ['m.deleted_at IS NULL', "m.current_status = 'Deceased'"];
$params = [];

if ($search !== '') {
    $where[]  = '(m.name LIKE ? OR m.surname_name LIKE ? OR m.church_name LIKE ?)';
    $like     = '%' . $search . '%';
    $params   = array_merge($params, [$like, $like, $like]);
}
if ($confId) {
    $where[]  = 'm.conference_id = ?';
    $params[] = $confId;
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM mg_members m
     JOIN mg_deceased_details d ON d.member_id = m.member_id
     $whereSQL"
);
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$paging = mg_paginate($total, $page, $perPage);

$dataStmt = $pdo->prepare(
    "SELECT m.member_id, m.name, m.surname_name, m.profile_photo_path,
            m.church_name, m.component,
            d.date_of_passing, d.tribute_summary,
            c.conference_name
     FROM mg_members m
     JOIN mg_deceased_details d ON d.member_id = m.member_id
     LEFT JOIN mg_conferences c ON c.conference_id = m.conference_id
     $whereSQL
     ORDER BY d.date_of_passing DESC, m.surname_name
     LIMIT ? OFFSET ?"
);
$dataStmt->execute(array_merge($params, [$perPage, $paging['offset']]));
$deceased = $dataStmt->fetchAll();

$conferences = $pdo->query('SELECT conference_id, conference_name FROM mg_conferences ORDER BY conference_name')->fetchAll();

$pageTitle    = 'Remembered Members';
$publicActive = 'deceased';
require_once MG_INCLUDES . '/public_header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb small mb-0">
    <li class="breadcrumb-item"><a href="<?= mg_base_url('public/index.php') ?>">Home</a></li>
    <li class="breadcrumb-item active">Remembered</li>
  </ol>
</nav>

<div class="mb-4">
  <h2 class="mg-page-title mb-1"><i class="fa-solid fa-cross me-2 text-gold"></i>Remembered Members</h2>
  <p class="text-muted small mb-0">In loving memory of our members who have gone on to glory.</p>
</div>

<!-- Filters -->
<div class="card mg-card mb-4">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label small fw-semibold">Search</label>
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Name or church&hellip;" value="<?= e($search) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Conference</label>
        <select name="conference_id" class="form-select form-select-sm">
          <option value="">All Conferences</option>
          <?php foreach ($conferences as $c): ?>
          <option value="<?= (int)$c['conference_id'] ?>"
            <?= ((int)$confId === (int)$c['conference_id']) ? 'selected' : '' ?>>
            <?= e($c['conference_name']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-mg-primary btn-sm">Filter</button>
      </div>
      <?php if ($search || $confId): ?>
      <div class="col-auto">
        <a href="<?= mg_base_url('public/deceased.php') ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<p class="text-muted small mb-3"><?= number_format($total) ?> remembered member<?= $total !== 1 ? 's' : '' ?></p>

<?php if ($deceased): ?>
<div class="row g-4 mb-4">
  <?php foreach ($deceased as $d): ?>
  <div class="col-sm-6 col-md-4 col-xl-3">
    <div class="card mg-memorial-card h-100">
      <div class="mg-memorial-photo-wrap">
        <?php if ($d['profile_photo_path']): ?>
        <img src="<?= mg_base_url(e($d['profile_photo_path'])) ?>"
             alt="<?= e($d['name'] . ' ' . $d['surname_name']) ?>"
             class="mg-memorial-photo">
        <?php else: ?>
        <div class="mg-memorial-photo-placeholder">
          <i class="fa-solid fa-user fa-3x"></i>
        </div>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <h6 class="fw-bold mb-1"><?= e($d['name'] . ' ' . $d['surname_name']) ?></h6>
        <p class="small text-muted mb-1">
          <?= e($d['conference_name'] ?? '—') ?><br>
          <?= e($d['church_name'] ?? '') ?>
        </p>
        <?php if ($d['date_of_passing']): ?>
        <p class="small mb-1">
          <i class="fa-solid fa-calendar-xmark me-1 text-gold"></i>
          <?= date('d M Y', strtotime($d['date_of_passing'])) ?>
        </p>
        <?php endif; ?>
        <?php if ($d['tribute_summary']): ?>
        <p class="small text-muted fst-italic mt-2 mb-0" style="line-height:1.4;">
          "<?= e(mb_substr($d['tribute_summary'], 0, 100)) ?>&hellip;"
        </p>
        <?php endif; ?>
      </div>
      <div class="card-footer bg-transparent border-top-0 pt-0">
        <a href="<?= mg_base_url('public/memorial.php?member_id=' . (int)$d['member_id']) ?>"
           class="btn btn-outline-primary btn-sm w-100">
          <i class="fa-solid fa-heart me-1"></i>Visit Memorial
        </a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?= mg_pagination_html($paging, mg_base_url('public/deceased.php') . mg_build_query(['search' => $search, 'conference_id' => $confId]) . '&') ?>
<?php else: ?>
<div class="text-center py-5 text-muted">
  <i class="fa-solid fa-dove fa-4x mb-3 d-block text-gold"></i>
  No remembered members found.
</div>
<?php endif; ?>

<?php require_once MG_INCLUDES . '/public_footer.php'; ?>
