<?php

declare(strict_types=1);

use App\Core\Env;

$databaseUrl = Env::get('DATABASE_URL') ?? Env::get('SUPABASE_DB_URL');
if ($databaseUrl !== null) {
    $parts = parse_url($databaseUrl);
    if (is_array($parts) && !empty($parts['host'])) {
        parse_str((string) ($parts['query'] ?? ''), $queryParams);
        $port = (int) ($parts['port'] ?? 5432);
        return [
            'driver' => 'pgsql',
            'host' => (string) $parts['host'],
            'port' => $port,
            'database' => ltrim((string) ($parts['path'] ?? '/postgres'), '/') ?: 'postgres',
            'username' => rawurldecode((string) ($parts['user'] ?? 'postgres')),
            'password' => rawurldecode((string) ($parts['pass'] ?? '')),
            'sslmode' => (string) ($queryParams['sslmode'] ?? 'require'),
            'emulate_prepares' => $port === 6543 || Env::get('DB_EMULATE_PREPARES') === '1',
            'charset' => 'utf8',
        ];
    }
}

$projectUrl = Env::get('SUPABASE_URL') ?? Env::get('project_url') ?? '';
$projectRef = '';
if ($projectUrl !== '' && preg_match('#https?://([a-z0-9-]+)\.supabase\.co#i', $projectUrl, $m)) {
    $projectRef = $m[1];
}

$driver = strtolower((string) (Env::get('DB_DRIVER', 'pgsql') ?? 'pgsql'));
$explicitHost = Env::get('DB_HOST');
$connectionMode = strtolower((string) (Env::get('DB_CONNECTION_MODE', 'pooler') ?? 'pooler'));

if ($explicitHost !== null) {
    $host = $explicitHost;
    $defaultUser = $projectRef !== '' && str_contains($host, 'pooler.supabase.com')
        ? 'postgres.' . $projectRef
        : 'postgres';
} elseif ($projectRef !== '') {
    if ($connectionMode === 'direct') {
        $host = 'db.' . $projectRef . '.supabase.co';
        $defaultUser = 'postgres';
    } else {
        $host = Env::get('DB_POOLER_HOST', 'aws-1-eu-west-1.pooler.supabase.com') ?? 'aws-1-eu-west-1.pooler.supabase.com';
        $defaultUser = 'postgres.' . $projectRef;
    }
} else {
    $host = '127.0.0.1';
    $defaultUser = 'postgres';
}

$port = (int) (Env::get('DB_PORT', $driver === 'mysql' ? '3306' : '5432') ?? 5432);

return [
    'driver' => $driver,
    'host' => $host,
    'port' => $port,
    'database' => Env::get('DB_NAME', $driver === 'mysql' ? 'nexohr' : 'postgres') ?? 'postgres',
    'username' => Env::get('DB_USER', $defaultUser) ?? $defaultUser,
    'password' => Env::get('DB_PASS') ?? Env::get('database_pass') ?? Env::get('SUPABASE_DB_PASSWORD') ?? '',
    'sslmode' => Env::get('DB_SSLMODE', 'require') ?? 'require',
    'emulate_prepares' => $port === 6543 || Env::get('DB_EMULATE_PREPARES') === '1',
    'charset' => $driver === 'mysql' ? 'utf8mb4' : 'utf8',
];
