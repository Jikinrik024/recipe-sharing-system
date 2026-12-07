<?php
// Copy these values into config/local.php on a production server; local.php is ignored by Git.
$settings = ['host' => 'localhost', 'database' => 'savore', 'username' => 'root', 'password' => ''];
$local = __DIR__ . '/local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) $settings = array_replace($settings, $override);
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
$databaseUrl = getenv('DATABASE_URL') ?: ($settings['database_url'] ?? '');

if ($databaseUrl !== '') {
    $connection = parse_url($databaseUrl);
    if ($connection === false || empty($connection['scheme']) || empty($connection['host']) || empty($connection['path'])) {
        throw new RuntimeException('DATABASE_URL must be a valid MySQL or PostgreSQL connection URL');
    }

    $scheme = strtolower($connection['scheme']);
    $driver = match ($scheme) {
        'postgres', 'postgresql' => 'pgsql',
        'mysql' => 'mysql',
        default => throw new RuntimeException('DATABASE_URL must use mysql:// or postgresql://'),
    };
    $host = $connection['host'];
    $port = $connection['port'] ?? ($driver === 'pgsql' ? 5432 : 3306);
    $database = rawurldecode(ltrim($connection['path'], '/'));
    $username = rawurldecode($connection['user'] ?? '');
    $password = rawurldecode($connection['pass'] ?? '');

    if ($driver === 'pgsql') {
        // Keep bound parameters without a named statement tied to one pooler connection.
        $options[PHP_VERSION_ID >= 80500 ? Pdo\Pgsql::ATTR_DISABLE_PREPARES : PDO::PGSQL_ATTR_DISABLE_PREPARES] = true;
        parse_str($connection['query'] ?? '', $query);
        $sslMode = $query['sslmode'] ?? 'require';
        if (!in_array($sslMode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
            throw new RuntimeException('DATABASE_URL contains an unsupported PostgreSQL sslmode');
        }
        $dsn = "pgsql:host={$host};port={$port};dbname={$database};sslmode={$sslMode}";
    } else {
        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
    }

    return new PDO($dsn, $username, $password, $options);
}

$driver = $settings['driver'] ?? 'mysql';
if ($driver === 'pgsql') {
    $options[PHP_VERSION_ID >= 80500 ? Pdo\Pgsql::ATTR_DISABLE_PREPARES : PDO::PGSQL_ATTR_DISABLE_PREPARES] = true;
    $sslMode = $settings['sslmode'] ?? 'require';
    if (!in_array($sslMode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
        throw new RuntimeException('Unsupported PostgreSQL sslmode in config/local.php');
    }
    $dsn = "pgsql:host={$settings['host']};port=" . ($settings['port'] ?? 5432)
        . ";dbname={$settings['database']};sslmode={$sslMode}";
} elseif ($driver === 'mysql') {
    $dsn = "mysql:host={$settings['host']};port=" . ($settings['port'] ?? 3306)
        . ";dbname={$settings['database']};charset=utf8mb4";
} else {
    throw new RuntimeException('Database driver must be mysql or pgsql');
}

return new PDO($dsn, $settings['username'], $settings['password'], $options);
