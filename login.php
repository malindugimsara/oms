<?php
/**
 * Hetxa OMS — Editorial Illustrated Login Page
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

startOmsSession();

if ($existing = currentUser()) {
    header('Location: ' . getDefaultLandingPage($existing['role']));
    exit;
}

$companySettings = getCompanySettings($pdo, 1);
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email     = trim((string) ($_POST['email'] ?? ''));
    $password  = (string) ($_POST['password'] ?? '');
    $csrfInput = (string) ($_POST['csrf_token'] ?? '');

    if (!verifyCsrfToken($csrfInput)) {
        $error = 'Security token expired. Please refresh the page and try again.';
    } elseif ($email === '' || $password === '') {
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
            regenerateCsrfToken();
            $_SESSION['oms_user'] = [
                'id'         => (int) $user['id'],
                'company_id' => (int) $user['company_id'],
                'name'       => $user['name'],
                'email'      => $user['email'],
                'role'       => $user['role'],
            ];

            $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $user['id']]);
            logAudit($pdo, 'auth', 'user_login', 'user', (int) $user['id'], $user['email'], 'Staff signed in as ' . getRoleLabel((string) $user['role']), $_SESSION['oms_user']);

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

$storeName = $companySettings['name'] ?? 'Hetxa OMS';
$storeLogo = $companySettings['logo_path'] ?? 'assets/img/hetxa-logo.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= htmlspecialchars($storeName) ?></title>
    <link rel="icon" type="image/png" href="assets/img/fav.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            background: #f6f5f1;
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #111317;
            overflow-x: hidden;
        }

        .login-stage {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 32px clamp(24px, 7.5vw, 128px);
            background: transparent;
            overflow: hidden;
        }

        /* Seamless OMS Editorial Hero Illustration anchored to bottom-left */
        .login-hero-bg {
            position: fixed;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background-color: #f6f5f1;
            display: flex;
            align-items: flex-end;
            justify-content: flex-start;
            overflow: hidden;
        }

        .login-hero-img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: left bottom;
            user-select: none;
            -webkit-user-drag: none;
        }

        /* Subtle Top-Left Brand Pill */
        .login-brand-bar {
            position: fixed;
            top: 26px;
            left: clamp(20px, 3.5vw, 44px);
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 9px 18px 9px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(17, 19, 23, 0.08);
            box-shadow: 0 10px 28px -12px rgba(17, 19, 23, 0.12);
        }

        .login-brand-bar img {
            height: 28px;
            max-width: 135px;
            object-fit: contain;
            display: block;
        }

        .login-brand-divider {
            width: 1px;
            height: 16px;
            background: rgba(17, 19, 23, 0.14);
        }

        .login-brand-tag {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #ff5a00;
        }

        /* Floating Hetxa Warm Amber-Orange Login Card (matching reference) */
        .login-float-card {
            position: relative;
            z-index: 3;
            width: 100%;
            max-width: 446px;
            border-radius: 30px;
            padding: 44px 40px 34px;
            background: linear-gradient(155deg, rgba(255, 174, 34, 0.94) 0%, rgba(255, 128, 20, 0.95) 58%, rgba(255, 90, 0, 0.96) 100%);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow:
                0 32px 68px -18px rgba(255, 90, 0, 0.34),
                0 14px 32px -14px rgba(17, 19, 23, 0.16),
                inset 0 1px 0 rgba(255, 255, 255, 0.42);
        }

        .login-heading {
            margin: 0 0 8px;
            font-size: 31px;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: #111317;
        }

        .login-subtitle {
            margin: 0 0 28px;
            font-size: 13.5px;
            font-weight: 500;
            line-height: 1.55;
            color: rgba(17, 19, 23, 0.78);
        }

        /* Error Banner inside orange card */
        .login-error-pill {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 18px;
            padding: 11px 16px;
            border-radius: 16px;
            background: rgba(17, 19, 23, 0.88);
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.4;
            box-shadow: 0 8px 20px -8px rgba(17, 19, 23, 0.45);
        }

        .login-error-pill svg {
            flex-shrink: 0;
            color: #ffa800;
        }

        /* Pill Inputs matching reference */
        .pill-field {
            position: relative;
            margin-bottom: 15px;
        }

        .pill-field-icon {
            position: absolute;
            left: 17px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #111317;
            background: none;
            border: none;
            padding: 0;
            z-index: 2;
        }

        .pill-field-icon.is-btn {
            cursor: pointer;
            transition: color 0.15s ease, transform 0.15s ease;
        }

        .pill-field-icon.is-btn:hover {
            color: #ff5a00;
            transform: translateY(-50%) scale(1.08);
        }

        .pill-input {
            width: 100%;
            height: 48px;
            padding: 0 20px 0 48px;
            border-radius: 999px;
            border: 2px solid transparent;
            background: #ffffff;
            color: #111317;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            outline: none;
            box-shadow: 0 6px 18px -8px rgba(17, 19, 23, 0.16);
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .pill-input::placeholder {
            color: #64748b;
            font-weight: 400;
        }

        .pill-input:focus {
            border-color: #111317;
            box-shadow: 0 0 0 4px rgba(17, 19, 23, 0.14), 0 8px 20px -8px rgba(17, 19, 23, 0.2);
        }

        /* Remember me + Forgot password row */
        .login-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 14px 4px 22px;
            font-size: 12.5px;
            font-weight: 600;
            color: #111317;
        }

        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            user-select: none;
            color: rgba(17, 19, 23, 0.86);
        }

        .remember-label input {
            appearance: none;
            -webkit-appearance: none;
            width: 17px;
            height: 17px;
            margin: 0;
            border-radius: 50%;
            border: 1.6px solid #111317;
            background: transparent;
            cursor: pointer;
            position: relative;
            transition: all 0.16s ease;
        }

        .remember-label input:checked {
            background: #111317;
            border-color: #111317;
        }

        .remember-label input:checked::after {
            content: '';
            position: absolute;
            left: 5px;
            top: 2px;
            width: 4px;
            height: 8px;
            border: solid #ffffff;
            border-width: 0 1.8px 1.8px 0;
            transform: rotate(42deg);
        }

        .help-trigger {
            background: none;
            border: none;
            padding: 0;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            color: rgba(17, 19, 23, 0.82);
            cursor: pointer;
            transition: color 0.15s ease;
        }

        .help-trigger:hover {
            color: #111317;
            text-decoration: underline;
        }

        .help-note {
            display: none;
            margin: -10px 0 16px;
            padding: 10px 14px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.85);
            color: #111317;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.45;
        }

        .help-note.is-open { display: block; }

        /* Obsidian Pill Login CTA matching reference */
        .btn-pill-login {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 999px;
            background: #111317;
            color: #ffffff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.01em;
            cursor: pointer;
            box-shadow: 0 14px 26px -10px rgba(17, 19, 23, 0.55);
            transition: transform 0.16s ease, background 0.16s ease, box-shadow 0.16s ease;
        }

        .btn-pill-login:hover {
            background: #1f242d;
            transform: translateY(-1px);
            box-shadow: 0 18px 30px -10px rgba(17, 19, 23, 0.65);
        }

        .btn-pill-login:active {
            transform: translateY(0);
        }

        /* Compact Quick Demo Access Pills */
        .demo-strip {
            margin-top: 26px;
            padding-top: 18px;
            border-top: 1px solid rgba(17, 19, 23, 0.14);
        }

        .demo-strip-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: rgba(17, 19, 23, 0.72);
        }

        .demo-pill-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }

        .demo-pill-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            padding: 8px 13px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.42);
            background: rgba(255, 255, 255, 0.24);
            color: #111317;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
        }

        .demo-pill-btn span {
            font-size: 10px;
            font-weight: 600;
            color: rgba(17, 19, 23, 0.68);
        }

        .demo-pill-btn:hover {
            background: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px -6px rgba(17, 19, 23, 0.22);
        }

        .demo-pill-btn:hover span {
            color: #ff5a00;
        }

        /* Subtle Footer Credit */
        .login-footnote {
            position: fixed;
            bottom: 18px;
            right: clamp(24px, 7.5vw, 128px);
            z-index: 2;
            font-size: 11.5px;
            font-weight: 600;
            color: #64748b;
        }

        /* Responsive Layout for Tablets & Mobile */
        @media (max-width: 960px) {
            .login-stage {
                justify-content: center;
                padding: 88px 20px 44px;
            }
            .login-hero-bg {
                opacity: 0.24;
            }
            .login-hero-img {
                object-fit: cover;
                object-position: center bottom;
            }
            .login-brand-bar {
                top: 18px;
                left: 50%;
                transform: translateX(-50%);
            }
            .login-float-card {
                padding: 36px 26px 28px;
                max-width: 420px;
            }
            .login-heading { font-size: 27px; }
            .login-footnote {
                position: static;
                margin-top: 18px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Full-Bleed OMS Hero Illustration -->
    <div class="login-hero-bg" aria-hidden="true">
        <img src="assets/img/login-oms-hero.jpg?v=2" alt="" class="login-hero-img">
    </div>

    <!-- Top-Left Brand Pill -->
    <header class="login-brand-bar">
        <img src="<?= htmlspecialchars($storeLogo) ?>" alt="<?= htmlspecialchars($storeName) ?>">
        <span class="login-brand-divider"></span>
        <span class="login-brand-tag">OMS Workspace</span>
    </header>

    <main class="login-stage">
        <section class="login-float-card" aria-label="Sign in">
            <h1 class="login-heading">Welcome Back</h1>
            <p class="login-subtitle">
                Sign in to <strong><?= htmlspecialchars($storeName) ?></strong><br>
                Manage orders, couriers, COD &amp; stock in one place
            </p>

            <?php if ($error !== ''): ?>
                <div class="login-error-pill" role="alert">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="omsLoginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                <input type="hidden" name="next" value="<?= htmlspecialchars($_GET['next'] ?? $_POST['next'] ?? '') ?>">

                <div class="pill-field">
                    <span class="pill-field-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2c-3.33 0-10 1.67-10 5v2h20v-2c0-3.33-6.67-5-10-5z"/>
                        </svg>
                    </span>
                    <input
                        type="email"
                        id="loginEmail"
                        name="email"
                        class="pill-input"
                        value="<?= htmlspecialchars($email) ?>"
                        placeholder="Username / email"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="pill-field">
                    <button type="button" class="pill-field-icon is-btn" id="togglePwdBtn" title="Show or hide password" aria-label="Toggle password visibility">
                        <svg id="eyeOpenIcon" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 5C7 5 2.73 8.11 1 12.5 2.73 16.89 7 20 12 20s9.27-3.11 11-7.5C21.27 8.11 17 5 12 5zm0 12.5c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                        </svg>
                        <svg id="eyeOffIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    </button>
                    <input
                        type="password"
                        id="loginPassword"
                        name="password"
                        class="pill-input"
                        placeholder="Password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="login-meta-row">
                    <label class="remember-label">
                        <input type="checkbox" id="rememberMe" name="remember" value="1">
                        <span>Remember me</span>
                    </label>
                    <button type="button" class="help-trigger" id="forgotHelpBtn">Forget password?</button>
                </div>

                <div class="help-note" id="forgotHelpNote">
                    Contact your store <strong>Administrator</strong> via <em>Users &amp; Roles</em> to reset your staff password.
                </div>

                <button type="submit" class="btn-pill-login">Login</button>
            </form>

            <div class="demo-strip">
                <div class="demo-strip-head">
                    <span>Quick Demo Access</span>
                    <span>pass: password123</span>
                </div>
                <div class="demo-pill-grid">
                    <button type="button" class="demo-pill-btn" onclick="fillDemo('admin@hetxa.lk')">
                        Admin <span>Full</span>
                    </button>
                    <button type="button" class="demo-pill-btn" onclick="fillDemo('operator@hetxa.lk')">
                        Operator <span>Orders</span>
                    </button>
                    <button type="button" class="demo-pill-btn" onclick="fillDemo('packing@hetxa.lk')">
                        Packing <span>Dispatch</span>
                    </button>
                    <button type="button" class="demo-pill-btn" onclick="fillDemo('accounts@hetxa.lk')">
                        Accounts <span>COD</span>
                    </button>
                </div>
            </div>
        </section>
    </main>

    <footer class="login-footnote">
        <?= htmlspecialchars($storeName) ?> &bull; Powered by Hetxa OMS
    </footer>

    <script>
        (function () {
            const emailInput = document.getElementById('loginEmail');
            const pwdInput   = document.getElementById('loginPassword');
            const toggleBtn  = document.getElementById('togglePwdBtn');
            const eyeOpen    = document.getElementById('eyeOpenIcon');
            const eyeOff     = document.getElementById('eyeOffIcon');
            const rememberCb = document.getElementById('rememberMe');
            const form       = document.getElementById('omsLoginForm');
            const helpBtn    = document.getElementById('forgotHelpBtn');
            const helpNote   = document.getElementById('forgotHelpNote');

            // Restore remembered email if present and field is empty
            try {
                const savedEmail = localStorage.getItem('oms_remember_email');
                if (savedEmail && !emailInput.value) {
                    emailInput.value = savedEmail;
                    rememberCb.checked = true;
                }
            } catch (e) {}

            // Save or clear remembered email on submit
            form.addEventListener('submit', function () {
                try {
                    if (rememberCb.checked && emailInput.value.trim()) {
                        localStorage.setItem('oms_remember_email', emailInput.value.trim());
                    } else {
                        localStorage.removeItem('oms_remember_email');
                    }
                } catch (e) {}
            });

            // Password visibility toggle
            toggleBtn.addEventListener('click', function () {
                const isPwd = pwdInput.type === 'password';
                pwdInput.type = isPwd ? 'text' : 'password';
                eyeOpen.style.display = isPwd ? 'none' : 'block';
                eyeOff.style.display  = isPwd ? 'block' : 'none';
                pwdInput.focus();
            });

            // Toggle password-reset helper note
            helpBtn.addEventListener('click', function () {
                helpNote.classList.toggle('is-open');
            });

            window.fillDemo = function (email) {
                emailInput.value = email;
                pwdInput.value = 'password123';
                pwdInput.focus();
            };
        })();
    </script>
</body>
</html>
