<?php
declare(strict_types=1);

$basePath = '/' . trim(getenv('APP_BASE_PATH') ?: '/area_associado', '/');
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($uri === $basePath) {
    header('Location: ' . $basePath . '/', true, 308);
    exit;
}

$relative = str_starts_with($uri, $basePath . '/') ? substr($uri, strlen($basePath) + 1) : ltrim($uri, '/');
$file = __DIR__ . '/' . $relative;
$manifestFile = realpath(__DIR__ . '/manus-routes.json');
$requestedFile = realpath($file);
if ($relative === 'manus-routes.json' && $manifestFile !== false && $requestedFile === $manifestFile) {
    return false;
}

$realFile = realpath($file);
$assetsRoot = realpath(__DIR__ . '/assets');
if ($realFile !== false && $assetsRoot !== false && is_file($realFile) && str_starts_with($realFile, $assetsRoot . DIRECTORY_SEPARATOR)) {
    $extension = strtolower(pathinfo($realFile, PATHINFO_EXTENSION));
    $mimeTypes = ['css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'woff2' => 'font/woff2'];
    header('Content-Type: ' . ($mimeTypes[$extension] ?? (mime_content_type($realFile) ?: 'application/octet-stream')));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . (string) filesize($realFile));
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        readfile($realFile);
    }
    exit;
}

require __DIR__ . '/index.php';
