<?php

// Mirror the production public document root for static assets during smoke tests.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = realpath(__DIR__.'/../public');
$file = is_string($path) ? realpath($root.'/'.ltrim(rawurldecode($path), '/')) : false;
if ($file && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file)
    && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['css','js','svg','png','jpg','jpeg','webp','ico','woff','woff2','webmanifest'], true)) {
    return false;
}
require __DIR__.'/../public/index.php';
