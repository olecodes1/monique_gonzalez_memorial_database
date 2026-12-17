<?php
/**
 * views/reports.php — Memorial reports + booklet generator
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

// Filters
$year      = mg_clean_int($_GET['year'] ?? null) ?? (int)date('Y');
$confId    = mg_clean_int($_GET['conference_id'] ?? null);
$component = mg_clean_string($_GET['component'] ?? '', 10);
$status    = mg_clean_string($_GET['status'] ?? 'Yes', 20);

if (mg_is_conference_admin()) {
    $confId = mg_current_conference_id();
}

$where  = ['m.deleted_at IS NULL', 'd.memorial_year = ?'];
$params = [$year];

if ($confId) {
    $where[]  = 'm.conference_id = ?';
    $params[] = $confId;
}
if ($component) {
    $where[]  = 'm.component = ?';
    $params[] = $component;
}
if ($status) {
    $where[]  = 'd.included_in_service = ?';
    $params[] = $status;
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT m.member_id, m.name, m.surname_name, m.preferred_name,
            m.dob, m.profile_photo_path, m.component, m.church_name,
            d.date_of_passing, d.age_at_passing, d.years_in_ypd,
            d.roles_held, d.achievements, d.tribute_summary,
            d.included_in_service, d.memorial_year,
            c.conference_name
     FROM mg_members m
     JOIN mg_deceased_details d ON d.member_id = m.member_id
     LEFT JOIN mg_conferences c ON c.conference_id = m.conference_id
     $whereSQL
     ORDER BY c.conference_name, m.surname_name, m.name"
);
$stmt->execute($params);
$records = $stmt->fetchAll();

$conferences = $pdo->query('SELECT conference_id, conference_name FROM mg_conferences ORDER BY conference_name')->fetchAll();
$availYears  = $pdo->query('SELECT DISTINCT memorial_year FROM mg_deceased_details WHERE memorial_year IS NOT NULL ORDER BY memorial_year DESC')->fetchAll(PDO::FETCH_COLUMN);

// Stats for the report header
$totalInReport = count($records);
$byConference  = [];
foreach ($records as $r) {
    $byConference[$r['conference_name'] ?? 'Unknown'][] = $r;
}

$pageTitle = 'Memorial Reports';
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h2 class="mg-page-title"><i class="fa-solid fa-file-lines me-2"></i>Memorial Reports</h2>
  <?php if ($records): ?>
  <div class="d-flex gap-2">
    <a href="<?= mg_base_url('actions/export_memorial.php') . mg_build_query(['year'=>$year,'conference_id'=>$confId,'component'=>$component,'status'=>$status]) ?>"
       target="_blank"
       class="btn btn-sm btn-mg-primary">
      <i class="fa-solid fa-print me-1"></i>Generate Printable Booklet
    </a>
  </div>
  <?php endif; ?>
</div>

<!-- Filter form -->
<div class="card mg-card mb-4">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Memorial Year <span class="text-danger">*</span></label>
        <select name="year" class="form-select form-select-sm">
          <?php foreach ($availYears as $y): ?>
          <option value="<?= (int)$y ?>" <?= $year === (int)$y ? 'selected' : '' ?>><?= (int)$y ?></option>
          <?php endforeach; ?>
          <?php if (!in_array($year, $availYears)): ?>
          <option value="<?= $year ?>" selected><?= $year ?></option>
          <?php endif; ?>
        </select>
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
        <label class="form-label small fw-semibold">Component</label>
        <select name="component" class="form-select form-select-sm">
          <option value="">All</option>
          <?php foreach (['MB' => 'Mite Box', 'AS' => 'Amos Society', 'Y' => 'Youth', 'YA' => 'Young Adults'] as $v => $l): ?>
          <option value="<?= $v ?>" <?= $component === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Service Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="Yes"     <?= $status === 'Yes'     ? 'selected' : '' ?>>Approved</option>
          <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
          <option value=""        <?= $status === ''        ? 'selected' : '' ?>>All</option>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-mg-primary btn-sm">Generate</button>
      </div>
    </form>
  </div>
</div>

<!-- Report summary -->
<?php if ($records): ?>
<div class="alert alert-info d-flex gap-3 align-items-center mb-4">
  <i class="fa-solid fa-dove fa-2x"></i>
  <div>
    <strong>Monique Gonzalez Memorial Service — <?= $year ?></strong><br>
    <?= $totalInReport ?> member<?= $totalInReport !== 1 ? 's' : '' ?> to be honoured
    <?= $confId ? ' from ' . e($conferences[array_search($confId, array_column($conferences,'conference_id'))]['conference_name'] ?? '') : '' ?>
  </div>
</div>

<!-- Report grouped by conference -->
<?php foreach ($byConference as $confName => $confRecords): ?>
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0">
      <i class="fa-solid fa-church me-2 text-gold"></i>
      <?= e($confName) ?>
      <span class="badge bg-secondary ms-2"><?= count($confRecords) ?></span>
    </h5>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-sm mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th></th>
            <th>Name</th>
            <th>Church</th>
            <th>Component</th>
            <th>Date of Passing</th>
            <th>Age</th>
            <th>Years in YPD</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($confRecords as $r): ?>
          <tr>
            <td style="width:40px;">
              <?php if ($r['profile_photo_path']): ?>
              <img src="<?= mg_base_url(e($r['profile_photo_path'])) ?>"
                   class="rounded-circle" alt=""
                   style="width:32px;height:32px;object-fit:cover;">
              <?php else: ?>
              <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center"
                   style="width:32px;height:32px;font-size:11px;">
                <?= strtoupper(substr($r['name'],0,1) . substr($r['surname_name'],0,1)) ?>
              </div>
              <?php endif; ?>
            </td>
            <td class="fw-semibold">
              <?= e($r['surname_name'] . ', ' . $r['name']) ?>
              <?php if ($r['preferred_name']): ?>
              <small class="text-muted">"<?= e($r['preferred_name']) ?>"</small>
              <?php endif; ?>
            </td>
            <td class="small"><?= e($r['church_name'] ?? '—') ?></td>
            <td><span class="badge bg-secondary"><?= e($r['component'] ?? '—') ?></span></td>
            <td><?= $r['date_of_passing'] ? date('d M Y', strtotime($r['date_of_passing'])) : '—' ?></td>
            <td><?= $r['age_at_passing'] ?? '—' ?></td>
            <td><?= $r['years_in_ypd'] ? $r['years_in_ypd'] . ' yrs' : '—' ?></td>
            <td>
              <?php $bc = match($r['included_in_service']){ 'Yes'=>'bg-success','No'=>'bg-danger',default=>'bg-warning text-dark'}; ?>
              <span class="badge <?= $bc ?>"><?= e($r['included_in_service']) ?></span>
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
  </div>
</div>
<?php endforeach; ?>

<?php else: ?>
<div class="text-center py-5 text-muted">
  <i class="fa-solid fa-file-circle-question fa-4x mb-3 d-block"></i>
  No records found for the selected filters.<br>
  <small>Adjust the year or approval status.</small>
</div>
<?php endif; ?>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
