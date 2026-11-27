<?php
/**
 * Local Development Server Router for Abyssinian Tour Operator
 * Serves Astro compiled static files + PHP API + Admin Dashboard
 */

$root = realpath(__DIR__ . '/../dist');
$rawUri = $_SERVER['REQUEST_URI'];
$uri = urldecode(parse_url($rawUri, PHP_URL_PATH));

// Security check against directory traversal
$path = realpath($root . $uri);
if ($path && strpos($path, $root) !== 0) {
    http_response_code(403);
    echo "Forbidden";
    exit;
}

// MIME types map
$mimeTypes = [
    'css'   => 'text/css; charset=UTF-8',
    'js'    => 'application/javascript; charset=UTF-8',
    'mjs'   => 'application/javascript; charset=UTF-8',
    'json'  => 'application/json; charset=UTF-8',
    'png'   => 'image/png',
    'jpg'   => 'image/jpeg',
    'jpeg'  => 'image/jpeg',
    'gif'   => 'image/gif',
    'webp'  => 'image/webp',
    'svg'   => 'image/svg+xml',
    'ico'   => 'image/x-icon',
    'woff'  => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf'   => 'font/ttf',
    'eot'   => 'application/vnd.ms-fontobject',
    'xml'   => 'application/xml; charset=UTF-8',
    'txt'   => 'text/plain; charset=UTF-8',
    'html'  => 'text/html; charset=UTF-8'
];

// 1. If physical file exists
if ($path && is_file($path)) {
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    // If it's a PHP file, execute it!
    if ($ext === 'php') {
        require $path;
        exit;
    }

    // Serve static asset with correct MIME type
    $mime = $mimeTypes[$ext] ?? 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

// 2. Trailing slash redirect for directories
if ($uri === '/admin') {
    header('Location: /admin/', true, 301);
    exit;
}

// 2b. Dynamic Tour Package Routing Fallback
if (preg_match('#^/tours/([a-zA-Z0-9_-]+)/?$#', $uri, $matches)) {
    $tourSlug = $matches[1];
    $staticHtml = $root . '/tours/' . $tourSlug . '/index.html';
    if (!file_exists($staticHtml)) {
        $_GET['slug'] = $tourSlug;
        if (file_exists($root . '/tours/view.php')) {
            require $root . '/tours/view.php';
            exit;
        } elseif (file_exists(__DIR__ . '/../public/tours/view.php')) {
            require __DIR__ . '/../public/tours/view.php';
            exit;
        }
    }
}

// 3. Directory with index.php (e.g. /admin/)
if ($path && is_dir($path) && file_exists($path . '/index.php')) {
    require $path . '/index.php';
    exit;
}

// 4. Directory with index.html (e.g. /feedback/, /tours/)
if ($path && is_dir($path) && file_exists($path . '/index.html')) {
    header('Content-Type: text/html; charset=UTF-8');
    readfile($path . '/index.html');
    exit;
}

// 5. Clean URL route (e.g. /about-us -> /about-us/index.html or /about-us.html)
if (file_exists($root . $uri . '/index.html')) {
    header('Content-Type: text/html; charset=UTF-8');
    readfile($root . $uri . '/index.html');
    exit;
}

if (file_exists($root . $uri . '.html')) {
    header('Content-Type: text/html; charset=UTF-8');
    readfile($root . $uri . '.html');
    exit;
}

// 6. 404 Fallback
if (file_exists($root . '/404.html')) {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    readfile($root . '/404.html');
    exit;
}

http_response_code(404);
echo "404 Not Found";
