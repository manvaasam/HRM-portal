<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

if (empty($token) || empty($email)) {
    die("Invalid request. Missing token or email.");
}

// Verify token
$stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND token = ? AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$email, $token]);
$reset_request = $stmt->fetch();

if (!$reset_request) {
    $error = 'Invalid or expired reset link. Please request a new one.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reset_request) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Update password
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE employees SET password = ? WHERE email = ?");
        $update->execute([$hashed, $email]);

        // Delete token
        $delete = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $delete->execute([$email]);

        $success = 'Password reset successfully! You can now login.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password | Manvaasam</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/auth.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-body">
    <div class="auth-container" style="max-width: 500px;">
        <div class="auth-card" style="grid-template-columns: 1fr; min-height: auto;">
            <div class="auth-right">
                <div class="login-form-wrapper">
                    <div class="brand" style="margin-bottom: 20px; justify-content: center;">
                        <div class="brand-logo-container">
                            <img src="<?= url('assets/images/manvaasam.jpeg') ?>" alt="Logo" style="width: 35px; height: 35px; border-radius: 6px;">
                        </div>
                        <h1 style="color: #422b22; font-size: 1.5rem;">Manvaasam</h1>
                    </div>
                    
                    <h3 style="text-align: center;">New Password</h3>
                    <p class="login-subtitle" style="text-align: center;">Choose a strong password for your account.</p>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                    <div class="alert" style="background: #e8f5e9; color: #1e8731; border: 1px solid #c8e6c9;">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                    <a href="<?= url('employee/login') ?>" class="btn btn-primary btn-full" style="text-decoration: none;">
                        <i class="fas fa-right-to-bracket"></i> Go to Login
                    </a>
                    <?php endif; ?>

                    <?php if (!$success && $reset_request): ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="password">New Password</label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password" name="password" placeholder="Min 6 characters" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat password" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">
                            <i class="fas fa-key"></i> Update Password
                        </button>
                    </form>
                    <?php endif; ?>

                    <?php if (!$success && !$reset_request): ?>
                        <p class="emp-link" style="margin-top: 30px;">
                            <a href="<?= url('employee/forgot-password') ?>"><i class="fas fa-redo"></i> Request new link</a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
