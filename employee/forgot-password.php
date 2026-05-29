<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

$message = '';
$error = '';
$simulated_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'Please enter your work email.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ?");
        $stmt->execute([$email]);
        $emp = $stmt->fetch();

        if ($emp) {
            // Generate token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Store in DB
            $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$email, $token, $expires]);

            // Simulation: Instead of real mail, we show the link
            $reset_link = url("employee/reset-password?token=$token&email=" . urlencode($email));
            $message = "A reset link has been generated! (SIMULATION MODE)";
            $simulated_link = $reset_link;
        } else {
            // Standard security practice: Don't reveal if email exists, 
            // but for internal tools, better to show error.
            $error = 'Email address not found in our records.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Manvaasam</title>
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
                    
                    <h3 style="text-align: center;">Reset Password</h3>
                    <p class="login-subtitle" style="text-align: center;">Enter your email to receive a password reset link.</p>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($message): ?>
                    <div class="alert" style="background: #e8f5e9; color: #1e8731; border: 1px solid #c8e6c9; flex-direction: column; text-align: center; padding: 30px 20px;">
                        <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 15px;"></i>
                        <h4 style="margin-bottom: 10px;">Link Generated!</h4>
                        <p style="font-size: 0.85rem; margin-bottom: 20px; color: #555;">Since we are in testing mode, you can proceed by clicking the button below:</p>
                        
                        <a href="<?= $simulated_link ?>" class="btn btn-primary" style="width: 100%; justify-content: center; text-decoration: none; padding: 12px; background: #1e8731; color: #fff; border-radius: 8px;">
                            <i class="fas fa-key"></i> Proceed to Reset Password
                        </a>
                        
                        <p style="font-size: 0.7rem; margin-top: 15px; color: #666;">(In production, this link will be sent to your email address.)</p>
                    </div>
                    <?php endif; ?>

                    <?php if (!$simulated_link): ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="email">Work Email</label>
                            <div class="input-wrapper">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email" name="email" placeholder="Enter your work email" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">
                            <i class="fas fa-paper-plane"></i> Send Reset Link
                        </button>
                    </form>
                    <?php endif; ?>
                    
                    <p class="emp-link" style="margin-top: 30px;">
                        <a href="<?= url('employee/login') ?>"><i class="fas fa-arrow-left"></i> Back to Login</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
