<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

if (isEmployeeLoggedIn()) {
    redirect('employee/dashboard');
}
if (isAdminLoggedIn()) {
    redirect('admin/dashboard');
}

$error = '';
$login_type = $_POST['login_type'] ?? ($_GET['type'] ?? 'employee');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: CSRF Check
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } elseif ($login_type === 'employee') {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM employees WHERE email = ?");
            $stmt->execute([$email]);
            $emp = $stmt->fetch();

            if ($emp && password_verify($password, $emp['password'])) {
                if ($emp['status'] !== 'Active') {
                    $error = 'Your account is inactive. Please contact the administrator.';
                } else {
                    $_SESSION['emp_id'] = $emp['id'];
                    $_SESSION['employee'] = $emp;
                    redirect('employee/dashboard');
                }
            } else {
                $error = 'Invalid email or password.';
            }
        }
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin'] = $admin;
                redirect('admin/dashboard');
            } else {
                $error = 'Invalid username or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Manvaasam</title>
    <link rel="shortcut icon" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="icon" type="image/jpeg" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="stylesheet" href="<?= url('assets/css/auth.css') ?>?v=<?= ASSET_VERSION ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="manifest" href="<?= url('manifest.json') ?>">
    <meta name="theme-color" content="#1e8731">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card <?= ($login_type === 'admin') ? 'is-flipped' : '' ?>" id="authCard">
            <!-- Front: Employee Login -->
            <div class="auth-front">
                <div class="auth-left">
                    <div class="auth-left-content">
                        <div class="brand">
                            <div class="brand-logo-container">
                                <img src="<?= url('assets/images/manvaasam.jpeg') ?>" alt="Manvaasam Logo" style="width: 45px; height: 45px; border-radius: 8px; object-fit: contain;">
                            </div>
                            <h1>Manvaasam</h1>
                        </div>
                        <h2>Track your journey<br>and grow with us.</h2>
                        <p class="auth-desc">Access your profile, apply for leave, and view your attendance records in one place.</p>
                        
                        <div class="feature-grid">
                            <div class="feature-grid-item"><i class="fas fa-users"></i><h4>Secure Access</h4><p>Your data is safe with us</p></div>
                            <div class="feature-grid-item"><i class="fas fa-chart-line"></i><h4>Grow Together</h4><p>Track and achieve more</p></div>
                            <div class="feature-grid-item"><i class="fas fa-clock"></i><h4>All in One</h4><p>Single dashboard for all</p></div>
                        </div>
                    </div>
                </div>
                <div class="auth-right">
                    <div class="login-form-wrapper">
                        <h3>Employee Login</h3>
                        <p class="login-subtitle">Enter your work email to access your dashboard.</p>
                        
                        <?php if ($error && $login_type === 'employee'): ?>
                        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <?= csrfInput() ?>
                            <input type="hidden" name="login_type" value="employee">
                            <div class="form-group">
                                <label for="email">Work Email</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-envelope"></i>
                                    <input type="email" id="email" name="email" placeholder="email@company.com" required value="<?= ($login_type === 'employee') ? sanitize($_POST['email'] ?? '') : '' ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" id="password_emp" name="password" placeholder="Enter your password" required>
                                    <span class="toggle-pass" onclick="togglePassword('password_emp', 'eye_emp')"><i class="fas fa-eye" id="eye_emp"></i></span>
                                </div>
                                <div style="text-align: right; margin-top: 5px;">
                                    <a href="<?= url('employee/forgot-password') ?>" style="font-size: 0.8rem; color: #1e8731; text-decoration: none; font-weight: 500;">Forgot Password?</a>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-full"><i class="fas fa-right-to-bracket"></i> Login</button>
                        </form>

                        <style>
                            .btn-install-pwa {
                                width: 100%;
                                padding: 14px;
                                background: #ffffff;
                                border: 1.5px solid #e8f5e9;
                                color: var(--primary-green);
                                border-radius: 12px;
                                font-weight: 600;
                                font-size: 0.95rem;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                gap: 10px;
                                cursor: pointer;
                                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
                            }
                            .btn-install-pwa:hover {
                                background: #f1fcf3;
                                border-color: var(--primary-green);
                                transform: translateY(-2px);
                                box-shadow: 0 10px 15px -3px rgba(30, 135, 49, 0.1);
                            }
                            .btn-install-pwa i {
                                font-size: 1.1rem;
                            }
                        </style>
                        <div class="installAppBtn" style="display:none; margin-top: 25px;">
                            <button class="btn-install-pwa">
                                <i class="fas fa-mobile-screen-button"></i>
                                <span>Get the Mobile App</span>
                            </button>
                        </div>

                        <p class="emp-link">Are you an admin? <a href="javascript:void(0)" onclick="flipCard()">Admin login</a></p>
                    </div>
                </div>
            </div>

            <!-- Back: Admin Login -->
            <div class="auth-back">
                <div class="auth-left">
                    <div class="auth-left-content">
                        <div class="brand">
                            <div class="brand-logo-container">
                                <img src="<?= url('assets/images/manvaasam.jpeg') ?>" alt="Manvaasam Logo" style="width: 45px; height: 45px; border-radius: 8px; object-fit: contain;">
                            </div>
                            <h1>Manvaasam</h1>
                        </div>
                        <h2>Manage your team<br>with clarity & ease.</h2>
                        <p class="auth-desc">A complete human resource management solution for modern businesses.</p>
                        
                        <div class="feature-grid">
                            <div class="feature-grid-item"><i class="fas fa-users"></i><h4>Secure Access</h4><p>Your data is safe with us</p></div>
                            <div class="feature-grid-item"><i class="fas fa-chart-line"></i><h4>Control Panel</h4><p>Powerful admin tools</p></div>
                            <div class="feature-grid-item"><i class="fas fa-clock"></i><h4>Centralized</h4><p>Manage everything in one place</p></div>
                        </div>
                    </div>
                </div>
                <div class="auth-right">
                    <div class="login-form-wrapper">
                        <h3>Admin Login</h3>
                        <p class="login-subtitle">Enter your admin credentials to access the panel.</p>
                        
                        <?php if ($error && $login_type === 'admin'): ?>
                        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <?= csrfInput() ?>
                            <input type="hidden" name="login_type" value="admin">
                            <div class="form-group">
                                <label for="username">Username</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-user"></i>
                                    <input type="text" id="username" name="username" placeholder="Enter admin username" required value="<?= ($login_type === 'admin') ? sanitize($_POST['username'] ?? '') : '' ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" id="password_admin" name="password" placeholder="Enter your password" required>
                                    <span class="toggle-pass" onclick="togglePassword('password_admin', 'eye_admin')"><i class="fas fa-eye" id="eye_admin"></i></span>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-full"><i class="fas fa-right-to-bracket"></i> Admin Login</button>
                        </form>
                        
                        <div class="installAppBtn" style="display:none; margin-top: 25px;">
                            <button class="btn-install-pwa">
                                <i class="fas fa-mobile-screen-button"></i>
                                <span>Get the Mobile App</span>
                            </button>
                        </div>

                        <p class="emp-link">Are you an employee? <a href="javascript:void(0)" onclick="flipCard()">Employee login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        function flipCard() {
            document.getElementById('authCard').classList.toggle('is-flipped');
        }
        function togglePassword(inputId, iconId) {
            const pass = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (pass.type === 'password') {
                pass.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                pass.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // PWA Install Logic
        let deferredPrompt;
        const installBtns = document.querySelectorAll('.installAppBtn');

        // Register Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?= url("sw.js") ?>')
                    .then(reg => console.log('SW registered', reg))
                    .catch(err => console.log('SW registration failed', err));
            });
        }

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            installBtns.forEach(btn => btn.style.display = 'block');
        });

        installBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (!deferredPrompt) return;
                installBtns.forEach(b => b.style.display = 'none');
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        console.log('User accepted prompt');
                    } else {
                        installBtns.forEach(b => b.style.display = 'block');
                    }
                    deferredPrompt = null;
                });
            });
        });

        window.addEventListener('appinstalled', (evt) => {
            installBtns.forEach(btn => btn.style.display = 'none');
        });
    </script>
</body>
</html>
