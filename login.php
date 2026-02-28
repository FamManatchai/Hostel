<?php
require_once 'config.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: /hostel/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $adminUser = getSetting('admin_username', 'admin');
    $adminHash = getSetting('admin_password', '');
    
    if ($username === $adminUser && password_verify($password, $adminHash)) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        header('Location: /hostel/index.php');
        exit;
    } else {
        $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}

$hostelName = getHostelName();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ – <?= htmlspecialchars($hostelName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/hostel/css/style.css">
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; overflow:hidden; }

        /* Animated background */
        .bg-particles { position:fixed; inset:0; z-index:0; background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0f172a 100%); }
        .particle { position:absolute; border-radius:50%; animation: float 8s infinite ease-in-out; opacity:0.15; }
        .p1 { width:400px; height:400px; background: radial-gradient(circle, #6366f1, transparent); top:-10%; left:-10%; animation-delay:0s; }
        .p2 { width:300px; height:300px; background: radial-gradient(circle, #8b5cf6, transparent); bottom:-5%; right:-5%; animation-delay:-3s; }
        .p3 { width:200px; height:200px; background: radial-gradient(circle, #06b6d4, transparent); top:40%; left:60%; animation-delay:-6s; }
        @keyframes float { 0%,100%{transform:translate(0,0) scale(1);} 33%{transform:translate(30px,-30px) scale(1.05);} 66%{transform:translate(-20px,20px) scale(0.97);} }

        .login-wrapper { position:relative; z-index:1; width:100%; max-width:420px; padding:1.5rem; }

        .login-logo { text-align:center; margin-bottom:2rem; }
        .login-logo .icon { width:72px; height:72px; background: linear-gradient(135deg, #6366f1, #8b5cf6); border-radius:20px; display:inline-flex; align-items:center; justify-content:center; margin-bottom:1rem; box-shadow: 0 8px 32px rgba(99,102,241,0.4); }
        .login-logo .icon svg { width:36px; height:36px; color:#fff; }
        .login-logo h1 { font-size:1.5rem; font-weight:700; color:#fff; margin:0 0 0.25rem; }
        .login-logo p { color:#94a3b8; font-size:0.875rem; margin:0; }

        .login-card { background: rgba(255,255,255,0.05); backdrop-filter:blur(20px); border:1px solid rgba(255,255,255,0.1); border-radius:24px; padding:2rem; box-shadow: 0 25px 50px rgba(0,0,0,0.5); }

        .form-group { margin-bottom:1.25rem; }
        .form-group label { display:block; color:#cbd5e1; font-size:0.875rem; font-weight:500; margin-bottom:0.5rem; }
        .input-wrap { position:relative; }
        .input-wrap svg { position:absolute; left:14px; top:50%; transform:translateY(-50%); width:18px; height:18px; color:#64748b; }
        .form-group input { width:100%; background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.12); border-radius:12px; padding:0.75rem 1rem 0.75rem 2.75rem; color:#fff; font-size:0.95rem; font-family:inherit; box-sizing:border-box; transition:border-color 0.2s, box-shadow 0.2s; }
        .form-group input:focus { outline:none; border-color:#6366f1; box-shadow:0 0 0 3px rgba(99,102,241,0.2); }
        .form-group input::placeholder { color:#475569; }

        .error-msg { background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.3); color:#fca5a5; border-radius:10px; padding:0.75rem 1rem; font-size:0.875rem; margin-bottom:1.25rem; display:flex; align-items:center; gap:0.5rem; }

        .btn-login { width:100%; padding:0.9rem; background: linear-gradient(135deg, #6366f1, #8b5cf6); border:none; border-radius:12px; color:#fff; font-size:1rem; font-weight:600; font-family:inherit; cursor:pointer; transition:transform 0.2s, box-shadow 0.2s; box-shadow:0 4px 15px rgba(99,102,241,0.4); }
        .btn-login:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(99,102,241,0.5); }
        .btn-login:active { transform:translateY(0); }

        .login-footer { text-align:center; color:#475569; font-size:0.8rem; margin-top:1.5rem; }
    </style>
</head>
<body>
<div class="bg-particles">
    <div class="particle p1"></div>
    <div class="particle p2"></div>
    <div class="particle p3"></div>
</div>

<div class="login-wrapper">
    <div class="login-logo">
        <div class="icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
        </div>
        <h1><?= htmlspecialchars($hostelName) ?></h1>
        <p>ระบบจัดการหอพัก • Admin Panel</p>
    </div>

    <div class="login-card">
        <?php if ($error): ?>
        <div class="error-msg">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>ชื่อผู้ใช้</label>
                <div class="input-wrap">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <input type="text" name="username" placeholder="admin" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>รหัสผ่าน</label>
                <div class="input-wrap">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
            </div>
            <button type="submit" class="btn-login">เข้าสู่ระบบ</button>
        </form>
    </div>
    <div class="login-footer">© <?= date('Y') + 543 ?> <?= htmlspecialchars($hostelName) ?> • Powered by Hostel Manager</div>
</div>
</body>
</html>
