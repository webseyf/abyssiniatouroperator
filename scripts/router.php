<?php
/**
 * Local Development Server Router for Abyssinian Tour Operator
 * Usage: php -S 127.0.0.1:8000 scripts/router.php
 */

$root = realpath(__DIR__ . '/../dist');
$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Security check against directory traversal
$path = realpath($root . $uri);
if ($path && strpos($path, $root) !== 0) {
    http_response_code(403);
    echo "Forbidden";
    exit;
}

// 1. Direct file exists (images, css, js, php)
if ($path && is_file($path)) {
    // If it's a PHP file, execute it
    if (pathinfo($path, PATHINFO_EXTENSION) === 'php') {
        require $path;
        exit;
    }
    // Static asset (let built-in server serve it directly with proper MIME type)
    return false;
}

// 2. Trailing slash on /admin
if ($uri === '/admin') {
    header('Location: /admin/', true, 301);
    exit;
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
