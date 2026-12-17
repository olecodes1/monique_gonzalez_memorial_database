<?php
/**
 * views/media_gallery.php — System-wide media gallery
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();

$memberId  = mg_clean_int($_GET['member_id'] ?? null);
$type      = mg_clean_string($_GET['type'] ?? '', 10);
$category  = mg_clean_string($_GET['category'] ?? '', 50);
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 24;

$where  = ['med.deleted_at IS NULL', 'm.deleted_at IS NULL'];
$params = [];

if ($memberId) {
    $where[]  = 'med.member_id = ?';
    $params[] = $memberId;
}
if ($type) {
    $where[]  = 'med.media_type = ?';
    $params[] = $type;
}
if ($category) {
    $where[]  = 'med.category = ?';
    $params[] = $category;
}

// Conference scoping
if (mg_is_conference_admin()) {
    $where[]  = 'm.conference_id = ?';
    $params[] = mg_current_conference_id();
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM mg_media med JOIN mg_members m ON m.member_id = med.member_id $whereSQL"
);
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$paging = mg_paginate($total, $page, $perPage);

$dataStmt = $pdo->prepare(
    "SELECT med.*, m.name, m.surname_name
     FROM mg_media med
     JOIN mg_members m ON m.member_id = med.member_id
     $whereSQL
     ORDER BY med.uploaded_at DESC
     LIMIT ? OFFSET ?"
);
$dataStmt->execute(array_merge($params, [$perPage, $paging['offset']]));
$items = $dataStmt->fetchAll();

$categories = $pdo->query(
    "SELECT DISTINCT category FROM mg_media WHERE category IS NOT NULL AND deleted_at IS NULL ORDER BY category"
)->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Media Gallery';
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title"><i class="fa-solid fa-images me-2"></i>Media Gallery</h2>
</div>

<!-- Filters -->
<div class="card mg-card mb-4">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Type</label>
        <select name="type" class="form-select form-select-sm">
          <option value="">All Media</option>
          <option value="image" <?= $type === 'image' ? 'selected' : '' ?>>Images</option>
          <option value="video" <?= $type === 'video' ? 'selected' : '' ?>>Videos</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Category</label>
        <select name="category" class="form-select form-select-sm">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-mg-primary btn-sm">Filter</button>
      </div>
      <?php if ($type || $category || $memberId): ?>
      <div class="col-auto">
        <a href="<?= mg_base_url('views/media_gallery.php') ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<p class="text-muted small mb-3"><?= number_format($total) ?> item<?= $total !== 1 ? 's' : '' ?></p>

<?php if ($items): ?>
<div class="row g-3 mb-4">
  <?php foreach ($items as $item): ?>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="card mg-gallery-card h-100">
      <?php if ($item['media_type'] === 'image'): ?>
      <a href="<?= mg_base_url(e($item['file_path'])) ?>" target="_blank">
        <img src="<?= mg_base_url(e($item['file_path'])) ?>"
             alt="<?= e($item['title']) ?>"
             class="card-img-top"
             style="height:160px;object-fit:cover;">
      </a>
      <?php else: ?>
      <div class="bg-dark text-white d-flex align-items-center justify-content-center"
           style="height:160px;">
        <div class="text-center">
          <i class="fa-solid fa-film fa-3x mb-1 d-block text-gold"></i>
          <small>Video</small>
        </div>
      </div>
      <?php endif; ?>
      <div class="card-body p-2">
        <div class="fw-semibold small"><?= e($item['title']) ?></div>
        <div class="text-muted" style="font-size:0.75rem;">
          <a href="<?= mg_base_url('views/member_profile.php?member_id=' . (int)$item['member_id']) ?>">
            <?= e($item['surname_name'] . ', ' . $item['name']) ?>
          </a>
        </div>
        <?php if ($item['category']): ?>
        <span class="badge bg-secondary" style="font-size:0.65rem;"><?= e($item['category']) ?></span>
        <?php endif; ?>
        <?php if ($item['caption']): ?>
        <p class="text-muted mt-1 mb-0" style="font-size:0.72rem;line-height:1.3;">
          <?= e(mb_substr($item['caption'], 0, 80)) ?>
        </p>
        <?php endif; ?>
      </div>
      <?php if (!mg_is_viewer()): ?>
      <div class="card-footer p-1 bg-transparent">
        <form method="post" action="<?= mg_base_url('actions/delete_media.php') ?>"
              class="d-inline"
              onsubmit="return confirmDelete('this media item')">
          <input type="hidden" name="media_id" value="<?= (int)$item['media_id'] ?>">
          <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI']) ?>">
          <button class="btn btn-sm btn-outline-danger w-100" type="submit">
            <i class="fa-solid fa-trash fa-xs me-1"></i>Remove
          </button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?= mg_pagination_html($paging, mg_base_url('views/media_gallery.php') . mg_build_query(['type'=>$type,'category'=>$category,'member_id'=>$memberId]) . '&') ?>
<?php else: ?>
<div class="text-center py-5 text-muted">
  <i class="fa-solid fa-images fa-4x mb-3 d-block"></i>
  No media found.
</div>
<?php endif; ?>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
