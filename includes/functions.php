<?php
/**
 * Shared helper functions for Visit Ethiopia
 * File: includes/functions.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Change currency symbol in one place if you prefer 'ETB ' instead of '$'
if (!defined('CURRENCY_SYMBOL')) {
    define('CURRENCY_SYMBOL', '$');
}

// Base URL path in XAMPP htdocs
if (!defined('BASE_URL')) {
    define('BASE_URL', '/visit_ethiopia');
}

/**
 * Safely escape output for HTML (prevents XSS attacks).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format a numeric price consistently across admin and public pages.
 */
function format_price(float|int|string|null $amount): string
{
    return CURRENCY_SYMBOL . number_format((float)($amount ?? 0), 2);
}

/**
 * Truncate text neatly for cards and tables.
 */
function excerpt(?string $text, int $limit = 120): string
{
    $clean = trim(strip_tags((string)($text ?? '')));
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($clean, 'UTF-8') <= $limit) {
            return $clean;
        }
        return rtrim(mb_substr($clean, 0, $limit, 'UTF-8')) . '...';
    }
    if (strlen($clean) <= $limit) {
        return $clean;
    }
    return rtrim(substr($clean, 0, $limit)) . '...';
}

/**
 * Generate or return the current session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Return a hidden HTML input containing the CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify a submitted CSRF token safely.
 */
function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if an administrator is currently logged in.
 */
function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']) && is_int($_SESSION['admin_id']);
}

/**
 * Require administrator login on protected admin pages.
 */
function require_admin_login(): void
{
    if (!is_admin_logged_in()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit();
    }
}

/**
 * Flash message helpers (stored in session for one redirect).
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Securely validate and upload an image file.
 * Returns ['success' => true, 'filename' => '...'] or ['success' => false, 'error' => '...'].
 */
function upload_image(array $file, string $folderName, int $maxBytes = 2097152): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Image upload failed. Please try again.'];
    }

    if (($file['size'] ?? 0) > $maxBytes) {
        $maxMb = round($maxBytes / (1024 * 1024), 1);
        return ['success' => false, 'error' => "Image must be {$maxMb}MB or smaller."];
    }

    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Invalid uploaded file.'];
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!isset($allowedMimeTypes[$mimeType])) {
        return ['success' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
    }

    // Extra sanity check that the file is a genuine image
    if (@getimagesize($file['tmp_name']) === false) {
        return ['success' => false, 'error' => 'The uploaded file is not a valid image.'];
    }

    $allowedFolders = ['packages', 'adventures', 'destinations'];
    if (!in_array($folderName, $allowedFolders, true)) {
        return ['success' => false, 'error' => 'Invalid upload folder.'];
    }

    $uploadDir = dirname(__DIR__) . '/uploads/' . $folderName . '/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['success' => false, 'error' => 'Unable to create upload folder.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimeTypes[$mimeType];
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Unable to save the uploaded image.'];
    }

    return ['success' => true, 'filename' => $filename];
}

/**
 * Safely delete an uploaded image file from uploads/<folderName>/.
 */
function delete_uploaded_image(?string $filename, string $folderName): void
{
    if (empty($filename)) {
        return;
    }
    $allowedFolders = ['packages', 'adventures', 'destinations'];
    if (!in_array($folderName, $allowedFolders, true)) {
        return;
    }
    $path = dirname(__DIR__) . '/uploads/' . $folderName . '/' . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Build a safe public URL for an uploaded image, or empty string if missing.
 */
function upload_url(?string $filename, string $folderName): string
{
    if (empty($filename)) {
        return '';
    }
    $safeName = basename($filename);
    $diskPath = dirname(__DIR__) . '/uploads/' . $folderName . '/' . $safeName;
    if (!is_file($diskPath)) {
        return '';
    }
    return BASE_URL . '/uploads/' . $folderName . '/' . rawurlencode($safeName);
}

/**
 * Return Bootstrap badge class for a booking status.
 */
function booking_status_badge(string $status): string
{
    return match ($status) {
        'Confirmed' => 'bg-success',
        'Pending' => 'bg-warning text-dark',
        'Cancelled' => 'bg-danger',
        'Completed' => 'bg-primary',
        default => 'bg-secondary',
    };
}

/**
 * Return Bootstrap badge class for adventure difficulty.
 */
function difficulty_badge(string $difficulty): string
{
    return match ($difficulty) {
        'Easy' => 'bg-success',
        'Moderate' => 'bg-warning text-dark',
        'Hard' => 'bg-danger',
        default => 'bg-secondary',
    };
}

/**
 * Validate a YYYY-MM-DD date string strictly.
 */
function is_valid_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Sync many-to-many package relationships inside a junction table.
 */
function sync_package_relations(
    PDO $pdo,
    int $packageId,
    array $relatedIds,
    string $table,
    string $relatedColumn
): void {
    $allowed = [
        'package_adventures' => 'adventure_id',
        'package_destinations' => 'destination_id',
    ];
    if (!isset($allowed[$table]) || $allowed[$table] !== $relatedColumn) {
        return;
    }

    $del = $pdo->prepare("DELETE FROM `{$table}` WHERE `package_id` = :package_id");
    $del->execute([':package_id' => $packageId]);

    $cleanIds = [];
    foreach ($relatedIds as $rawId) {
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $cleanIds[$id] = $id;
        }
    }

    if (empty($cleanIds)) {
        return;
    }

    $ins = $pdo->prepare(
        "INSERT IGNORE INTO `{$table}` (`package_id`, `{$relatedColumn}`)
         VALUES (:package_id, :related_id)"
    );
    foreach ($cleanIds as $relId) {
        $ins->execute([
            ':package_id' => $packageId,
            ':related_id' => $relId,
        ]);
    }
}

/**
 * Fetch IDs of adventures or destinations linked to a package.
 */
function get_package_relation_ids(
    PDO $pdo,
    int $packageId,
    string $table,
    string $relatedColumn
): array {
    $allowed = [
        'package_adventures' => 'adventure_id',
        'package_destinations' => 'destination_id',
    ];
    if (!isset($allowed[$table]) || $allowed[$table] !== $relatedColumn) {
        return [];
    }

    $stmt = $pdo->prepare(
        "SELECT `{$relatedColumn}` FROM `{$table}` WHERE `package_id` = :package_id"
    );
    $stmt->execute([':package_id' => $packageId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Render a clean SVG placeholder URL (data URI) when an image is not uploaded.
 */
function placeholder_image(string $title = 'Visit Ethiopia'): string
{
    $safe = htmlspecialchars(substr($title, 0, 28), ENT_QUOTES, 'UTF-8');
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500" viewBox="0 0 800 500">'
        . '<defs><linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">'
        . '<stop offset="0%" stop-color="#1b4332"/><stop offset="100%" stop-color="#2d6a4f"/>'
        . '</linearGradient></defs>'
        . '<rect width="800" height="500" fill="url(#g)"/>'
        . '<text x="50%" y="46%" dominant-baseline="middle" text-anchor="middle" fill="#f4d35e" font-family="Arial,sans-serif" font-size="22" letter-spacing="3">VISIT ETHIOPIA</text>'
        . '<text x="50%" y="56%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Arial,sans-serif" font-size="30" font-weight="bold">' . $safe . '</text>'
        . '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}
