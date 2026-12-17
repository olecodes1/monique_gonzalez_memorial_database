<?php
/**
 * views/deceased.php — Deceased member list with filters
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

// Filters
$search    = mg_clean_string($_GET['search'] ?? '', 100);
$confId    = mg_clean_int($_GET['conference_id'] ?? null);
$year      = mg_clean_int($_GET['year'] ?? null);
$status    = mg_clean_string($_GET['status'] ?? '', 20);
$component = mg_clean_string($_GET['component'] ?? '', 10);
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 24;

if (mg_is_conference_admin()) {
    $confId = mg_current_conference_id();
}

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
if ($year) {
    $where[]  = 'd.memorial_year = ?';
    $params[] = $year;
}
if ($status) {
    $where[]  = 'd.included_in_service = ?';
    $params[] = $status;
}
if ($component) {
    $where[]  = 'm.component = ?';
    $params[] = $component;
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
            m.component, m.church_name,
            d.date_of_passing, d.memorial_year, d.included_in_service,
            d.tribute_summary,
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
$years = $pdo->query('SELECT DISTINCT memorial_year FROM mg_deceased_details WHERE memorial_year IS NOT NULL ORDER BY memorial_year DESC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Deceased Members';
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title"><i class="fa-solid fa-cross me-2"></i>Deceased Members</h2>
  <?php if (!mg_is_viewer()): ?>
  <a href="<?= mg_base_url('forms/add_member.php') ?>" class="btn btn-mg-primary btn-sm">
    <i class="fa-solid fa-plus me-1"></i>Add Deceased Member
  </a>
  <?php endif; ?>
</div>

<!-- Filters -->
<div class="card mg-card mb-4">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Search</label>
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Name, church…" value="<?= e($search) ?>">
      </div>
      <?php if (!mg_is_conference_admin()): ?>
      <div class="col-md-3">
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
      <?php endif; ?>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Memorial Year</label>
        <select name="year" class="form-select form-select-sm">
          <option value="">All Years</option>
          <?php foreach ($years as $y): ?>
          <option value="<?= (int)$y ?>" <?= $year === (int)$y ? 'selected' : '' ?>><?= (int)$y ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Service Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">All</option>
          <option value="Yes"     <?= $status === 'Yes'     ? 'selected' : '' ?>>Approved</option>
          <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
          <option value="No"      <?= $status === 'No'      ? 'selected' : '' ?>>Excluded</option>
        </select>
      </div>
      <div class="col-md-1">
        <button type="submit" class="btn btn-mg-primary btn-sm w-100">Filter</button>
      </div>
      <?php if ($search || $year || $status || ($confId && !mg_is_conference_admin())): ?>
      <div class="col-auto">
        <a href="<?= mg_base_url('views/deceased.php') ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<p class="text-muted small mb-3"><?= number_format($total) ?> record<?= $total !== 1 ? 's' : '' ?> found</p>

<!-- Card grid -->
<?php if ($deceased): ?>
<div class="row g-4 mb-4">
  <?php foreach ($deceased as $d): ?>
  <div class="col-sm-6 col-md-4 col-xl-3">
    <div class="card mg-memorial-card h-100">
      <!-- Photo -->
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
        <!-- Service badge -->
        <?php
        $badgeCls = match($d['included_in_service']) {
            'Yes' => 'bg-success', 'No' => 'bg-danger', default => 'bg-warning text-dark'
        };
        ?>
        <span class="badge <?= $badgeCls ?> mg-memorial-badge"><?= e($d['included_in_service']) ?></span>
      </div>
      <div class="card-body">
        <h6 class="fw-bold mb-1"><?= e($d['surname_name'] . ', ' . $d['name']) ?></h6>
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
          "<?= e(mb_substr($d['tribute_summary'], 0, 100)) ?>…"
        </p>
        <?php endif; ?>
      </div>
      <div class="card-footer bg-transparent border-top-0 pt-0">
        <a href="<?= mg_base_url('views/member_profile.php?member_id=' . (int)$d['member_id']) ?>"
           class="btn btn-outline-primary btn-sm w-100">
          <i class="fa-solid fa-eye me-1"></i>View Profile
        </a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?= mg_pagination_html($paging, mg_base_url('views/deceased.php') . mg_build_query(['search'=>$search,'conference_id'=>$confId,'year'=>$year,'status'=>$status]) . '&') ?>
<?php else: ?>
<div class="text-center py-5 text-muted">
  <i class="fa-solid fa-inbox fa-4x mb-3 d-block"></i>
  No deceased member records found.
</div>
<?php endif; ?>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
