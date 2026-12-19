<?php
ob_start();
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/' || $uri === '/index.php') {
    require __DIR__ . '/../login.php';
    exit;
}

$file = __DIR__ . '/..' . $uri;

if (is_file($file)) {
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    if ($ext === 'php') {
        require $file;
        exit;
    }
    return false;
}

http_response_code(404);
echo "404 Not Found";