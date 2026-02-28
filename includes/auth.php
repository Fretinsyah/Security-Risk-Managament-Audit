<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('/index.php');
    }
}

function requireRole($roles) {
    requireLogin();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array($_SESSION['role'], $roles)) {
        redirect('/modules/dashboard.php?error=access_denied');
    }
}

function currentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id'        => $_SESSION['user_id'],
        'username'  => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role'      => $_SESSION['role'],
        'org_id'    => $_SESSION['org_id'] ?? null,
    ];
}

function isAdmin()   { return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; }
function isAuditor() { return isset($_SESSION['role']) && $_SESSION['role'] === 'auditor'; }
function isAuditee() { return isset($_SESSION['role']) && $_SESSION['role'] === 'auditee'; }

function getRoleBadge($role) {
    $map = [
        'admin'   => '<span class="badge bg-danger">Admin</span>',
        'auditor' => '<span class="badge bg-primary">Auditor</span>',
        'auditee' => '<span class="badge bg-success">Auditee</span>',
    ];
    return $map[$role] ?? '<span class="badge bg-secondary">' . htmlspecialchars($role) . '</span>';
}
?>
