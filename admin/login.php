<?php
// admin/login.php - Admin Login Page
require_once '../includes/db.php';
require_once '../includes/auth.php';

if (isAdminLoggedIn()) {
    redirect('admin/dashboard');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: CSRF Check
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please refresh the page and try again.';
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
    <title>Admin Login | Manvaasam</title>
    <!-- Favicon -->
    <link rel="shortcut icon" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= time() ?>">
    <link rel="icon" type="image/jpeg" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= time() ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/images/manvaasam.jpeg') ?>?v=<?= time() ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/auth.css') ?>?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="manifest" href="<?= url('manifest.json') ?>">
    <meta name="theme-color" content="#1e8731">
    <link rel="apple-touch-icon" href="<?= url('assets/images/manvaasam.jpeg') ?>">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <!-- Front: Admin Login -->
            <div class="auth-front">
                <div class="auth-left">
                    <div class="auth-left-content">
                        <div class="brand">
                            <div class="brand-logo-container">
                                <img src="<?= url('assets/images/manvaasam.jpeg') ?>" alt="Manvaasam Logo" style="width: 45px; height: 45px; border-radius: 8px; object-fit: contain;">
                            </div>
                            <h1>Manvaasam</h1>
                        </div>
                        <h2>Manage your team<br>with clarity &amp; ease.</h2>
                        <p class="auth-desc">A complete human resource management solution for modern businesses.</p>
                        
                        <div class="feature-grid">
                            <div class="feature-grid-item">
                                <i class="fas fa-users"></i>
                                <h4>Secure Access</h4>
                                <p>Your data is safe with us</p>
                            </div>
                            <div class="feature-grid-item">
                                <i class="fas fa-chart-line"></i>
                                <h4>Grow Together</h4>
                                <p>Track, learn and achieve more</p>
                            </div>
                            <div class="feature-grid-item">
                                <i class="fas fa-clock"></i>
                                <h4>All in One Place</h4>
                                <p>Everything you need in a single dashboard</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="auth-right">
                    <div class="login-form-wrapper">
                        <h3>Admin Login</h3>
                        <p class="login-subtitle">Enter your credentials to access the admin panel.</p>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="loginForm">
                            <?= csrfInput() ?>
                            <div class="form-group">
                                <label for="username">Username</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-user"></i>
                                    <input type="text" id="username" name="username" placeholder="Enter admin username" required value="<?= sanitize($_POST['username'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                                    <span class="toggle-pass" onclick="togglePassword()"><i class="fas fa-eye" id="toggleIcon"></i></span>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-full">
                                <i class="fas fa-right-to-bracket"></i> Login to Dashboard
                            </button>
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
                        <div id="installAppBtn" style="display:none; margin-top: 25px;">
                            <button class="btn-install-pwa">
                                <i class="fas fa-mobile-screen-button"></i>
                                <span>Get the Mobile App</span>
                            </button>
                        </div>

                        <p class="emp-link">Are you an employee? <a href="<?= url('employee/login') ?>">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        function togglePassword() {
            const pass = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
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
        const installBtn = document.getElementById('installAppBtn');

        // Register Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?= url("sw.js") ?>')
                    .then(reg => console.log('SW registered', reg))
                    .catch(err => console.log('SW registration failed', err));
            });
        }

        window.addEventListener('beforeinstallprompt', (e) => {
            // Prevent Chrome 67 and earlier from automatically showing the prompt
            e.preventDefault();
            // Stash the event so it can be triggered later.
            deferredPrompt = e;
            // Update UI notify the user they can add to home screen
            if (installBtn) installBtn.style.display = 'block';
        });

        if (installBtn) {
            installBtn.addEventListener('click', (e) => {
                if (!deferredPrompt) return;
                // hide our user interface that shows our A2HS button
                installBtn.style.display = 'none';
                // Show the prompt
                deferredPrompt.prompt();
                // Wait for the user to respond to the prompt
                deferredPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        console.log('User accepted the A2HS prompt');
                    } else {
                        console.log('User dismissed the A2HS prompt');
                        installBtn.style.display = 'block'; // Show it again if they dismissed
                    }
                    deferredPrompt = null;
                });
            });
        }

        window.addEventListener('appinstalled', (evt) => {
            console.log('App was installed');
            if (installBtn) installBtn.style.display = 'none';
        });
    </script>
</body>
</html>
