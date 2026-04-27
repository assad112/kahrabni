<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = '/srv/build' . $requestPath;

if ($requestPath !== '/' && is_file($file)) {
    return false;
}

require '/srv/build/index.php';
