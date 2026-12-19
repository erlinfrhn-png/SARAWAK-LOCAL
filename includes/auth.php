<?php
require_once __DIR__ . '/../config/db.php';
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
session_start();
if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last'] = time();
function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
function go($url)
{
    header('Location: ' . $url);
    exit;
}
function user()
{
    global $pdo;
    if (empty($_SESSION['uid'])) return null;
    $s = $pdo->prepare('SELECT * FROM users WHERE user_id=?');
    $s->execute([$_SESSION['uid']]);
    return $s->fetch() ?: null;
}
function require_role($role)
{
    $u = user();
    if (!$u) go('login.php');
    if ($u['role'] !== $role) {
        http_response_code(403);
        exit('Access denied / Akses ditolak');
    }
    return $u;
}
function csrf()
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function token()
{
    echo '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
}
function check_post()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['csrf'] ?? null) || !hash_equals(csrf(), $_POST['csrf'])) {
        http_response_code(400);
        exit('Invalid request');
    }
}
function field($key)
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}
function account_data()
{
    $d = [];
    foreach (['full_name', 'email', 'contact_number', 'delivery_address', 'postcode', 'city', 'state'] as $k) $d[$k] = field($k);
    return $d;
}
function validate_account($d)
{
    $errors = [];
    foreach (['full_name' => 100, 'email' => 100, 'contact_number' => 15, 'delivery_address' => 200, 'postcode' => 5, 'city' => 100, 'state' => 50] as $k => $max) {
        if ($d[$k] === '' || strlen($d[$k]) > $max) $errors[] = 'Invalid ' . str_replace('_', ' ', $k);
    }
    if (!preg_match('/^[\p{L}\p{M} .\x27@-]+$/u', $d['full_name'])) $errors[] = 'Enter a valid full name.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
    if (!preg_match('/^\+?[0-9]{7,14}$/D', $d['contact_number'])) $errors[] = 'Contact number must contain 7–14 digits (optional +).';
    if (!preg_match('/^[0-9]{5}$/D', $d['postcode'])) $errors[] = 'Postcode must have five digits.';
    return $errors;
}
function password_errors($p)
{
    return strlen($p) < 10 || strlen($p) > 72 || strpos($p, "\0") !== false || !preg_match('/[A-Z]/', $p) || !preg_match('/[a-z]/', $p) || !preg_match('/[0-9]/', $p) || !preg_match('/[^a-zA-Z0-9\s]/', $p) ? ['Password needs 10–72 bytes, uppercase, lowercase, number and special character.'] : [];
}
function password_input($key = 'password')
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}
function account_fields($d)
{
    foreach (['full_name' => 'Full name / Nama penuh', 'email' => 'Email / Emel', 'contact_number' => 'Contact number / Telefon', 'delivery_address' => 'Delivery address / Alamat', 'postcode' => 'Postcode / Poskod', 'city' => 'City / Bandar', 'state' => 'State / Negeri'] as $k => $label) {
        echo '<label>' . e($label) . '<input required name="' . $k . '" type="' . ($k === 'email' ? 'email' : ($k === 'contact_number' ? 'tel' : 'text')) . '" value="' . e($d[$k] ?? '') . '"></label>';
    }
}
function page_start($title, $errors = [])
{
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . '</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/auth.css"><body><header class="account-header"><a href="index.php">SARAWAK <span>LOKAL.</span></a><nav>';
    require __DIR__ . '/account_nav.php';
    echo '</nav></header><main class="account-card"><h1>' . e($title) . '</h1>';
    foreach ($errors as $err) echo '<p class="account-error" role="alert">' . e($err) . '</p>';
}
function page_end()
{
    echo '</main></body></html>';
}
