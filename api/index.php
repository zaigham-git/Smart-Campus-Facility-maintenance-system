<?php
ob_start();
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = $_SERVER['QUERY_STRING'] ?? '';

if ($uri === '/' || $uri === '/index.php') {
    require __DIR__ . '/../login.php';
    exit;
}

// 1. Agar URL ke end mein .php likha ho to usay hata kar clean URL par redirect karo (sirf GET requests ke liye)
if (substr($uri, -4) === '.php' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $cleanUri = substr($uri, 0, -4);
    if ($query !== '') {
        $cleanUri .= '?' . $query;
    }
    header("Location: " . $cleanUri, true, 301);
    exit;
}

$file = __DIR__ . '/..' . $uri;

// 2. Agar clean URL aya hai (bina .php ke), to peechay .php file dhoond kar chalao
if (!is_file($file) && is_file($file . '.php')) {
    require $file . '.php';
    exit;
}

// 3. Normal static files ya POST requests with .php handle karo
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