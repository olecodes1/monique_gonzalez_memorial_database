<?php
/**
 * includes/validation.php
 *
 * Input validation helpers used by all action scripts.
 * Functions return the sanitised/cast value on success, or throw on failure.
 * Errors are collected in a simple $errors array pattern.
 */

// ---------------------------------------------------------------------------
// Sanitisation
// ---------------------------------------------------------------------------

/** Trim and strip tags from a string field. */
function mg_clean_string(?string $value, int $max = 255): string
{
    $v = trim(strip_tags((string)($value ?? '')));
    return mb_substr($v, 0, $max);
}

/** Returns a safe integer or null. */
function mg_clean_int($value): ?int
{
    if ($value === null || $value === '') return null;
    return filter_var($value, FILTER_VALIDATE_INT) !== false
        ? (int)$value
        : null;
}

/** Returns a valid DATE string (Y-m-d) or null. */
function mg_clean_date(?string $value): ?string
{
    if (!$value) return null;
    $d = DateTime::createFromFormat('Y-m-d', trim($value));
    return ($d && $d->format('Y-m-d') === trim($value)) ? trim($value) : null;
}

/** Returns a valid email or null. */
function mg_clean_email(?string $value): ?string
{
    $v = trim((string)($value ?? ''));
    return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : null;
}

// ---------------------------------------------------------------------------
// Validation helpers (return true/false and push to &$errors)
// ---------------------------------------------------------------------------

/**
 * Require a non-empty string.
 *
 * @param mixed  $value
 * @param string $field   Human-readable field name
 * @param array  &$errors Error accumulator
 */
function mg_require_string($value, string $field, array &$errors): bool
{
    if (!isset($value) || trim((string)$value) === '') {
        $errors[] = "{$field} is required.";
        return false;
    }
    return true;
}

/** Require a valid date in Y-m-d format. */
function mg_require_date($value, string $field, array &$errors): bool
{
    if (!mg_clean_date($value)) {
        $errors[] = "{$field} must be a valid date (YYYY-MM-DD).";
        return false;
    }
    return true;
}

/** Require a positive integer. */
function mg_require_positive_int($value, string $field, array &$errors): bool
{
    $i = mg_clean_int($value);
    if ($i === null || $i <= 0) {
        $errors[] = "{$field} must be a positive number.";
        return false;
    }
    return true;
}

/** Require a valid ENUM value from a list. */
function mg_require_enum($value, string $field, array $allowed, array &$errors): bool
{
    if (!in_array($value, $allowed, true)) {
        $errors[] = "{$field} has an invalid value.";
        return false;
    }
    return true;
}

/** Validate a string length is within bounds. */
function mg_max_length(string $value, int $max, string $field, array &$errors): bool
{
    if (mb_strlen($value) > $max) {
        $errors[] = "{$field} must not exceed {$max} characters.";
        return false;
    }
    return true;
}

// ---------------------------------------------------------------------------
// File upload validation
// ---------------------------------------------------------------------------

/**
 * Validate an uploaded file against a config upload group.
 *
 * @param array  $file      $_FILES['fieldname']
 * @param array  $uploadCfg Config entry from $config['uploads']['profile_photos'] etc.
 * @param array  &$errors
 * @return bool
 */
function mg_validate_upload(array $file, array $uploadCfg, array &$errors): bool
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload failed (error code ' . $file['error'] . ').';
        return false;
    }

    // Size check
    if ($file['size'] > $uploadCfg['max_bytes']) {
        $maxMb = round($uploadCfg['max_bytes'] / (1024 * 1024), 1);
        $errors[] = "File exceeds maximum allowed size of {$maxMb} MB.";
        return false;
    }

    // Extension check (double-extension blocking)
    $originalName = $file['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $uploadCfg['allowed_ext'], true)) {
        $errors[] = 'File type not allowed. Accepted: ' . implode(', ', $uploadCfg['allowed_ext']);
        return false;
    }

    // Block double extensions (e.g. file.php.jpg)
    $basename = pathinfo($originalName, PATHINFO_FILENAME);
    if (preg_match('/\.(php|phtml|phar|cgi|pl|py|sh|exe)\b/i', $basename)) {
        $errors[] = 'Invalid filename.';
        return false;
    }

    // MIME type via finfo
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, $uploadCfg['allowed_mime'], true)) {
        $errors[] = "File MIME type ({$mimeType}) is not permitted.";
        return false;
    }

    return true;
}

/**
 * Generate a safe, unique upload filename.
 *
 * Format: YYYYMMDDHHiiss_<safe_basename>_<4hex>.<ext>
 */
function mg_safe_filename(string $originalName): string
{
    $ext      = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $base     = pathinfo($originalName, PATHINFO_FILENAME);
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', $base);
    $safeBase = substr($safeBase, 0, 40);
    $hex      = bin2hex(random_bytes(4));
    return date('YmdHis') . '_' . $safeBase . '_' . $hex . '.' . $ext;
}

// ---------------------------------------------------------------------------
// Flash messages
// ---------------------------------------------------------------------------

/** Store a flash message in session. */
function mg_flash(string $type, string $message): void
{
    $_SESSION['mg_flash'][] = ['type' => $type, 'message' => $message];
}

/** Retrieve and clear flash messages. */
function mg_get_flash(): array
{
    $messages = $_SESSION['mg_flash'] ?? [];
    unset($_SESSION['mg_flash']);
    return $messages;
}
