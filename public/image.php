<?php
/** Sert une image produit depuis le stockage local avec un type MIME explicite. */
require_once __DIR__ . '/../config/config.php';

$fileName = basename((string) ($_GET['file'] ?? ''));
if ($fileName === '' || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|jpeg|png|gif|webp)\z/i', $fileName)) {
    http_response_code(404);
    exit;
}

$filePath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $fileName;
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit;
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($filePath);
$allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
if (!in_array($mime, $allowedMime, true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($filePath));
header('Cache-Control: public, max-age=31536000, immutable');
readfile($filePath);
