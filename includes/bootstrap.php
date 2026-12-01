<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']);
    session_start();
}
// Derive the URL prefix from the deployed folder so both bank_system and banking-system work.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (basename($scriptDir) === 'admin') $scriptDir = dirname($scriptDir);
define('APP_BASE', rtrim($scriptDir, '/'));
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/functions.php';

set_exception_handler(static function (Throwable $exception): void {
    $databaseUnavailable = $exception instanceof DatabaseUnavailableException;
    http_response_code($databaseUnavailable ? 503 : 500);
    if (!$databaseUnavailable) {
        error_log((string) $exception);
    }
    $heading = $databaseUnavailable ? 'Database unavailable' : 'Something went wrong';
    $message = $databaseUnavailable
        ? 'The app cannot connect to MySQL. In XAMPP Control Panel, start MySQL and confirm its port is 3306. If MySQL is already running, check the DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD settings. Import database.sql into the bank_system database if it has not been set up yet.'
        : 'The request could not be completed. Please try again later.';
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'
        . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8')
        . '</title><body style="font:16px/1.5 system-ui,sans-serif;max-width:680px;margin:10vh auto;padding:0 1rem;color:#203047"><h1>'
        . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . '</h1><p>'
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
        . '</p><p>After fixing the service or settings, reload this page.</p></body></html>';
});
