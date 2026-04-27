<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = '/src/build' . $requestPath;

if ($requestPath !== '/' && is_file($file)) {
    return false;
}

require '/src/build/index.php';
