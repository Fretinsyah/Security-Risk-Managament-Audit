<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$base = BASE_PATH;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SRM Audit Platform — NIST CSF</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --pink-50:  #fdf2f8;
            --pink-100: #fce7f3;
            --pink-200: #fbcfe8;
            --pink-300: #f9a8d4;
            --pink-400: #f472b6;
            --pink-500: #ec4899;
            --pink-600: #db2777;
            --pink-700: #be185d;
            --pink-800: #9d174d;
            --pink-900: #831843;
            --sidebar-width: 260px;
            --accent: #db2777;
            --accent-dark: #be185d;
        }
        * { font-family: 'Inter', sans-serif; box-sizing: border-box; }
        body { background: var(--pink-50); min-height: 100vh; color: #1e293b; }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--pink-50); }
        ::-webkit-scrollbar-thumb { background: var(--pink-300); border-radius: 3px; }

        /* SIDEBAR */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(175deg, var(--pink-900) 0%, var(--pink-800) 50%, var(--pink-700) 100%);
            min-height: 100vh;
            position: fixed; top: 0; left: 0;
            z-index: 1000; overflow-y: auto;
        }
        .sidebar-brand {
            padding: 1.4rem 1.2rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            background: rgba(0,0,0,0.15);
        }
        .sidebar-brand h5 { color: #fff; font-weight: 700; font-size: 0.95rem; margin: 0; }
        .sidebar-brand small { color: var(--pink-300); font-size: 0.7rem; }
        .sidebar-logo-box {
            background: linear-gradient(135deg, var(--pink-400), var(--pink-600));
            width: 34px; height: 34px; border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        .sidebar-section {
            padding: 0.9rem 1.2rem 0.3rem;
            color: var(--pink-300);
            font-size: 0.63rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.12em;
            opacity: 0.85;
        }
        .sidebar .nav-link {
            color: var(--pink-200);
            padding: 0.5rem 1.2rem;
            font-size: 0.82rem;
            display: flex; align-items: center; gap: 0.65rem;
            text-decoration: none;
            transition: all 0.18s ease;
            border-left: 3px solid transparent;
            margin: 1px 0;
        }
        .sidebar .nav-link i { font-size: 0.95rem; width: 1.1rem; text-align: center; }
        .sidebar .nav-link:hover {
            color: #fff;
            background: rgba(255,255,255,0.12);
            border-left-color: var(--pink-300);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background: rgba(255,255,255,0.2);
            border-left-color: #fff;
            font-weight: 600;
        }
        .sidebar-divider { border: none; border-top: 1px solid rgba(255,255,255,0.1); margin: 0.5rem 1.2rem; }
        .btn-logout-sidebar {
            display: flex; align-items: center; justify-content: center; gap: 0.4rem;
            background: rgba(255,255,255,0.1);
            color: var(--pink-200);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-size: 0.82rem;
            text-decoration: none;
            transition: all 0.18s;
            width: 100%;
        }
        .btn-logout-sidebar:hover { background: rgba(255,255,255,0.2); color: #fff; }

        /* TOPBAR */
        .main-content { margin-left: var(--sidebar-width); min-height: 100vh; }
        .topbar {
            background: linear-gradient(90deg, var(--pink-800), var(--pink-600));
            padding: 0.75rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
            box-shadow: 0 2px 10px rgba(157,23,77,0.35);
        }
        .topbar .page-title { font-size: 1rem; font-weight: 600; color: #fff; margin: 0; }
        .topbar-btn {
            background: rgba(255,255,255,0.15);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 8px;
            font-size: 0.82rem;
            padding: 0.3rem 0.8rem;
            cursor: pointer;
        }
        .topbar-btn:hover { background: rgba(255,255,255,0.25); color: #fff; }
        .topbar .dropdown-menu { border: 1px solid var(--pink-200); }
        .topbar .dropdown-item:hover { background: var(--pink-50); color: var(--pink-700); }
        .content-area { padding: 1.5rem; }

        /* CARDS */
        .card { border: 1px solid var(--pink-200); border-radius: 14px; box-shadow: 0 2px 8px rgba(219,39,119,0.07); background: #fff; }
        .card-header {
            background: linear-gradient(90deg, var(--pink-50), #fff);
            border-bottom: 1px solid var(--pink-200);
            border-radius: 13px 13px 0 0 !important;
            font-weight: 600; color: var(--pink-800); padding: 0.8rem 1rem;
        }
        .card-footer { background: var(--pink-50); border-top: 1px solid var(--pink-200); }

        /* STAT CARDS */
        .stat-card {
            background: #fff; border: 1px solid var(--pink-200); border-radius: 14px;
            padding: 1.2rem; display: flex; align-items: center; gap: 1rem;
            box-shadow: 0 2px 8px rgba(219,39,119,0.07);
            transition: box-shadow 0.2s, transform 0.2s;
        }
        .stat-card:hover { box-shadow: 0 4px 16px rgba(219,39,119,0.15); transform: translateY(-1px); }
        .stat-icon { width: 52px; height: 52px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
        .stat-card h3 { font-size: 1.7rem; font-weight: 700; margin: 0; color: var(--pink-800); }
        .stat-card p  { font-size: 0.78rem; color: #64748b; margin: 0; }

        /* BUTTONS */
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn-primary:hover, .btn-primary:focus { background: var(--accent-dark); border-color: var(--accent-dark); color: #fff; }
        .btn-outline-primary { color: var(--accent); border-color: var(--accent); }
        .btn-outline-primary:hover { background: var(--accent); border-color: var(--accent); color: #fff; }

        /* FORMS */
        .form-label { font-weight: 500; font-size: 0.85rem; color: var(--pink-800); }
        .form-control, .form-select { font-size: 0.85rem; border-color: var(--pink-200); }
        .form-control:focus, .form-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(219,39,119,0.12); }
        .input-group-text { background: var(--pink-50); border-color: var(--pink-200); color: var(--pink-600); }

        /* TABLES */
        .table th { font-size: 0.75rem; color: var(--pink-700); font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; background: var(--pink-50); }
        .table td { font-size: 0.85rem; vertical-align: middle; }
        .table-hover tbody tr:hover { background: var(--pink-50) !important; }

        /* MISC */
        .progress { background: var(--pink-100); }
        .alert-info { background: var(--pink-50); border-color: var(--pink-300); color: var(--pink-800); }
        .badge.bg-primary { background: var(--accent) !important; }
        .text-primary { color: var(--accent) !important; }
        a { color: var(--accent); }
        a:hover { color: var(--accent-dark); }
        code { color: var(--pink-700); background: var(--pink-50); padding: 1px 5px; border-radius: 4px; font-size: 0.82rem; }
        hr { border-color: var(--pink-100); }
        .btn-sm { font-size: 0.78rem; }
    </style>
</head>
<body>

<nav class="sidebar">
    <div class="sidebar-brand">
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="sidebar-logo-box">
                <i class="bi bi-shield-check text-white fs-5"></i>
            </div>
            <div>
                <h5 class="mb-0">SRM Audit</h5>
                <small>NIST CSF Framework</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?= getRoleBadge($user['role']) ?>
            <small style="color:var(--pink-200);font-size:0.78rem"><?= htmlspecialchars($user['full_name']) ?></small>
        </div>
    </div>

    <div class="sidebar-section">Main</div>
    <a href="<?= $base ?>/modules/dashboard.php" class="nav-link <?= $currentPage==='dashboard'?'active':'' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>

    <div class="sidebar-section">Risk Assessment</div>
    <a href="<?= $base ?>/modules/organizations.php" class="nav-link <?= $currentPage==='organizations'?'active':'' ?>"><i class="bi bi-building"></i> Organizations</a>
    <a href="<?= $base ?>/modules/assets.php"        class="nav-link <?= $currentPage==='assets'?'active':'' ?>"><i class="bi bi-server"></i> Asset Inventory</a>
    <a href="<?= $base ?>/modules/vulnerabilities.php" class="nav-link <?= $currentPage==='vulnerabilities'?'active':'' ?>"><i class="bi bi-bug"></i> Vulnerabilities</a>
    <a href="<?= $base ?>/modules/risk_assessment.php" class="nav-link <?= $currentPage==='risk_assessment'?'active':'' ?>"><i class="bi bi-graph-up-arrow"></i> Risk Assessment</a>

    <div class="sidebar-section">Security Audit</div>
    <a href="<?= $base ?>/modules/audit_checklist.php" class="nav-link <?= $currentPage==='audit_checklist'?'active':'' ?>"><i class="bi bi-clipboard-check"></i> Audit Checklist</a>
    <a href="<?= $base ?>/modules/evidence.php"    class="nav-link <?= $currentPage==='evidence'?'active':'' ?>"><i class="bi bi-folder2-open"></i> Evidence</a>
    <a href="<?= $base ?>/modules/compliance.php"  class="nav-link <?= $currentPage==='compliance'?'active':'' ?>"><i class="bi bi-percent"></i> Compliance Score</a>
    <a href="<?= $base ?>/modules/findings.php"    class="nav-link <?= $currentPage==='findings'?'active':'' ?>"><i class="bi bi-exclamation-triangle"></i> Findings</a>

    <div class="sidebar-section">AI &amp; Reports</div>
    <a href="<?= $base ?>/modules/ai_assistant.php" class="nav-link <?= $currentPage==='ai_assistant'?'active':'' ?>"><i class="bi bi-robot"></i> AI Assistant</a>
    <a href="<?= $base ?>/modules/reports.php"      class="nav-link <?= $currentPage==='reports'?'active':'' ?>"><i class="bi bi-file-earmark-text"></i> Reports</a>

    <?php if (isAdmin()): ?>
    <div class="sidebar-section">Admin</div>
    <a href="<?= $base ?>/modules/users.php" class="nav-link <?= $currentPage==='users'?'active':'' ?>"><i class="bi bi-people"></i> User Management</a>
    <?php endif; ?>

    <hr class="sidebar-divider mt-3">
    <div class="px-3 mb-4">
        <a href="<?= $base ?>/logout.php" class="btn-logout-sidebar">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</nav>

<div class="main-content">
    <div class="topbar">
        <h6 class="page-title">
            <span style="color:var(--pink-300);margin-right:6px">|</span><?= $pageTitle ?? 'Dashboard' ?>
        </h6>
        <div class="d-flex align-items-center gap-3">
            <small style="color:rgba(255,255,255,0.8)"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y') ?></small>
            <div class="dropdown">
                <button class="topbar-btn dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($user['full_name']) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text text-muted small"><?= htmlspecialchars($user['username']) ?></span></li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li><a class="dropdown-item text-danger" href="<?= $base ?>/logout.php"><i class="bi bi-box-arrow-right me-1"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="content-area">
