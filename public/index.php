<?php
/**
 * public/index.php — Public home page: about the site and remembered members
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$districtName  = $GLOBALS['mg_config']['public']['district_name'] ?? '19th Episcopal District YPD';
$encouragement = $GLOBALS['mg_config']['public']['encouragement'] ?? '';

// Stats
$totalDeceased  = (int)$pdo->query("SELECT COUNT(*) FROM mg_members WHERE current_status='Deceased' AND deleted_at IS NULL")->fetchColumn();
$totalTributes  = (int)$pdo->query('SELECT COUNT(*) FROM mg_tributes t JOIN mg_members m ON m.member_id = t.member_id WHERE t.is_approved = 1 AND t.deleted_at IS NULL AND m.deleted_at IS NULL')->fetchColumn();

// Remembered members (most recent)
$remembered = $pdo->query(
    "SELECT m.member_id, m.name, m.surname_name, m.profile_photo_path,
            d.date_of_passing, d.tribute_summary,
            c.conference_name
     FROM mg_members m
     JOIN mg_deceased_details d ON d.member_id = m.member_id
     LEFT JOIN mg_conferences c ON c.conference_id = m.conference_id
     WHERE m.current_status = 'Deceased' AND m.deleted_at IS NULL
     ORDER BY d.date_of_passing DESC, m.surname_name
     LIMIT 6"
)->fetchAll();

// Approved condolences for the rotating panel
$condolences = $pdo->query(
    "SELECT t.tribute_text, t.submitted_by_name, t.relationship,
            m.name AS member_name, m.surname_name AS member_surname, m.member_id
     FROM mg_tributes t
     JOIN mg_members m ON m.member_id = t.member_id
     WHERE t.is_approved = 1 AND t.deleted_at IS NULL AND m.deleted_at IS NULL
     ORDER BY t.created_at DESC
     LIMIT 12"
)->fetchAll();

$pageTitle    = 'In Loving Memory';
$publicActive = 'home';
require_once MG_INCLUDES . '/public_header.php';
?>

<!-- === HERO === -->
<section class="mg-hero mb-4">
  <div class="mg-hero-icon mb-3"><i class="fa-solid fa-dove"></i></div>
  <h1 class="mg-hero-title">In Loving Memory</h1>
  <p class="mg-hero-sub mb-0">
    Monique Gonzalez Memorial &mdash; <?= e($districtName) ?><br>
    Honouring the lives of our members who have gone on to glory.
  </p>
</section>

<!-- === STATS === -->
<div class="row g-3 mb-4">
  <div class="col-6">
    <div class="card mg-card text-center h-100">
      <div class="card-body">
        <div class="mg-stat-number"><?= number_format($totalDeceased) ?></div>
        <div class="mg-stat-label">Remembered</div>
      </div>
    </div>
  </div>
  <div class="col-6">
    <div class="card mg-card text-center h-100">
      <div class="card-body">
        <div class="mg-stat-number"><?= number_format($totalTributes) ?></div>
        <div class="mg-stat-label">Condolences Shared</div>
      </div>
    </div>
  </div>
</div>

<!-- === ABOUT / PURPOSE === -->
<div class="card mg-card mb-4" id="about">
  <div class="card-header">
    <h5 class="mb-0"><i class="fa-solid fa-book-open me-2 text-gold"></i>About This Site</h5>
  </div>
  <div class="card-body">
    <p>
      The <strong>Monique Gonzalez Memorial Service</strong> is a cherished tradition of the AME Church's
      Young People's Division (YPD). It is a moment where the YPD pauses to honour the lives of members who
      have <em>gone on to glory</em>.
    </p>
    <p class="mb-0">
      <a href="<?= mg_base_url('public/about.php') ?>" class="btn btn-sm btn-outline-secondary">
        Read more about this site <i class="fa-solid fa-arrow-right ms-1"></i>
      </a>
    </p>
  </div>
</div>

<!-- === REMEMBERED MEMBERS === -->
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="mg-section-title mb-0">
    <i class="fa-solid fa-cross me-1 text-gold"></i>Remembered Members
  </h2>
  <a href="<?= mg_base_url('public/deceased.php') ?>" class="btn btn-sm btn-outline-secondary">
    View All <i class="fa-solid fa-arrow-right ms-1"></i>
  </a>
</div>

<?php if ($remembered): ?>
<div class="row g-4 mb-4">
  <?php foreach ($remembered as $m): ?>
  <div class="col-sm-6 col-md-4">
    <div class="card mg-memorial-card h-100">
      <div class="mg-memorial-photo-wrap">
        <?php if ($m['profile_photo_path']): ?>
        <img src="<?= mg_base_url(e($m['profile_photo_path'])) ?>"
             alt="<?= e($m['name'] . ' ' . $m['surname_name']) ?>"
             class="mg-memorial-photo">
        <?php else: ?>
        <div class="mg-memorial-photo-placeholder">
          <i class="fa-solid fa-user fa-3x"></i>
        </div>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <h6 class="fw-bold mb-1"><?= e($m['name'] . ' ' . $m['surname_name']) ?></h6>
        <p class="small text-muted mb-1"><?= e($m['conference_name'] ?? '—') ?></p>
        <?php if ($m['date_of_passing']): ?>
        <p class="small mb-1">
          <i class="fa-solid fa-calendar-xmark me-1 text-gold"></i>
          <?= date('d M Y', strtotime($m['date_of_passing'])) ?>
        </p>
        <?php endif; ?>
        <?php if ($m['tribute_summary']): ?>
        <p class="small text-muted fst-italic mt-2 mb-0" style="line-height:1.4;">
          "<?= e(mb_substr($m['tribute_summary'], 0, 90)) ?>&hellip;"
        </p>
        <?php endif; ?>
      </div>
      <div class="card-footer bg-transparent border-top-0 pt-0">
        <a href="<?= mg_base_url('public/memorial.php?member_id=' . (int)$m['member_id']) ?>"
           class="btn btn-outline-primary btn-sm w-100">
          <i class="fa-solid fa-heart me-1"></i>Visit Memorial
        </a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="card mg-card mb-4">
  <div class="card-body text-center text-muted py-5">
    <i class="fa-solid fa-dove fa-3x mb-3 d-block text-gold"></i>
    Memorial profiles will appear here.
  </div>
</div>
<?php endif; ?>

<!-- === ROTATING CONDOLENCES === -->
<div class="card mg-card mg-condolence-panel mb-4">
  <div class="card-header">
    <h5 class="mb-0"><i class="fa-solid fa-quote-left me-2 text-gold"></i>Words of Comfort</h5>
  </div>
  <div class="card-body">
    <?php if ($condolences): ?>
    <div class="mg-condolence-rotator" data-condolence-rotator>
      <?php foreach ($condolences as $c): ?>
      <div class="mg-condolence-slide">
        <blockquote class="blockquote fst-italic mb-3">
          &ldquo;<?= e(mb_substr($c['tribute_text'], 0, 260)) ?><?= mb_strlen($c['tribute_text']) > 260 ? '&hellip;' : '' ?>&rdquo;
        </blockquote>
        <div class="small text-muted">
          &mdash; <?= e($c['submitted_by_name']) ?>
          <?php if ($c['relationship']): ?>(<?= e($c['relationship']) ?>)<?php endif; ?>
          <span class="d-block mt-1">
            <a href="<?= mg_base_url('public/memorial.php?member_id=' . (int)$c['member_id']) ?>">
              In memory of <?= e($c['member_name'] . ' ' . $c['member_surname']) ?>
            </a>
          </span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="text-muted fst-italic mb-0">
      Condolences shared by family, friends and fellow YPDers will appear here.
    </p>
    <?php endif; ?>
  </div>
</div>

<?php if ($encouragement): ?>
<!-- === ENCOURAGEMENT === -->
<div class="card mg-card mg-encouragement mb-4">
  <div class="card-body">
    <h5 class="mb-2"><i class="fa-solid fa-hands-praying me-2 text-gold"></i>
      A Message from the <?= e($districtName) ?>
    </h5>
    <p class="fst-italic mb-0"><?= e($encouragement) ?></p>
  </div>
</div>
<?php endif; ?>

<?php require_once MG_INCLUDES . '/public_footer.php'; ?>
