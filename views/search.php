<?php
/**
 * views/search.php — Global search across members, tributes, documents
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

$q = mg_clean_string($_GET['q'] ?? '', 100);

$memberResults   = [];
$tributeResults  = [];
$documentResults = [];

if (strlen($q) >= 2) {
    $like = '%' . $q . '%';

    // Members
    $confScope = mg_is_conference_admin()
        ? 'AND m.conference_id = ' . (int)mg_current_conference_id()
        : '';

    $memStmt = $pdo->prepare(
        "SELECT m.member_id, m.name, m.surname_name,
                m.church_name, m.profile_photo_path, c.conference_name
         FROM mg_members m
         LEFT JOIN mg_conferences c ON c.conference_id = m.conference_id
         WHERE m.deleted_at IS NULL $confScope
           AND m.current_status = 'Deceased'
           AND (m.name LIKE ? OR m.surname_name LIKE ? OR m.member_no LIKE ?
                OR m.church_name LIKE ? OR m.preferred_name LIKE ?)
         ORDER BY m.surname_name, m.name
         LIMIT 20"
    );
    $memStmt->execute([$like, $like, $like, $like, $like]);
    $memberResults = $memStmt->fetchAll();

    // Tributes (approved only for viewers)
    $approvedScope = mg_is_viewer() ? 'AND t.is_approved = 1' : '';
    $tribStmt = $pdo->prepare(
        "SELECT t.tribute_id, t.tribute_text, t.submitted_by_name, t.member_id,
                m.name AS member_name, m.surname_name AS member_surname
         FROM mg_tributes t
         JOIN mg_members m ON m.member_id = t.member_id
         WHERE t.deleted_at IS NULL $approvedScope
           AND (t.tribute_text LIKE ? OR t.submitted_by_name LIKE ?)
         ORDER BY t.created_at DESC
         LIMIT 10"
    );
    $tribStmt->execute([$like, $like]);
    $tributeResults = $tribStmt->fetchAll();

    // Documents
    $docStmt = $pdo->prepare(
        "SELECT d.document_id, d.title, d.document_type, d.member_id,
                m.name AS member_name, m.surname_name AS member_surname
         FROM mg_documents d
         JOIN mg_members m ON m.member_id = d.member_id
         WHERE d.deleted_at IS NULL
           AND (d.title LIKE ? OR d.description LIKE ?)
         ORDER BY d.uploaded_at DESC
         LIMIT 10"
    );
    $docStmt->execute([$like, $like]);
    $documentResults = $docStmt->fetchAll();
}

$pageTitle = $q ? 'Search: ' . $q : 'Search';
require_once MG_INCLUDES . '/header.php';
?>

<div class="mb-4">
  <h2 class="mg-page-title"><i class="fa-solid fa-magnifying-glass me-2"></i>Search</h2>
</div>

<!-- Search box -->
<div class="card mg-card mb-4" style="max-width:600px;">
  <div class="card-body">
    <form method="get" class="d-flex gap-2">
      <input type="text" name="q" class="form-control" autofocus
             placeholder="Search members, tributes, documents…"
             value="<?= e($q) ?>">
      <button type="submit" class="btn btn-mg-primary">
        <i class="fa-solid fa-magnifying-glass"></i>
      </button>
    </form>
  </div>
</div>

<?php if ($q && strlen($q) < 2): ?>
<div class="alert alert-warning">Please enter at least 2 characters to search.</div>
<?php elseif ($q): ?>

<?php
$totalResults = count($memberResults) + count($tributeResults) + count($documentResults);
?>
<p class="text-muted small mb-4">
  <?= $totalResults ?> result<?= $totalResults !== 1 ? 's' : '' ?> for
  "<strong><?= e($q) ?></strong>"
</p>

<!-- Members -->
<?php if ($memberResults): ?>
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0">
      <i class="fa-solid fa-cross me-2"></i>Deceased Members
      <span class="badge bg-secondary ms-1"><?= count($memberResults) ?></span>
    </h5>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-sm mb-0 align-middle">
        <tbody>
        <?php foreach ($memberResults as $m): ?>
          <tr>
            <td style="width:40px;">
              <?php if ($m['profile_photo_path']): ?>
              <img src="<?= mg_base_url(e($m['profile_photo_path'])) ?>"
                   class="rounded-circle" alt=""
                   style="width:32px;height:32px;object-fit:cover;">
              <?php else: ?>
              <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center"
                   style="width:32px;height:32px;font-size:11px;">
                <?= strtoupper(substr($m['name'],0,1) . substr($m['surname_name'],0,1)) ?>
              </div>
              <?php endif; ?>
            </td>
            <td class="fw-semibold"><?= e($m['surname_name'] . ', ' . $m['name']) ?></td>
            <td class="small text-muted"><?= e($m['church_name'] ?? '') ?></td>
            <td class="small text-muted"><?= e($m['conference_name'] ?? '') ?></td>
            <td class="text-end">
              <a href="<?= mg_base_url('views/member_profile.php?member_id=' . (int)$m['member_id']) ?>"
                 class="btn btn-sm btn-outline-primary">Profile</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Tributes -->
<?php if ($tributeResults): ?>
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0">
      <i class="fa-solid fa-heart me-2"></i>Tributes
      <span class="badge bg-secondary ms-1"><?= count($tributeResults) ?></span>
    </h5>
  </div>
  <div class="card-body">
    <?php foreach ($tributeResults as $t): ?>
    <div class="mb-3 pb-3 border-bottom">
      <div class="small fw-semibold mb-1">
        Re: <a href="<?= mg_base_url('views/member_profile.php?member_id=' . (int)$t['member_id']) ?>">
          <?= e($t['member_name'] . ' ' . $t['member_surname']) ?>
        </a>
        — by <?= e($t['submitted_by_name']) ?>
      </div>
      <p class="fst-italic small text-muted mb-0">
        "<?= e(mb_substr($t['tribute_text'], 0, 200)) ?>…"
      </p>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Documents -->
<?php if ($documentResults): ?>
<div class="card mg-card mb-4">
  <div class="card-header">
    <h5 class="mb-0">
      <i class="fa-solid fa-file-pdf me-2"></i>Documents
      <span class="badge bg-secondary ms-1"><?= count($documentResults) ?></span>
    </h5>
  </div>
  <div class="list-group list-group-flush">
    <?php foreach ($documentResults as $d): ?>
    <div class="list-group-item d-flex justify-content-between align-items-center">
      <div>
        <i class="fa-solid fa-file-pdf text-danger me-2"></i>
        <strong><?= e($d['title']) ?></strong>
        <span class="badge bg-secondary ms-1"><?= e(str_replace('_',' ',$d['document_type'])) ?></span>
        <div class="small text-muted">
          <a href="<?= mg_base_url('views/member_profile.php?member_id=' . (int)$d['member_id']) ?>">
            <?= e($d['member_name'] . ' ' . $d['member_surname']) ?>
          </a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($totalResults === 0): ?>
<div class="text-center py-5 text-muted">
  <i class="fa-solid fa-magnifying-glass fa-4x mb-3 d-block"></i>
  No results found for "<?= e($q) ?>".
</div>
<?php endif; ?>

<?php endif; ?>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
