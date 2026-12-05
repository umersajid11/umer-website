<?php
// Returns a PDO connection, or null if the database is not connected yet.
// Pages must handle a null return gracefully — never crash on a missing DB.
// Security headers are sent here because this file is loaded first by
// every page on the site (public, admin and user), before any output.
require_once __DIR__ . '/security_headers.php';
send_security_headers();
function get_db_connection() {
    static $pdo = null;
    static $tried = false;
    if ($tried) {
        return $pdo;
    }
    $tried = true;
    $config = require __DIR__ . '/config.php';
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['name'],
        $config['charset']
    );
    try {
        $pdo = new PDO($dsn, $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Real prepared statements, never emulated ones: placeholders
            // are never interpolated into the SQL string by PHP.
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (Throwable $e) {
        // Intentionally silent: callers show a "database not connected yet" notice.
        $pdo = null;
    }
    return $pdo;
}

function db_is_connected() {
    return get_db_connection() !== null;
}
