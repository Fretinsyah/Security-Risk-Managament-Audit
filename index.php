<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    redirect('/modules/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['org_id']    = $user['organization_id'];
            redirect('/modules/dashboard.php');
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SRM Audit Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #831843 0%, #9d174d 30%, #db2777 65%, #f472b6 100%);
            display: flex; align-items: center; justify-content: center;
            position: relative; overflow: hidden;
        }
        /* Decorative blobs */
        body::before, body::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            opacity: 0.15;
            filter: blur(60px);
        }
        body::before { width: 400px; height: 400px; background: #fbcfe8; top: -100px; left: -100px; }
        body::after  { width: 300px; height: 300px; background: #fdf2f8; bottom: -80px; right: -80px; }

        .login-wrap {
            width: 100%; max-width: 440px;
            padding: 1rem;
            position: relative; z-index: 1;
        }
        .login-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(131,24,67,0.35);
            padding: 2.5rem;
        }
        .login-logo {
            width: 62px; height: 62px;
            background: linear-gradient(135deg, #db2777, #be185d);
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; color: #fff;
            margin: 0 auto 1rem;
            box-shadow: 0 4px 16px rgba(190,24,93,0.4);
        }
        .login-title { font-size: 1.4rem; font-weight: 700; color: #831843; text-align: center; }
        .login-subtitle { color: #be185d; font-size: 0.82rem; text-align: center; opacity: 0.75; }

        .form-label { font-weight: 600; font-size: 0.83rem; color: #9d174d; }
        .form-control { padding: 0.7rem 1rem; border-color: #fbcfe8; font-size: 0.9rem; border-radius: 10px; }
        .form-control:focus { border-color: #db2777; box-shadow: 0 0 0 3px rgba(219,39,119,0.14); }
        .input-group-text { background: #fdf2f8; border-color: #fbcfe8; color: #db2777; border-radius: 10px 0 0 10px; }
        .input-group .form-control { border-radius: 0 10px 10px 0; }

        .btn-login {
            background: linear-gradient(90deg, #db2777, #be185d);
            color: #fff; border: none;
            padding: 0.78rem; font-weight: 600; border-radius: 10px;
            width: 100%; font-size: 0.95rem;
            box-shadow: 0 4px 14px rgba(190,24,93,0.35);
            transition: all 0.2s;
        }
        .btn-login:hover { background: linear-gradient(90deg, #be185d, #9d174d); color: #fff; transform: translateY(-1px); box-shadow: 0 6px 18px rgba(190,24,93,0.4); }

        .demo-creds { background: #fdf2f8; border: 1px solid #fbcfe8; border-radius: 12px; padding: 0.85rem 1rem; font-size: 0.79rem; }
        .demo-creds strong { color: #9d174d; }
        .demo-creds code { background: #fce7f3; color: #be185d; padding: 1px 6px; border-radius: 5px; }

        .framework-badge {
            display: inline-flex; align-items: center; gap: 5px;
            background: linear-gradient(90deg, #fce7f3, #fdf2f8);
            color: #be185d; border: 1px solid #fbcfe8;
            border-radius: 20px; padding: 3px 12px;
            font-size: 0.72rem; font-weight: 600;
        }
    </style>
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-logo"><i class="bi bi-shield-check"></i></div>
        <div class="login-title">SRM Audit Platform</div>
        <div class="login-subtitle mt-1">AI-Assisted Cybersecurity Risk Assessment</div>
        <div class="text-center mt-2 mb-3">
            <span class="framework-badge"><i class="bi bi-diagram-3"></i> NIST Cybersecurity Framework</span>
        </div>

        <?php if ($error): ?>
        <div class="alert d-flex align-items-center gap-2 py-2 small mb-3" style="background:#fdf2f8;border:1px solid #f9a8d4;color:#9d174d;border-radius:10px">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Enter username"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                </div>
            </div>
            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
            </button>
        </form>

        <div class="demo-creds mt-3">
            <div class="mb-1"><strong>🔑 Demo Credentials</strong></div>
            <div>Admin: <code>admin</code> / <code>password</code></div>
            <div>Auditor: <code>auditor1</code> / <code>password</code></div>
            <div>Auditee: <code>auditee1</code> / <code>password</code></div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
