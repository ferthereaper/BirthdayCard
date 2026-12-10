<?php
// LOCAL DEV ONLY (not used on Vercel).
// Run from the project root:  php -S localhost:8000 router.php
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if (strpos($path, '..') !== false) {
    http_response_code(400);
    exit('Bad request');
}

// /api/*.php  -> run the PHP endpoint
if (preg_match('#^/api/[A-Za-z0-9_-]+\.php$#', $path) && is_file(__DIR__ . $path)) {
    require __DIR__ . $path;
    return true;
}

// everything else -> static files from /public
if ($path === '/') {
    $path = '/index.html';
}
$file = __DIR__ . '/public' . $path;
if (is_file($file)) {
    $types = [
        'html' => 'text/html; charset=utf-8', 'png' => 'image/png', 'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'css' => 'text/css', 'js' => 'text/javascript',
    ];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    readfile($file);
    return true;
}

http_response_code(404);
echo 'Not found';
