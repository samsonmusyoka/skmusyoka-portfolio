<?php
/**
 * PDO connection factory.
 *
 * The public site degrades gracefully to curated fallback content when the
 * database is unreachable, while write operations (contact form, admin) call
 * db_or_fail() and never pretend to succeed.
 */
declare(strict_types=1);

/**
 * Return a shared PDO connection, or null when the database is unavailable.
 */
function db(): ?PDO
{
    static $pdo = null;
    static $attempted = false;

    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    $host = (string) env('DB_HOST', '127.0.0.1');
    $port = (string) env('DB_PORT', '3306');
    $name = (string) env('DB_NAME', '');
    $user = (string) env('DB_USER', '');
    $pass = (string) env('DB_PASS', '');
    $charset = (string) env('DB_CHARSET', 'utf8mb4');

    if ($name === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
        return null;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
            PDO::ATTR_TIMEOUT            => 3,
        ]);
    } catch (Throwable $e) {
        // Never leak credentials in the message; log it for the operator.
        error_log('[skmusyoka] Database connection failed: ' . $e->getMessage());
        $pdo = null;
    }

    return $pdo;
}

/**
 * Return a PDO connection or throw. Use for admin and write paths.
 */
function db_or_fail(): PDO
{
    $pdo = db();
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('The database is not available. Check your .env database settings and import database.sql.');
    }
    return $pdo;
}

/**
 * Whether a usable database connection is present.
 */
function db_available(): bool
{
    return db() instanceof PDO;
}
