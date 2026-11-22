<?php

declare(strict_types=1);

$storage = getenv('LARAVEL_STORAGE_PATH') ?: dirname(__DIR__).'/storage';
foreach (['app/private', 'app/public', 'framework/cache/data', 'framework/cache/dompdf', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
    $path = $storage.'/'.$directory;
    if (! is_dir($path) && ! @mkdir($path, 0755, true) && ! is_dir($path)) {
        http_response_code(503);
        exit('Application storage unavailable.');
    }
}

$documentRoot = realpath(dirname(__DIR__).'/public');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (str_contains($path, "\0") || str_contains($path, '\\') || preg_match('~(?:^|/)\.[^/]*(?:/|$)~', $path)) {
    http_response_code(404);
    exit('Not found.');
}

$file = realpath($documentRoot.$path);
if ($file && str_starts_with($file, $documentRoot.DIRECTORY_SEPARATOR) && is_file($file)) {
    if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mjs') {
        header('Content-Type: application/javascript; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        return true;
    }
    if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'php') {
        return false;
    }
}

require $documentRoot.'/index.php';
