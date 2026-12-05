<?php
// Konfigurasi umum aplikasi
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

define('BASE_URL', 'http://localhost/pos_minimartUAS/');
define('APP_NAME', 'Sistem POS Minimart');

spl_autoload_register(function ($class_name) {
    foreach ([__DIR__ . '/../classes/', __DIR__ . '/../models/', __DIR__ . '/../controllers/'] as $directory) {
        $file = $directory . $class_name . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
require_once __DIR__ . '/database.php';

function isLoggedIn() { return isset($_SESSION['user_id'], $_SESSION['user_role']); }
function requireLogin() {
    if (!isLoggedIn()) { header('Location: login.php'); exit(); }
}
function requireRole($allowedRoles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], (array)$allowedRoles, true)) { header('Location: unauthorized.php'); exit(); }
}
// Sanitasi input tidak mengubah data menjadi HTML. Escape dilakukan saat output.
function sanitizeInput($data) {
    if (is_array($data)) return '';
    return trim((string)$data);
}
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken() {
    if (empty($_SESSION['_csrf_token'])) $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf_token'];
}
function verifyCsrfToken($token) {
    return is_string($token) && !empty($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], $token);
}
function requireValidCsrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
        http_response_code(403); exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
}
function csrfField() { return '<input type="hidden" name="_csrf_token" value="' . e(csrfToken()) . '">'; }
function isValidDate($date) {
    if (!is_string($date) || $date === '') return false;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}
function formatCurrency($amount) { return 'Rp ' . number_format((float)$amount, 0, ',', '.'); }
