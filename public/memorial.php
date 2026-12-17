<?php
/**
 * public/memorial.php — Public memorial profile for a deceased member
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$memberId = mg_clean_int($_GET['member_id'] ?? null);
if (!$memberId) {
    mg_redirect('public/deceased.php');
}

$stmt = $pdo->prepare(
    "SELECT m.*, d.detail_id,
            d.date_of_passing, d.place_of_passing,
            d.date_of_funeral, d.place_of_funeral, d.officiating_minister,
            d.age_at_passing, d.years_in_ypd, d.roles_held, d.achievements,
            d.tribute_summary, d.memorial_year,
            c.conference_name
     FROM mg_members m
     LEFT JOIN mg_deceased_details d ON d.member_id = m.member_id
     LEFT JOIN mg_conferences c ON c.conference_id = m.conference_id
     WHERE m.member_id = ? AND m.current_status = 'Deceased' AND m.deleted_at IS NULL"
);
$stmt->execute([$memberId]);
$member = $stmt->fetch();

if (!$member) {
    mg_flash('error', 'Memorial profile not found.');
    mg_redirect('public/deceased.php');
}

// Media
$mediaStmt = $pdo->prepare(
    'SELECT * FROM mg_media WHERE member_id = ? AND deleted_at IS NULL ORDER BY uploaded_at DESC'
);
$mediaStmt->execute([$memberId]);
$mediaItems = $mediaStmt->fetchAll();

// Documents
$docStmt = $pdo->prepare(
    'SELECT * FROM mg_documents WHERE member_id = ? AND deleted_at IS NULL ORDER BY uploaded_at DESC'
);
$docStmt->execute([$memberId]);
$documents = $docStmt->fetchAll();

// Approved condolences only
$tribStmt = $pdo->prepare(
    "SELECT * FROM mg_tributes t
     WHERE t.member_id = ? AND t.deleted_at IS NULL AND t.is_approved = 1
     ORDER BY t.created_at DESC"
);
$tribStmt->execute([$memberId]);
$tributes = $tribStmt->fetchAll();

$districtName  = $GLOBALS['mg_config']['public']['district_name'] ?? '19th Episcopal District YPD';
$encouragement = $GLOBALS['mg_config']['public']['encouragement'] ?? '';
$fullName      = $member['name'] . ' ' . $member['surname_name'];

$pageTitle    = $fullName . ' — In Loving Memory';
$publicActive = 'deceased';
require_once MG_INCLUDES . '/public_header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb small mb-0">
    <li class="breadcrumb-item"><a href="<?= mg_base_url('public/index.php') ?>">Home</a></li>
    <li class="breadcrumb-item"><a href="<?= mg_base_url('public/deceased.php') ?>">Remembered</a></li>
    <li class="breadcrumb-item active"><?= e($fullName) ?></li>
  </ol>
</nav>

<!-- === MEMORIAL HEADER === -->
<div class="card mg-card mb-4">
  <div class="card-body">
    <div class="row align-items-start g-4">

      <div class="col-md-3 text-center">
        <?php if ($member['profile_photo_path']): ?>
        <img src="<?= mg_base_url(e($member['profile_photo_path'])) ?>"
             alt="<?= e($fullName) ?>"
             class="img-fluid rounded shadow mb-3"
             style="max-height:300px;width:100%;object-fit:cover;">
        <?php else: ?>
        <div class="bg-secondary rounded d-flex align-items-center justify-content-center text-white mb-3"
             style="height:220px;font-size:4rem;">
          <?= strtoupper(substr($member['name'], 0, 1) . substr($member['surname_name'], 0, 1)) ?>
        </div>
        <?php endif; ?>
        <?php if ($member['memorial_year']): ?>
        <div class="text-muted small">Memorial <?= (int)$member['memorial_year'] ?></div>
        <?php endif; ?>
      </div>

      <div class="col-md-9">
        <h2 class="mg-profile-name">
          <?= e($fullName) ?>
          <?php if ($member['preferred_name']): ?>
          <small class="text-muted fs-5">"<?= e($member['preferred_name']) ?>"</small>
          <?php endif; ?>
        </h2>

        <div class="d-flex flex-wrap gap-2 mb-3">
          <?php if ($member['dob']): ?>
          <span class="badge bg-light text-dark border">
            <i class="fa-solid fa-cake-candles me-1"></i>
            Born <?= date('d M Y', strtotime($member['dob'])) ?>
          </span>
          <?php endif; ?>
          <?php if ($member['date_of_passing']): ?>
          <span class="badge bg-dark">
            <i class="fa-solid fa-cross me-1"></i>
            Passed on <?= date('d M Y', strtotime($member['date_of_passing'])) ?>
          </span>
          <?php endif; ?>
          <?php if ($member['age_at_passing']): ?>
          <span class="badge bg-secondary">Age <?= (int)$member['age_at_passing'] ?></span>
          <?php endif; ?>
          <?php if ($member['component']): ?>
          <span class="badge bg-primary"><?= e($member['component']) ?></span>
          <?php endif; ?>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <table class="table table-sm table-borderless small mb-0">
              <tr><th class="text-muted" style="width:42%">Church</th>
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
              <tr><th class="text-muted">Officiating Minister</th>
                  <td><?= e($member['officiating_minister'] ?? '—') ?></td></tr>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- === DESCRIPTION / OFFICIAL TRIBUTE === -->
<?php if ($member['tribute_summary']): ?>
<div class="card mg-card mb-4 border-start border-4 border-gold">
  <div class="card-body">
    <h5 class="mb-3"><i class="fa-solid fa-quote-left me-2 text-gold"></i>A Life to Remember</h5>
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
      <div class="card-header"><h6 class="mb-0"><i class="fa-solid fa-medal me-2 text-gold"></i>Roles Held</h6></div>
      <div class="card-body small"><?= nl2br(e($member['roles_held'])) ?></div>
    </div>
  </div>
  <?php endif; ?>
  <?php if ($member['achievements']): ?>
  <div class="col-md-6">
    <div class="card mg-card h-100">
      <div class="card-header"><h6 class="mb-0"><i class="fa-solid fa-star me-2 text-gold"></i>Achievements</h6></div>
      <div class="card-body small"><?= nl2br(e($member['achievements'])) ?></div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- === MESSAGE OF ENCOURAGEMENT === -->
<?php if ($encouragement): ?>
<div class="card mg-card mg-encouragement mb-4">
  <div class="card-body">
    <h5 class="mb-2"><i class="fa-solid fa-hands-praying me-2 text-gold"></i>
      A Message of Encouragement from the <?= e($districtName) ?>
    </h5>
    <p class="fst-italic mb-0"><?= e($encouragement) ?></p>
  </div>
</div>
<?php endif; ?>

<!-- === PHOTO GALLERY === -->
<?php if ($mediaItems): ?>
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0"><i class="fa-solid fa-images me-2 text-gold"></i>Photos &amp; Memories</h5>
  </div>
  <div class="card-body">
    <div class="row g-3">
      <?php foreach ($mediaItems as $mi): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <div class="mg-gallery-card h-100">
          <?php if ($mi['media_type'] === 'image'): ?>
          <a href="<?= mg_base_url(e($mi['file_path'])) ?>" target="_blank" rel="noopener">
            <img src="<?= mg_base_url(e($mi['file_path'])) ?>"
                 alt="<?= e($mi['title']) ?>"
                 class="img-fluid rounded" style="height:170px;width:100%;object-fit:cover;">
          </a>
          <?php else: ?>
          <video controls preload="metadata" class="w-100 rounded" style="height:170px;object-fit:cover;background:#111;">
            <source src="<?= mg_base_url(e($mi['file_path'])) ?>">
          </video>
          <?php endif; ?>
          <div class="p-2">
            <div class="fw-semibold small"><?= e($mi['title']) ?></div>
            <?php if ($mi['category']): ?>
            <span class="badge bg-secondary" style="font-size:0.65rem;"><?= e($mi['category']) ?></span>
            <?php endif; ?>
            <?php if ($mi['caption']): ?>
            <p class="small text-muted mt-1 mb-0"><?= e(mb_substr($mi['caption'], 0, 120)) ?></p>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- === DOCUMENTS === -->
<?php if ($documents): ?>
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0"><i class="fa-solid fa-file-lines me-2 text-gold"></i>Documents</h5>
  </div>
  <div class="card-body p-0">
    <ul class="list-group list-group-flush">
      <?php foreach ($documents as $doc): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <i class="fa-solid fa-file-pdf text-danger me-2"></i>
          <strong><?= e($doc['title']) ?></strong>
          <span class="badge bg-secondary ms-2"><?= e(ucwords(str_replace('_', ' ', $doc['document_type']))) ?></span>
          <?php if ($doc['description']): ?>
          <div class="small text-muted"><?= e($doc['description']) ?></div>
          <?php endif; ?>
        </div>
        <a href="<?= mg_base_url(e($doc['file_path'])) ?>" target="_blank" rel="noopener"
           class="btn btn-sm btn-outline-primary">
          <i class="fa-solid fa-file-pdf me-1"></i>Open
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
<?php endif; ?>

<!-- === CONDOLENCES === -->
<div class="card mg-card mb-4" id="condolences">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">
      <i class="fa-solid fa-heart me-2 text-gold"></i>Condolences
      <?php if ($tributes): ?>
      <span class="badge bg-secondary ms-1"><?= count($tributes) ?></span>
      <?php endif; ?>
    </h5>
  </div>
  <div class="card-body">
    <?php if ($tributes): ?>
    <div class="mg-condolence-rotator" data-condolence-rotator>
      <?php foreach ($tributes as $t): ?>
      <div class="mg-condolence-slide">
        <div class="mg-tribute-block">
          <blockquote class="blockquote fst-italic mb-2">
            &ldquo;<?= nl2br(e($t['tribute_text'])) ?>&rdquo;
          </blockquote>
          <footer class="blockquote-footer">
            <?= e($t['submitted_by_name']) ?>
            <?php if ($t['submitted_by_church']): ?>, <?= e($t['submitted_by_church']) ?><?php endif; ?>
            <?php if ($t['relationship']): ?>
            <span class="text-muted">(<?= e($t['relationship']) ?>)</span>
            <?php endif; ?>
            <span class="d-block small text-muted mt-1">
              <?= date('d M Y', strtotime($t['created_at'])) ?>
            </span>
          </footer>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="text-muted text-center py-3 mb-0">
      No condolences have been shared yet. Be the first to leave a message.
    </p>
    <?php endif; ?>
  </div>
</div>

<!-- === ADD CONDOLENCE FORM === -->
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0"><i class="fa-solid fa-pen-nib me-2 text-gold"></i>Share a Message of Condolence</h5>
  </div>
  <div class="card-body">
    <p class="small text-muted">
      Leave a short message of comfort for the family of <?= e($fullName) ?>.
      Messages are reviewed by the district before they appear on this page.
    </p>
    <form action="<?= mg_base_url('actions/process_public_tribute.php') ?>" method="post" novalidate>
      <input type="hidden" name="member_id" value="<?= $memberId ?>">

      <!-- Honeypot field for spam bots -->
      <div style="display:none;" aria-hidden="true">
        <label>Website</label>
        <input type="text" name="website" tabindex="-1" autocomplete="off">
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label fw-semibold">Your Name <span class="text-danger">*</span></label>
          <input type="text" name="submitted_by_name" class="form-control" required maxlength="255">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Relationship</label>
          <input type="text" name="relationship" class="form-control" maxlength="120"
                 placeholder="e.g. Friend, Fellow YPDer">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Your Church</label>
          <input type="text" name="submitted_by_church" class="form-control" maxlength="255">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Your Message <span class="text-danger">*</span></label>
        <textarea name="tribute_text" class="form-control" rows="4" required maxlength="1500"
                  placeholder="Share a word of comfort or a precious memory&hellip;"></textarea>
        <div class="form-text text-end"><span id="charCount">0</span> / 1500 characters</div>
      </div>

      <button type="submit" class="btn btn-mg-primary">
        <i class="fa-solid fa-heart me-1"></i>Send Condolence
      </button>
    </form>
  </div>
</div>

<?php require_once MG_INCLUDES . '/public_footer.php'; ?>
