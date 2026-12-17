<?php
/**
 * views/member_profile.php — Full memorial profile for a deceased member
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

$memberId = mg_clean_int($_GET['member_id'] ?? null);
if (!$memberId) {
    mg_flash('error', 'No member specified.');
    mg_redirect('views/deceased.php');
}

// Fetch member + deceased details
$stmt = $pdo->prepare(
    "SELECT m.*, d.*,
            c.conference_name,
            d.detail_id,
            d.date_of_passing, d.place_of_passing, d.cause_of_passing,
            d.date_of_funeral, d.place_of_funeral, d.officiating_minister,
            d.age_at_passing, d.years_in_ypd, d.roles_held, d.achievements,
            d.tribute_summary, d.memorial_year, d.included_in_service
     FROM mg_members m
     LEFT JOIN mg_deceased_details d ON d.member_id = m.member_id
     LEFT JOIN mg_conferences c ON c.conference_id = m.conference_id
     WHERE m.member_id = ? AND m.deleted_at IS NULL"
);
$stmt->execute([$memberId]);
$member = $stmt->fetch();

if (!$member) {
    mg_flash('error', 'Member not found.');
    mg_redirect('views/deceased.php');
}

// Media
$media = $pdo->prepare(
    'SELECT * FROM mg_media WHERE member_id = ? AND deleted_at IS NULL ORDER BY uploaded_at DESC'
);
$media->execute([$memberId]);
$mediaItems = $media->fetchAll();

// Documents
$docs = $pdo->prepare(
    'SELECT * FROM mg_documents WHERE member_id = ? AND deleted_at IS NULL ORDER BY uploaded_at DESC'
);
$docs->execute([$memberId]);
$documents = $docs->fetchAll();

// Tributes (approved only for viewers; all for admins)
$tributeWhere = mg_is_viewer() ? 'AND t.is_approved = 1' : '';
$tribStmt = $pdo->prepare(
    "SELECT * FROM mg_tributes t
     WHERE t.member_id = ? AND t.deleted_at IS NULL $tributeWhere
     ORDER BY t.created_at DESC"
);
$tribStmt->execute([$memberId]);
$tributes = $tribStmt->fetchAll();

$pageTitle = $member['name'] . ' ' . $member['surname_name'] . ' — Memorial Profile';
require_once MG_INCLUDES . '/header.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="<?= mg_base_url('views/deceased.php') ?>">Deceased</a></li>
    <li class="breadcrumb-item active"><?= e($member['name'] . ' ' . $member['surname_name']) ?></li>
  </ol>
</nav>

<!-- Action buttons -->
<?php if (!mg_is_viewer()): ?>
<div class="d-flex gap-2 mb-4 flex-wrap">
  <a href="<?= mg_base_url('forms/mark_deceased.php?member_id=' . $memberId) ?>"
     class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-pen me-1"></i>Edit Deceased Details
  </a>
  <a href="<?= mg_base_url('forms/add_media.php?member_id=' . $memberId) ?>"
     class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-camera me-1"></i>Add Media
  </a>
  <a href="<?= mg_base_url('forms/add_document.php?member_id=' . $memberId) ?>"
     class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-file-pdf me-1"></i>Add Document
  </a>
  <a href="<?= mg_base_url('forms/add_tribute.php?member_id=' . $memberId) ?>"
     class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-heart me-1"></i>Add Tribute
  </a>
  <?php if (mg_is_superadmin() && $member['included_in_service'] === 'Pending'): ?>
  <form method="post" action="<?= mg_base_url('actions/process_deceased.php') ?>" class="d-inline">
    <input type="hidden" name="member_id" value="<?= $memberId ?>">
    <input type="hidden" name="date_of_passing" value="<?= e($member['date_of_passing']) ?>">
    <input type="hidden" name="memorial_year" value="<?= (int)$member['memorial_year'] ?>">
    <input type="hidden" name="included_in_service" value="Yes">
    <button class="btn btn-sm btn-success">
      <i class="fa-solid fa-check me-1"></i>Approve for Service
    </button>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- === MEMORIAL CARD === -->
<div class="card mg-card mb-4">
  <div class="card-body">
    <div class="row align-items-start g-4">

      <!-- Photo column -->
      <div class="col-md-3 text-center">
        <?php if ($member['profile_photo_path']): ?>
        <img src="<?= mg_base_url(e($member['profile_photo_path'])) ?>"
             alt="<?= e($member['name'] . ' ' . $member['surname_name']) ?>"
             class="img-fluid rounded shadow mb-3"
             style="max-height:280px;width:100%;object-fit:cover;">
        <?php else: ?>
        <div class="bg-secondary rounded d-flex align-items-center justify-content-center text-white mb-3"
             style="height:200px;font-size:4rem;">
          <?= strtoupper(substr($member['name'],0,1) . substr($member['surname_name'],0,1)) ?>
        </div>
        <?php endif; ?>

        <?php
        $badgeCls = match($member['included_in_service'] ?? 'Pending') {
            'Yes' => 'bg-success', 'No' => 'bg-danger', default => 'bg-warning text-dark'
        };
        ?>
        <span class="badge <?= $badgeCls ?> fs-6 px-3 py-2">
          <?= e($member['included_in_service'] ?? 'Pending') ?>
        </span>
        <?php if ($member['memorial_year']): ?>
        <div class="text-muted small mt-1">Memorial <?= (int)$member['memorial_year'] ?></div>
        <?php endif; ?>
      </div>

      <!-- Details column -->
      <div class="col-md-9">
        <h2 class="mg-profile-name">
          <?= e($member['name'] . ' ' . $member['surname_name']) ?>
          <?php if ($member['preferred_name']): ?>
          <small class="text-muted fs-5">"<?= e($member['preferred_name']) ?>"</small>
          <?php endif; ?>
        </h2>

        <div class="row g-2 mt-1 mb-3">
          <?php if ($member['dob']): ?>
          <div class="col-auto">
            <span class="badge bg-light text-dark border">
              <i class="fa-solid fa-cake-candles me-1"></i>
              Born <?= date('d M Y', strtotime($member['dob'])) ?>
            </span>
          </div>
          <?php endif; ?>
          <?php if ($member['date_of_passing']): ?>
          <div class="col-auto">
            <span class="badge bg-dark">
              <i class="fa-solid fa-cross me-1"></i>
              Passed <?= date('d M Y', strtotime($member['date_of_passing'])) ?>
            </span>
          </div>
          <?php endif; ?>
          <?php if ($member['age_at_passing']): ?>
          <div class="col-auto">
            <span class="badge bg-secondary">Age <?= (int)$member['age_at_passing'] ?></span>
          </div>
          <?php endif; ?>
          <?php if ($member['component']): ?>
          <div class="col-auto">
            <span class="badge bg-primary"><?= e($member['component']) ?></span>
          </div>
          <?php endif; ?>
        </div>

        <!-- Info table -->
        <div class="row g-3">
          <div class="col-md-6">
            <table class="table table-sm table-borderless small mb-0">
              <tr><th class="text-muted" style="width:40%">Church</th>
                  <td><?= e($member['church_name'] ?? '—') ?></td></tr>
              <tr><th class="text-muted">Conference</th>
                  <td><?= e($member['conference_name'] ?? '—') ?></td></tr>
              <tr><th class="text-muted">Area</th>
                  <td><?= e($member['area_name'] ?? '—') ?></td></tr>
              <tr><th class="text-muted">Joined YPD</th>
                  <td><?= e($member['joined_ypd'] ?? '—') ?></td></tr>
              <tr><th class="text-muted">Years in YPD</th>
                  <td><?= $member['years_in_ypd'] ? (int)$member['years_in_ypd'] . ' years' : '—' ?></td></tr>
            </table>
          </div>
          <div class="col-md-6">
            <table class="table table-sm table-borderless small mb-0">
              <tr><th class="text-muted" style="width:45%">Place of Passing</th>
                  <td><?= e($member['place_of_passing'] ?? '—') ?></td></tr>
              <tr><th class="text-muted">Date of Funeral</th>
                  <td><?= $member['date_of_funeral'] ? date('d M Y', strtotime($member['date_of_funeral'])) : '—' ?></td></tr>
              <tr><th class="text-muted">Place of Funeral</th>
                  <td><?= e($member['place_of_funeral'] ?? '—') ?></td></tr>
              <tr><th class="text-muted">Officiating</th>
                  <td><?= e($member['officiating_minister'] ?? '—') ?></td></tr>
              <tr><th class="text-muted">Member No.</th>
                  <td><?= e($member['member_no'] ?? '—') ?></td></tr>
            </table>
          </div>
        </div>
      </div>

    </div><!-- /row -->
  </div>
</div>

<!-- === TRIBUTE SUMMARY === -->
<?php if ($member['tribute_summary']): ?>
<div class="card mg-card mb-4 border-start border-4 border-gold">
  <div class="card-body">
    <h5 class="mb-3"><i class="fa-solid fa-quote-left me-2 text-gold"></i>Official Tribute</h5>
    <blockquote class="blockquote fst-italic mb-0" style="font-size:1.05rem;line-height:1.7;">
      <?= nl2br(e($member['tribute_summary'])) ?>
    </blockquote>
  </div>
</div>
<?php endif; ?>

<!-- === ROLES & ACHIEVEMENTS === -->
<?php if ($member['roles_held'] || $member['achievements']): ?>
<div class="row g-4 mb-4">
  <?php if ($member['roles_held']): ?>
  <div class="col-md-6">
    <div class="card mg-card h-100">
      <div class="card-header"><h6 class="mb-0"><i class="fa-solid fa-medal me-2"></i>Roles Held</h6></div>
      <div class="card-body small"><?= nl2br(e($member['roles_held'])) ?></div>
    </div>
  </div>
  <?php endif; ?>
  <?php if ($member['achievements']): ?>
  <div class="col-md-6">
    <div class="card mg-card h-100">
      <div class="card-header"><h6 class="mb-0"><i class="fa-solid fa-star me-2"></i>Achievements</h6></div>
      <div class="card-body small"><?= nl2br(e($member['achievements'])) ?></div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- === MEDIA GALLERY === -->
<?php if ($mediaItems): ?>
<div class="card mg-card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="fa-solid fa-images me-2"></i>Gallery</h5>
    <?php if (!mg_is_viewer()): ?>
    <a href="<?= mg_base_url('forms/add_media.php?member_id=' . $memberId) ?>"
       class="btn btn-sm btn-outline-secondary">
      <i class="fa-solid fa-plus me-1"></i>Add
    </a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <div class="row g-2">
    <?php foreach ($mediaItems as $mi): ?>
      <div class="col-6 col-md-3">
        <?php if ($mi['media_type'] === 'image'): ?>
        <a href="<?= mg_base_url(e($mi['file_path'])) ?>" data-bs-toggle="tooltip" title="<?= e($mi['title']) ?>">
          <img src="<?= mg_base_url(e($mi['file_path'])) ?>"
               alt="<?= e($mi['title']) ?>"
               class="img-fluid rounded" style="height:140px;width:100%;object-fit:cover;">
        </a>
        <?php else: ?>
        <div class="bg-dark rounded d-flex align-items-center justify-content-center text-white"
             style="height:140px;">
          <div class="text-center">
            <i class="fa-solid fa-film fa-2x mb-1 d-block"></i>
            <small><?= e($mi['title']) ?></small>
          </div>
        </div>
        <?php endif; ?>
        <?php if ($mi['caption']): ?>
        <p class="small text-muted mt-1 mb-0"><?= e(mb_substr($mi['caption'],0,60)) ?></p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- === DOCUMENTS === -->
<?php if ($documents): ?>
<div class="card mg-card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="fa-solid fa-file-lines me-2"></i>Documents</h5>
    <?php if (!mg_is_viewer()): ?>
    <a href="<?= mg_base_url('forms/add_document.php?member_id=' . $memberId) ?>"
       class="btn btn-sm btn-outline-secondary">
      <i class="fa-solid fa-plus me-1"></i>Upload
    </a>
    <?php endif; ?>
  </div>
  <div class="card-body p-0">
    <ul class="list-group list-group-flush">
    <?php foreach ($documents as $doc): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center">
        <div>
          <i class="fa-solid fa-file-pdf text-danger me-2"></i>
          <strong><?= e($doc['title']) ?></strong>
          <span class="badge bg-secondary ms-2"><?= e(str_replace('_',' ', $doc['document_type'])) ?></span>
          <?php if ($doc['description']): ?>
          <div class="small text-muted"><?= e($doc['description']) ?></div>
          <?php endif; ?>
        </div>
        <a href="<?= mg_base_url(e($doc['file_path'])) ?>" target="_blank"
           class="btn btn-sm btn-outline-primary">
          <i class="fa-solid fa-download me-1"></i>Open
        </a>
      </li>
    <?php endforeach; ?>
    </ul>
  </div>
</div>
<?php endif; ?>

<!-- === TRIBUTES === -->
<div class="card mg-card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">
      <i class="fa-solid fa-heart me-2 text-gold"></i>Tributes
      <?php if ($tributes): ?>
      <span class="badge bg-secondary ms-1"><?= count($tributes) ?></span>
      <?php endif; ?>
    </h5>
    <a href="<?= mg_base_url('forms/add_tribute.php?member_id=' . $memberId) ?>"
       class="btn btn-sm btn-outline-secondary">
      <i class="fa-solid fa-plus me-1"></i>Add Tribute
    </a>
  </div>
  <div class="card-body">
    <?php if ($tributes): ?>
      <?php foreach ($tributes as $t): ?>
      <div class="mg-tribute-block mb-4">
        <blockquote class="blockquote fst-italic mb-1">
          "<?= nl2br(e($t['tribute_text'])) ?>"
        </blockquote>
        <footer class="blockquote-footer">
          <?= e($t['submitted_by_name']) ?>
          <?php if ($t['submitted_by_church']): ?>, <?= e($t['submitted_by_church']) ?><?php endif; ?>
          <?php if ($t['relationship']): ?>
          <span class="text-muted">(<?= e($t['relationship']) ?>)</span>
          <?php endif; ?>
          <?php if (!$t['is_approved'] && !mg_is_viewer()): ?>
          <span class="badge bg-warning text-dark ms-2">Pending approval</span>
          <?php endif; ?>
        </footer>
        <?php if (!mg_is_viewer() && !$t['is_approved'] && mg_is_superadmin()): ?>
        <form method="post" action="<?= mg_base_url('actions/update_tribute.php') ?>" class="mt-1">
          <input type="hidden" name="tribute_id" value="<?= (int)$t['tribute_id'] ?>">
          <input type="hidden" name="action" value="approve">
          <button class="btn btn-sm btn-success">
            <i class="fa-solid fa-check me-1"></i>Approve
          </button>
        </form>
        <?php endif; ?>
      </div>
      <hr class="my-3">
      <?php endforeach; ?>
    <?php else: ?>
    <p class="text-muted text-center py-3">No tributes yet. Be the first to add one.</p>
    <?php endif; ?>
  </div>
</div>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
