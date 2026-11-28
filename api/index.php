<?php

$storage = sys_get_temp_dir().'/cargotrace';
foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'bootstrap', 'logs'] as $directory) {
    $path = $storage.'/'.$directory;
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('Could not initialize Laravel temporary storage.');
    }
}

foreach ([
    'LARAVEL_STORAGE_PATH' => $storage,
    'VIEW_COMPILED_PATH' => $storage.'/framework/views',
] + (PHP_OS_FAMILY === 'Windows' ? [] : [
    'APP_SERVICES_CACHE' => $storage.'/bootstrap/services.php',
    'APP_PACKAGES_CACHE' => $storage.'/bootstrap/packages.php',
]) as $name => $value) {
    $_ENV[$name] = $_SERVER[$name] = $value;
}

require dirname(__DIR__).'/public/index.php';
