<?php
// Database connection, session and shared helper functions
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'samadhan');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die('Database connection failed. Import install.sql and check config.php.');
}

const STATUSES = ['Pending', 'Assigned', 'In Progress', 'Resolved', 'Rejected'];
const PRIORITIES = ['Normal', 'High', 'Urgent'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($p) { header('Location: ' . $p); exit; }
function user() { return $_SESSION['user'] ?? null; }

function require_login($roles = []) {
    if (!user()) redirect('login.php');
    if ($roles && !in_array(user()['role'], $roles, true)) {
        http_response_code(403); die('Access denied.');
    }
}
function csrf_field() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_check() {
    if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        http_response_code(419); die('Session expired. Go back and try again.');
    }
}
function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$type, $msg]; }
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        echo '<p class="' . ($_SESSION['flash'][0] === 'ok' ? 'ok' : 'alert') . '">' . e($_SESSION['flash'][1]) . '</p>';
        unset($_SESSION['flash']);
    }
}

function badge($s) {
    return '<span class="pill s-' . strtolower(str_replace(' ', '', $s)) . '">' . e($s) . '</span>';
}
function priority_dot($p) {
    $c = ['Urgent' => '#d6455d', 'High' => '#e9972b', 'Normal' => '#1f9d63'][$p] ?? '#1f9d63';
    return '<span class="pr" style="--c:' . $c . '">' . e($p) . '</span>';
}
function tracker($status) {
    $i = ['Pending' => 0, 'Assigned' => 1, 'In Progress' => 2, 'Resolved' => 3, 'Rejected' => 3][$status] ?? 0;
    $labels = ['Received', 'Assigned', 'In progress', $status === 'Rejected' ? 'Rejected' : 'Resolved'];
    $h = '<div class="steps">';
    foreach ($labels as $n => $l) $h .= '<div class="step' . ($n <= $i ? ' done' : '') . '">' . $l . '</div>';
    return $h . '</div>';
}

// Which complaints the logged-in user may see (alias "c" = complaints)
function scope() {
    $u = user();
    if ($u['role'] === 'admin') return ['1=1', []];
    if ($u['role'] === 'staff') return ['c.assigned_to = ?', [$u['id']]];
    return ['c.citizen_id = ?', [$u['id']]];
}
function status_counts($pdo) {
    [$w, $a] = scope();
    $st = $pdo->prepare("SELECT c.status, COUNT(*) n FROM complaints c WHERE $w GROUP BY c.status");
    $st->execute($a);
    $out = array_fill_keys(STATUSES, 0);
    foreach ($st as $r) $out[$r['status']] = (int)$r['n'];
    $out['Total'] = array_sum($out);
    return $out;
}
function log_update($pdo, $cid, $uid, $status, $remark) {
    $pdo->prepare('INSERT INTO complaint_updates (complaint_id,user_id,status,remark) VALUES (?,?,?,?)')
        ->execute([$cid, $uid, $status, $remark]);
}