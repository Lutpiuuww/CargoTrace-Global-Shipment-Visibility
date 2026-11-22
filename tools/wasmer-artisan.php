<?php

declare(strict_types=1);

// Release commands are deliberately separate from package preparation and deployment.
$appRoot = dirname(__DIR__).'/build/wasmer/app';
$environmentFile = $argv[1] ?? '';
$command = $argv[2] ?? '';
$allowed = ['migrate', 'migrate:status', 'cargotrace:create-admin', 'cargotrace:check-deploy', 'cargotrace:seed-booking-rates'];
if (! is_file($appRoot.'/vendor/autoload.php') || ! is_file($environmentFile) || ! in_array($command, $allowed, true)) {
    fwrite(STDERR, "Usage: php tools/wasmer-artisan.php PRIVATE_ENV_FILE {migrate|migrate:status|cargotrace:create-admin|cargotrace:check-deploy|cargotrace:seed-booking-rates} [options]\nBuild the package first. No command ran.\n");
    exit(1);
}
$realEnvironmentFile = realpath($environmentFile);
$releaseRoot = realpath(dirname($appRoot));
if (str_starts_with($realEnvironmentFile, $releaseRoot.DIRECTORY_SEPARATOR)) {
    fwrite(STDERR, "The private environment file must be outside the upload directory. No command ran.\n");
    exit(1);
}
require $appRoot.'/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname($realEnvironmentFile), basename($realEnvironmentFile))->load();
if (($_ENV['APP_DEBUG'] ?? 'false') !== 'false') {
    fwrite(STDERR, "APP_DEBUG must be false for release commands.\n");
    exit(1);
}
$app = require $appRoot.'/bootstrap/app.php';
exit($app->handleCommand(new Symfony\Component\Console\Input\ArgvInput(array_merge(['artisan'], array_slice($argv, 2)))));
