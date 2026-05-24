<?php
/**
 * MZ Blood Bridge - Login Page
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $result = loginUser($email, $password);
        
        if ($result['success']) {
            if ($remember) {
                setcookie('user_email', $email, time() + (86400 * 30), '/');
            }
            
            if ($result['user']['role'] === 'admin') {
                redirectWithMessage('admin/index.php', 'Welcome to Admin Panel');
            } else {
                redirectWithMessage('index.php', 'Welcome back, ' . $result['user']['name'] . '!');
            }
        } else {
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MZ Blood Bridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 400px;
        }
        .login-logo {
            text-align: center;
            font-size: 60px;
            margin-bottom: 20px;
        }
        .login-title {
            text-align: center;
            color: #DC2626;
            margin-bottom: 30px;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #fee;
            color: #c00;
            border-left: 4px solid #c00;
        }
        .alert-success {
            background: #efe;
            color: #060;
            border-left: 4px solid #060;
        }
        .form-footer {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">🩸</div>
        <h1 class="login-title">MZ Blood Bridge</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        
        <?php 
        $flash = getFlashMessage();
        if ($flash): 
        ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-input" value="<?= e($_COOKIE['user_email'] ?? '') ?>" required autofocus>
            </div>
            
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" required>
            </div>
            
            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember"> Remember me
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
        </form>
        
        <div class="form-footer">
            <p>Don't have an account? <a href="register.php">Register Now</a></p>
            <p><a href="forgot_password.php">Forgot Password?</a></p>
            <p style="margin-top: 20px;"><a href="index.php">← Back to Home</a></p>
        </div>
    </div>
</body>
</html>
