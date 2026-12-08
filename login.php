<?php
/**
 * Hetxa OMS — Login Page
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

startOmsSession();

if ($existing = currentUser()) {
    header('Location: ' . getDefaultLandingPage($existing['role']));
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare('
            SELECT id, company_id, name, email, password_hash, role, is_active
            FROM users
            WHERE email = ?
            LIMIT 1
        ');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } elseif ((int) $user['is_active'] !== 1) {
            $error = 'Your account is deactivated. Contact your Administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['oms_user'] = [
                'id'         => (int) $user['id'],
                'company_id' => (int) $user['company_id'],
                'name'       => $user['name'],
                'email'      => $user['email'],
                'role'       => $user['role'],
            ];

            $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $user['id']]);

            $next = trim((string) ($_GET['next'] ?? $_POST['next'] ?? ''));
            if ($next !== '' && strpos($next, '//') === false && strpos($next, 'login.php') === false) {
                header('Location: ' . $next);
            } else {
                header('Location: ' . getDefaultLandingPage($user['role']));
            }
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Hetxa OMS</title>
    <link rel="icon" type="image/png" href="assets/img/fav.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: radial-gradient(circle at top left, #fff4ed 0%, #f4f6f9 45%, #e5e7eb 100%);
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 32px 30px;
            box-shadow: 0 20px 45px -12px rgba(15, 23, 42, 0.14);
        }
        .login-logo {
            display: flex;
            justify-content: center;
            margin-bottom: 18px;
        }
        .login-logo img {
            max-width: 175px;
            height: auto;
        }
        .login-title {
            text-align: center;
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .login-sub {
            text-align: center;
            font-size: 13px;
            color: #64748b;
            margin-bottom: 22px;
        }
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .login-form .input {
            height: 42px;
            border-radius: 10px;
            border: 1.5px solid #e2e8f0;
            padding: 0 13px;
        }
        .login-form .input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3.5px rgba(255, 90, 0, 0.12);
        }
        .btn-login-submit {
            height: 44px;
            border-radius: 10px;
            background: linear-gradient(135deg, #ffa800, #ff5a00);
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(255, 90, 0, 0.3);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            margin-top: 4px;
        }
        .btn-login-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(255, 90, 0, 0.38);
        }
        .demo-roles-box {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px dashed #e2e8f0;
        }
        .demo-roles-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            text-align: center;
            margin-bottom: 10px;
        }
        .demo-role-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .demo-role-btn {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            padding: 7px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            text-align: left;
            transition: all 0.15s ease;
        }
        .demo-role-btn:hover {
            background: #fff5ee;
            border-color: #ffd8bd;
            color: #c2410c;
        }
        .demo-role-btn small {
            display: block;
            font-size: 10.5px;
            color: #64748b;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-logo">
            <img src="assets/img/hetxa-logo.png" alt="Hetxa OMS">
        </div>
        <h1 class="login-title">Sign In to Hetxa OMS</h1>
        <p class="login-sub">Order Management &amp; Fulfillment Portal</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" style="margin-bottom:14px; font-size:13px;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <input type="hidden" name="next" value="<?= htmlspecialchars($_GET['next'] ?? '') ?>">
            <div class="form-group">
                <label for="loginEmail">Email Address</label>
                <input type="email" id="loginEmail" name="email" class="input" value="<?= htmlspecialchars($email) ?>" placeholder="admin@hetxa.lk" required autofocus>
            </div>
            <div class="form-group">
                <label for="loginPassword">Password</label>
                <input type="password" id="loginPassword" name="password" class="input" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn-login-submit">Sign In &rarr;</button>
        </form>

        <div class="demo-roles-box">
            <div class="demo-roles-title">Quick Demo Role Login (Password: password123)</div>
            <div class="demo-role-grid">
                <button type="button" class="demo-role-btn" onclick="fillDemo('admin@hetxa.lk')">
                    Admin <small>Full Access &amp; Users</small>
                </button>
                <button type="button" class="demo-role-btn" onclick="fillDemo('operator@hetxa.lk')">
                    Order Operator <small>Orders &amp; Catalog</small>
                </button>
                <button type="button" class="demo-role-btn" onclick="fillDemo('packing@hetxa.lk')">
                    Packing Staff <small>Dispatch &amp; Labels</small>
                </button>
                <button type="button" class="demo-role-btn" onclick="fillDemo('accounts@hetxa.lk')">
                    Accounts <small>Reports &amp; Returns</small>
                </button>
            </div>
        </div>
    </div>

    <script>
        function fillDemo(email) {
            document.getElementById('loginEmail').value = email;
            document.getElementById('loginPassword').value = 'password123';
        }
    </script>
</body>
</html>
