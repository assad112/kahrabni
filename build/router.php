<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $requestPath;

if ($requestPath !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
