<?php
// ============================================
// SESSION & AUTHENTICATION HELPERS
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/modules/auth/login.php');
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array($_SESSION['user_role'], $roles)) {
        header('Location: ' . BASE_URL . '/index.php?error=unauthorized');
        exit;
    }
}

function currentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id'   => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'role' => $_SESSION['user_role'],
        'email'=> $_SESSION['user_email'],
    ];
}

function isAdmin()   { return isLoggedIn() && $_SESSION['user_role'] === 'admin'; }
function isAuditor() { return isLoggedIn() && ($_SESSION['user_role'] === 'auditor' || $_SESSION['user_role'] === 'admin'); }

function flashMessage($msg, $type = 'success') {
    $_SESSION['flash_msg']  = $msg;
    $_SESSION['flash_type'] = $type;
}

function getFlash() {
    if (isset($_SESSION['flash_msg'])) {
        $msg  = $_SESSION['flash_msg'];
        $type = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
        return ['msg' => $msg, 'type' => $type];
    }
    return null;
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function riskLevel($score) {
    if ($score <= 2)  return ['level' => 'Low',      'color' => 'success', 'badge' => 'bg-success'];
    if ($score <= 4)  return ['level' => 'Medium',   'color' => 'warning', 'badge' => 'bg-warning text-dark'];
    if ($score <= 6)  return ['level' => 'High',     'color' => 'danger',  'badge' => 'bg-danger'];
    return                    ['level' => 'Critical', 'color' => 'dark',    'badge' => 'bg-dark'];
}

function calcRiskScore($likelihood, $impact) {
    $map = ['Low' => 1, 'Medium' => 2, 'High' => 3];
    $l = $map[$likelihood] ?? 1;
    $i = $map[$impact]     ?? 1;
    return $l * $i;
}

function exposureLevel($employees, $systemTypes) {
    $score = 0;
    if ($employees > 1000) $score += 3;
    elseif ($employees > 100) $score += 2;
    else $score += 1;
    if (strpos($systemTypes, 'cloud') !== false) $score += 2;
    if (strpos($systemTypes, 'web') !== false)   $score += 2;
    if (strpos($systemTypes, 'mobile') !== false)$score += 1;
    if ($score >= 6) return 'Critical';
    if ($score >= 4) return 'High';
    if ($score >= 2) return 'Medium';
    return 'Low';
}

function assetCriticalityScore($confidentiality, $integrity, $availability) {
    $map = ['Low' => 1, 'Medium' => 2, 'High' => 3];
    $c = $map[$confidentiality] ?? 1;
    $i = $map[$integrity]       ?? 1;
    $a = $map[$availability]    ?? 1;
    return round(($c + $i + $a) / 3, 2);
}

// Compliance calculation
function calcCompliance($org_id) {
    $db = getDB();
    $total = $db->prepare("SELECT COUNT(*) FROM audit_results WHERE org_id = ? AND status != 'Not Applicable'");
    $total->execute([$org_id]);
    $totalCount = $total->fetchColumn();
    if ($totalCount === 0) return 0;
    $compliant = $db->prepare("SELECT COUNT(*) FROM audit_results WHERE org_id = ? AND status = 'Compliant'");
    $compliant->execute([$org_id]);
    $compliantCount = $compliant->fetchColumn();
    return round(($compliantCount / $totalCount) * 100, 1);
}
