<?php
/**
 * includes/soft_delete.php
 *
 * Soft-delete and recycle-bin helpers.
 * All soft-deletes:
 *   1. Set deleted_at on the source row
 *   2. Write a snapshot to mg_deleted_items
 */

/**
 * Soft-delete a row in any supported table.
 *
 * @param PDO    $pdo
 * @param string $table      e.g. 'mg_members'
 * @param string $pk         Primary key column name e.g. 'member_id'
 * @param int    $id         The row's primary key value
 * @param string $filePath   Optional file path associated with the record
 * @return bool
 */
function mg_soft_delete(PDO $pdo, string $table, string $pk, int $id, string $filePath = ''): bool
{
    // 1 — Fetch the full row for archiving
    $stmt = $pdo->prepare("SELECT * FROM `{$table}` WHERE `{$pk}` = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        return false;
    }

    $userId = mg_current_user_id();

    // 2 — Mark deleted_at on the row
    $upd = $pdo->prepare("UPDATE `{$table}` SET `deleted_at` = NOW() WHERE `{$pk}` = ?");
    $upd->execute([$id]);

    // 3 — Insert snapshot into recycle bin
    $ins = $pdo->prepare(
        'INSERT INTO mg_deleted_items
            (entity_table, entity_id, source_path, data_json, deleted_by)
         VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $table,
        $id,
        $filePath ?: null,
        json_encode($row, JSON_UNESCAPED_UNICODE),
        $userId,
    ]);

    return true;
}

/**
 * Restore a soft-deleted row from the recycle bin.
 *
 * @param PDO $pdo
 * @param int $deletedId  mg_deleted_items.deleted_id
 * @return bool
 */
function mg_restore_deleted(PDO $pdo, int $deletedId): bool
{
    $stmt = $pdo->prepare('SELECT * FROM mg_deleted_items WHERE deleted_id = ? AND restored_at IS NULL');
    $stmt->execute([$deletedId]);
    $item = $stmt->fetch();

    if (!$item) {
        return false;
    }

    $table = $item['entity_table'];
    $id    = (int)$item['entity_id'];

    // Clear deleted_at on the original row
    $upd = $pdo->prepare("UPDATE `{$table}` SET `deleted_at` = NULL WHERE `deleted_at` IS NOT NULL AND `{$table}`.`" . mg_pk_for_table($table) . "` = ?");
    $upd->execute([$id]);

    // Mark restored in recycle bin
    $pdo->prepare('UPDATE mg_deleted_items SET restored_at = NOW() WHERE deleted_id = ?')
        ->execute([$deletedId]);

    return true;
}

/**
 * Returns the primary key column name for known tables.
 */
function mg_pk_for_table(string $table): string
{
    $map = [
        'mg_members'          => 'member_id',
        'mg_deceased_details' => 'detail_id',
        'mg_tributes'         => 'tribute_id',
        'mg_media'            => 'media_id',
        'mg_documents'        => 'document_id',
    ];
    return $map[$table] ?? 'id';
}

/**
 * Fetch all items currently in the recycle bin (not restored).
 */
function mg_get_recycle_bin(PDO $pdo, int $page = 1, int $perPage = 25): array
{
    $offset = ($page - 1) * $perPage;

    $rows = $pdo->prepare(
        'SELECT d.*, u.full_name AS deleted_by_name
         FROM mg_deleted_items d
         LEFT JOIN mg_users u ON u.user_id = d.deleted_by
         WHERE d.restored_at IS NULL
         ORDER BY d.deleted_at DESC
         LIMIT ? OFFSET ?'
    );
    $rows->execute([$perPage, $offset]);

    $count = $pdo->query('SELECT COUNT(*) FROM mg_deleted_items WHERE restored_at IS NULL')
                 ->fetchColumn();

    return ['rows' => $rows->fetchAll(), 'total' => (int)$count];
}
