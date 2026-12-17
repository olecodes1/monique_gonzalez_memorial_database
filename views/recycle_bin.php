<?php
/**
 * views/recycle_bin.php — Soft-deleted items
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_require_role('superadmin');

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$result = mg_get_recycle_bin($pdo, $page, $perPage);
$paging = mg_paginate($result['total'], $page, $perPage);

$pageTitle = 'Recycle Bin';
require_once MG_INCLUDES . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mg-page-title">
    <i class="fa-solid fa-trash-can me-2"></i>Recycle Bin
    <?php if ($result['total']): ?>
    <span class="badge bg-danger ms-2"><?= (int)$result['total'] ?></span>
    <?php endif; ?>
  </h2>
</div>

<div class="alert alert-warning d-flex gap-2 py-2 mb-4">
  <i class="fa-solid fa-triangle-exclamation mt-1"></i>
  <span>Items in the recycle bin have been soft-deleted. They can be restored. Files on disk are retained until permanently purged.</span>
</div>

<div class="card mg-card">
  <div class="card-body p-0">
    <?php if ($result['rows']): ?>
    <div class="table-responsive">
      <table class="table table-hover table-sm mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Table</th>
            <th>Entity ID</th>
            <th>Deleted By</th>
            <th>Deleted At</th>
            <th>Summary</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($result['rows'] as $row):
          $data = json_decode($row['data_json'], true) ?? [];
          // Build a human-readable summary
          $summary = match($row['entity_table']) {
              'mg_members'   => ($data['name'] ?? '') . ' ' . ($data['surname_name'] ?? ''),
              'mg_tributes'  => 'Tribute by ' . ($data['submitted_by_name'] ?? '?'),
              'mg_media'     => 'Media: ' . ($data['title'] ?? '?'),
              'mg_documents' => 'Document: ' . ($data['title'] ?? '?'),
              default        => 'ID ' . $row['entity_id'],
          };
        ?>
          <tr>
            <td class="text-muted small"><?= (int)$row['deleted_id'] ?></td>
            <td><code class="small"><?= e($row['entity_table']) ?></code></td>
            <td class="small text-muted"><?= (int)$row['entity_id'] ?></td>
            <td class="small"><?= e($row['deleted_by_name'] ?? 'Unknown') ?></td>
            <td class="small"><?= date('d M Y H:i', strtotime($row['deleted_at'])) ?></td>
            <td class="small"><?= e($summary) ?>
              <?php if ($row['source_path']): ?>
              <div class="text-muted" style="font-size:0.7rem;"><?= e($row['source_path']) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <form method="post" action="<?= mg_base_url('actions/restore_deleted.php') ?>"
                    class="d-inline"
                    onsubmit="return confirm('Restore this item?')">
                <input type="hidden" name="deleted_id" value="<?= (int)$row['deleted_id'] ?>">
                <button class="btn btn-sm btn-success">
                  <i class="fa-solid fa-rotate-left me-1"></i>Restore
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="p-5 text-center text-muted">
      <i class="fa-solid fa-trash-can fa-3x mb-3 d-block"></i>
      The recycle bin is empty.
    </div>
    <?php endif; ?>
  </div>
  <?php if ($paging['total_pages'] > 1): ?>
  <div class="card-footer">
    <?= mg_pagination_html($paging, mg_base_url('views/recycle_bin.php?')) ?>
  </div>
  <?php endif; ?>
</div>

<?php require_once MG_INCLUDES . '/footer.php'; ?>
