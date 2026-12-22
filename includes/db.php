<?php
// includes/db.php

// Ensure load_env is only defined once
if (!function_exists('load_env')) {
    function load_env(string $path): void {
        if (!file_exists($path)) return;
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            if (!str_contains($line, '=')) continue;
            [$key, $val] = array_map('trim', explode('=', $line, 2));
            if ($key !== '') $_ENV[$key] = $val;
        }
    }
}

// Load env from project root
$envPath = __DIR__ . '/../.env';
load_env($envPath);

$host = $_ENV['DB_HOST'] ?? '127.0.0.1';
$db   = $_ENV['DB_NAME'] ?? 'dashandots_cms';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// One connection per request: the host caps connections per database user, so
// reuse the CMS hook's, and let the hook reuse this one.
$pdo = $GLOBALS['site_pdo'] ?? null;
for ($attempt = 1; !$pdo instanceof PDO; $attempt++) {
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (\PDOException $e) {
        if ($attempt < 4) {
            usleep(150000 * $attempt); // a busy moment usually passes
            continue;
        }
        error_log('Database connection failed: ' . $e->getMessage());
        if (!headers_sent()) {
            // Not 200: search engines must not index the error in place of the page.
            http_response_code(503);
            header('Retry-After: 30');
        }
        die('Database connection failed. Please check configuration and ensure the database exists.');
    }
}
$GLOBALS['site_pdo'] = $pdo;
