<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckDeployment extends Command
{
    protected $signature = 'cargotrace:check-deploy
        {--connection-only : Check database connectivity before migrations}
        {--database : Also connect and check required database tables}
        {--skip-admin : Allow the first release before an administrator is created}';

    protected $description = 'Check production prerequisites without printing secret values or changing data';

    public function handle(): int
    {
        $checks = [
            'PHP 8.3.4+' => PHP_VERSION_ID >= 80304,
            'Production environment' => config('app.env') === 'production',
            'Debug disabled' => config('app.debug') === false,
            'Application key configured' => $this->validKey((string) config('app.key')),
            'Canonical HTTPS URL configured' => str_starts_with((string) config('app.url'), 'https://') && filter_var(config('app.url'), FILTER_VALIDATE_URL) && ! str_contains((string) config('app.url'), 'REPLACE_'),
            'Persistent database sessions' => config('session.driver') === 'database',
            'Secure, HTTP-only session cookie' => config('session.secure') === true && config('session.http_only') === true,
            'Persistent database cache' => config('cache.default') === 'database',
            'Synchronous queue for this deployment' => config('queue.default') === 'sync',
        ];
        foreach (['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl', 'pdo', 'session', 'tokenizer', 'xml'] as $extension) {
            $checks['Extension '.$extension] = extension_loaded($extension);
        }
        if (config('database.default') === 'mysql') {
            $checks['MySQL PDO driver'] = extension_loaded('pdo_mysql');
            $mysql = config('database.connections.mysql');
            $checks['MySQL host configured'] = filled($mysql['host'] ?? null);
            $checks['MySQL port configured'] = filter_var($mysql['port'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 65535],
            ]) !== false;
            $checks['MySQL database configured'] = filled($mysql['database'] ?? null);
            $checks['MySQL username configured'] = filled($mysql['username'] ?? null);
        }
        $checks['Compiled view directory writable'] = is_dir(config('view.compiled')) && is_writable(config('view.compiled'));
        if (filled(config('services.groq.key'))) {
            $checks['Groq key configured'] = true;
        } else {
            $this->line('INFO Optional assistant is not configured; core deployment checks continue.');
        }
        if ($this->option('database') || $this->option('connection-only')) {
            $mysqlConfigValid = config('database.default') !== 'mysql' || (
                $checks['MySQL host configured']
                && $checks['MySQL port configured']
                && $checks['MySQL database configured']
                && $checks['MySQL username configured']
            );
            if (! $mysqlConfigValid) {
                $checks['Database connection'] = false;
            } else {
                try {
                    DB::select('SELECT 1');
                    $checks['Database connection'] = true;
                    if ($this->option('database')) {
                        foreach (['users', 'sessions', 'cache', 'cache_locks', 'carriers', 'locations', 'shipments',
                            'shipment_items', 'tracking_events', 'shipment_exceptions', 'delay_settings', 'personal_access_tokens', 'notifications', 'audit_logs',
                            'booking_rates', 'shipment_orders', 'simulated_payments'] as $table) {
                            $checks['Database table '.$table] = Schema::hasTable($table);
                        }
                        if ($checks['Database table users'] && ! $this->option('skip-admin')) {
                            $checks['Active administrator exists'] = DB::table('users')
                                ->where('role', 'ADMINISTRATOR')->where('is_active', true)->exists();
                        }
                    }
                } catch (\Throwable) {
                    $checks['Database connection'] = false;
                }
            }
        }
        foreach ($checks as $label => $passed) {
            $this->line(($passed ? 'PASS ' : 'FAIL ').$label);
        }
        return in_array(false, array_map('boolval', $checks), true) ? self::FAILURE : self::SUCCESS;
    }

    private function validKey(string $key): bool
    {
        $bytes = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
        return is_string($bytes) && \Illuminate\Encryption\Encrypter::supported($bytes, (string) config('app.cipher'));
    }
}
