<?php
/**
 * actions/export_memorial.php
 *
 * Generates a printable, PDF-ready memorial register.
 * Open in a new tab → Ctrl/Cmd+P → Print or Save as PDF.
 * Uses a print-only stylesheet embedded in this page.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

$year      = mg_clean_int($_GET['year'] ?? null) ?? (int)date('Y');
$confId    = mg_clean_int($_GET['conference_id'] ?? null);
$component = mg_clean_string($_GET['component'] ?? '', 10);
$status    = mg_clean_string($_GET['status'] ?? 'Yes', 20);

if (mg_is_conference_admin()) {
    $confId = mg_current_conference_id();
}

$where  = ['m.deleted_at IS NULL', 'd.memorial_year = ?'];
$params = [$year];

if ($confId) { $where[] = 'm.conference_id = ?'; $params[] = $confId; }
if ($component) { $where[] = 'm.component = ?'; $params[] = $component; }
if ($status)    { $where[] = 'd.included_in_service = ?'; $params[] = $status; }

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT m.member_id, m.name, m.surname_name, m.preferred_name,
            m.dob, m.profile_photo_path, m.component, m.church_name,
            d.date_of_passing, d.age_at_passing, d.years_in_ypd,
            d.roles_held, d.achievements, d.tribute_summary,
            c.conference_name
     FROM mg_members m
     JOIN mg_deceased_details d ON d.member_id = m.member_id
     LEFT JOIN mg_conferences c ON c.conference_id = m.conference_id
     $whereSQL
     ORDER BY c.conference_name, m.surname_name, m.name"
);
$stmt->execute($params);
$records = $stmt->fetchAll();

mg_audit('EXPORT_MEMORIAL', ['year' => $year, 'conference_id' => $confId, 'count' => count($records)]);

$baseUrl = $GLOBALS['mg_config']['app']['base_url'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Monique Gonzalez Memorial Service <?= $year ?></title>
<style>
/* ============================================================
   SCREEN STYLES
   ============================================================ */
  *, *::before, *::after { box-sizing: border-box; }

  body {
    font-family: 'Segoe UI', system-ui, sans-serif;
    background: #f5f3ef;
    color: #1a2a4a;
    margin: 0;
    padding: 2rem;
  }

  .export-nav {
    background: #1a2a4a;
    color: #c9a84c;
    padding: 0.75rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 100;
    margin: -2rem -2rem 2rem;
  }
  .export-nav a { color: #c9a84c; text-decoration: none; }
  .btn-print {
    background: #c9a84c; color: #1a2a4a;
    border: none; padding: 0.5rem 1.5rem;
    font-weight: 600; cursor: pointer; border-radius: 4px;
  }

  .cover-page {
    text-align: center;
    padding: 4rem 2rem 3rem;
    border-bottom: 3px solid #c9a84c;
    margin-bottom: 3rem;
    page-break-after: always;
  }
  .cover-page .dove { font-size: 3rem; color: #c9a84c; margin-bottom: 1rem; }
  .cover-page h1 { font-family: Georgia, serif; font-size: 2.2rem; color: #1a2a4a; margin: 0 0 0.5rem; }
  .cover-page h2 { font-family: Georgia, serif; font-size: 1.4rem; font-weight: 400; color: #6b7280; }
  .cover-page .year-badge { font-size: 1.1rem; color: #c9a84c; font-weight: 600; margin-top: 1rem; }
  .cover-page .subtitle { font-size: 0.9rem; color: #6b7280; margin-top: 0.5rem; }
  .cover-page .count-line { font-size: 1rem; color: #1a2a4a; margin-top: 2rem; }

  .conf-header {
    background: #1a2a4a;
    color: #c9a84c;
    padding: 0.75rem 1.5rem;
    font-family: Georgia, serif;
    font-size: 1.15rem;
    margin-bottom: 1.5rem;
    page-break-before: auto;
  }

  .member-entry {
    display: grid;
    grid-template-columns: 100px 1fr;
    gap: 1.5rem;
    margin-bottom: 2.5rem;
    page-break-inside: avoid;
    background: #fff;
    border-radius: 6px;
    padding: 1.25rem;
    border-left: 4px solid #c9a84c;
    box-shadow: 0 1px 4px rgba(0,0,0,.07);
  }

  .member-photo {
    width: 100px;
    height: 120px;
    object-fit: cover;
    border-radius: 4px;
    border: 2px solid #c9a84c;
  }

  .photo-placeholder {
    width: 100px;
    height: 120px;
    background: #1a2a4a;
    color: #c9a84c;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: 700;
    border-radius: 4px;
    border: 2px solid #c9a84c;
  }

  .member-name {
    font-family: Georgia, serif;
    font-size: 1.3rem;
    color: #1a2a4a;
    margin: 0 0 0.25rem;
  }

  .member-meta {
    font-size: 0.82rem;
    color: #6b7280;
    margin-bottom: 0.75rem;
    line-height: 1.6;
  }

  .member-meta strong { color: #1a2a4a; }

  .member-tribute {
    font-style: italic;
    color: #374151;
    line-height: 1.65;
    font-size: 0.9rem;
    border-top: 1px solid #e5e7eb;
    padding-top: 0.75rem;
    margin-top: 0.5rem;
  }

  .footer-line {
    text-align: center;
    color: #6b7280;
    font-size: 0.8rem;
    margin-top: 4rem;
    padding-top: 1rem;
    border-top: 1px solid #c9a84c;
  }

/* ============================================================
   PRINT OVERRIDES
   ============================================================ */
@media print {
  body { background: #fff; padding: 0; font-size: 10pt; color: #000; }
  .export-nav { display: none !important; }
  .cover-page { padding: 3cm 2cm 2cm; }
  .cover-page h1 { font-size: 22pt; }
  .cover-page h2 { font-size: 14pt; }
  .conf-header { background: #000 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .member-entry { box-shadow: none; break-inside: avoid; }
  .member-photo, .photo-placeholder {
    border-color: #000;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  a { text-decoration: none; color: inherit; }
  .footer-line { margin-top: 2cm; }
  @page { margin: 2cm 1.8cm; size: A4; }
  @page :first { margin-top: 1cm; }
}
</style>
</head>
<body>

<!-- Print controls (hidden in print) -->
<div class="export-nav">
  <a href="javascript:history.back()">← Back to Reports</a>
  <div>
    <strong>MG Memorial <?= $year ?></strong> — <?= count($records) ?> member<?= count($records) !== 1 ? 's' : '' ?>
  </div>
  <button class="btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
</div>

<!-- Cover page -->
<div class="cover-page">
  <div class="dove">🕊</div>
  <h1>Monique Gonzalez<br>Memorial Service</h1>
  <h2>19th Episcopal District<br>Young People's Division</h2>
  <div class="year-badge">Memorial Year <?= $year ?></div>
  <div class="subtitle">
    "In memory of those who have gone on to glory."
  </div>
  <?php if ($records): ?>
  <div class="count-line">
    Honouring <strong><?= count($records) ?></strong> beloved member<?= count($records) !== 1 ? 's' : '' ?>
  </div>
  <?php endif; ?>
</div>

<?php if ($records):
    // Group by conference
    $byConference = [];
    foreach ($records as $r) {
        $byConference[$r['conference_name'] ?? '(Unknown Conference)'][] = $r;
    }
?>

<?php foreach ($byConference as $confName => $confMembers): ?>

<div class="conf-header">
  <?= e($confName) ?> — <?= count($confMembers) ?> member<?= count($confMembers) !== 1 ? 's' : '' ?>
</div>

<?php foreach ($confMembers as $r): ?>
<div class="member-entry">

  <!-- Photo -->
  <div>
    <?php if ($r['profile_photo_path']): ?>
    <img src="<?= e(rtrim($baseUrl, '/') . '/' . ltrim($r['profile_photo_path'], '/')) ?>"
         alt="" class="member-photo">
    <?php else: ?>
    <div class="photo-placeholder">
      <?= strtoupper(substr($r['name'],0,1) . substr($r['surname_name'],0,1)) ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Details -->
  <div>
    <h3 class="member-name">
      <?= e($r['surname_name'] . ', ' . $r['name']) ?>
      <?php if ($r['preferred_name']): ?>
      <span style="font-size:1rem;font-weight:400;color:#6b7280;">"<?= e($r['preferred_name']) ?>"</span>
      <?php endif; ?>
    </h3>

    <div class="member-meta">
      <?php if ($r['dob']): ?>
      <strong>Born:</strong> <?= date('d M Y', strtotime($r['dob'])) ?> &nbsp;&nbsp;
      <?php endif; ?>
      <?php if ($r['date_of_passing']): ?>
      <strong>Passed:</strong> <?= date('d M Y', strtotime($r['date_of_passing'])) ?>
      <?php if ($r['age_at_passing']): ?> (age <?= (int)$r['age_at_passing'] ?>)<?php endif; ?>
      <?php endif; ?>
      <br>
      <strong>Church:</strong> <?= e($r['church_name'] ?? '—') ?> &nbsp;&nbsp;
      <?php if ($r['component']): ?><strong>Component:</strong> <?= e($r['component']) ?>&nbsp;&nbsp;<?php endif; ?>
      <?php if ($r['years_in_ypd']): ?><strong>YPD Service:</strong> <?= (int)$r['years_in_ypd'] ?> years<?php endif; ?>
    </div>

    <?php if ($r['tribute_summary']): ?>
    <div class="member-tribute">
      <?= nl2br(e($r['tribute_summary'])) ?>
    </div>
    <?php endif; ?>
  </div>

</div>
<?php endforeach; ?>
<?php endforeach; ?>

<?php else: ?>
<div style="text-align:center;padding:3rem;color:#6b7280;">
  No approved records found for <?= $year ?>.
</div>
<?php endif; ?>

<div class="footer-line">
  Monique Gonzalez Memorial System &mdash; 19th Episcopal District YPD &mdash;
  Generated <?= date('d M Y H:i') ?>
</div>

</body>
</html>
