<?php
/**
 * ERCM — copy this file to config.php and edit values.
 *   copy config.example.php config.php
 *
 * Do not commit config.php (it may contain real passwords).
 */

$host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : 'localhost';
$isLocal = (
    PHP_SAPI === 'cli'
    || $host === 'localhost'
    || $host === '127.0.0.1'
    || strpos($host, 'localhost:') === 0
    || strpos($host, '127.0.0.1:') === 0
);

if ($isLocal) {
    // Local XAMPP
    $DB_HOST = 'localhost';
    $DB_USER = 'root';
    $DB_PASS = '';
    $DB_NAME = 'ercm';
} else {
    // Production hosting — replace with your panel credentials
    $DB_HOST = 'localhost';
    $DB_USER = 'your_db_user';
    $DB_PASS = 'your_db_password';
    $DB_NAME = 'your_db_name';
}

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($mysqli->connect_errno) {
    if (!$isLocal && $DB_HOST === 'localhost') {
        $mysqli = @new mysqli('127.0.0.1', $DB_USER, $DB_PASS, $DB_NAME);
    }
}

if ($mysqli->connect_errno) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'DB connection failed: ' . $mysqli->connect_error . "\n";
    echo 'Tried db=' . $DB_NAME . ', user=' . $DB_USER . ', host=' . $DB_HOST . "\n";
    exit;
}

$mysqli->set_charset('utf8mb4');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
    $_SESSION['current_lang'] = $_GET['lang'];
}
$currentLang = isset($_SESSION['lang'])
    ? $_SESSION['lang']
    : (isset($_SESSION['current_lang']) ? $_SESSION['current_lang'] : 'en');

require_once __DIR__ . '/lang.php';
$lang = load_language($currentLang);

function t($key)
{
    global $lang;
    return isset($lang[$key]) ? $lang[$key] : $key;
}

function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}
