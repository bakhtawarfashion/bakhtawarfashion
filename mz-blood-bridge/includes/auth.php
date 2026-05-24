<?php
/**
 * MZ Blood Bridge - Authentication Helper
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Login user
function loginUser($email, $password) {
    global $pdo;
    
    if (!checkRateLimit('login', 5, 300)) {
        return ['success' => false, 'error' => 'Too many login attempts. Please try again later.'];
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'error' => 'Invalid email or password'];
    }
    
    if (!verifyPassword($password, $user['password_hash'])) {
        return ['success' => false, 'error' => 'Invalid email or password'];
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
    
    // Update last active
    updateLastActive($pdo, $user['id']);
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    return ['success' => true, 'user' => $user];
}

// Register new user
function registerUser($data) {
    global $pdo;
    
    if (!checkRateLimit('register', 3, 3600)) {
        return ['success' => false, 'error' => 'Too many registration attempts. Please try again later.'];
    }
    
    // Validate inputs
    $name = sanitizeInput($data['name'] ?? '');
    $email = sanitizeInput($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $confirm_password = $data['confirm_password'] ?? '';
    $phone = sanitizeInput($data['phone'] ?? '');
    $blood_group = sanitizeInput($data['blood_group'] ?? '');
    $city = sanitizeInput($data['city'] ?? '');
    $referral_code = sanitizeInput($data['referral_code'] ?? '');
    
    $errors = [];
    
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email) || !isValidEmail($email)) $errors[] = "Valid email is required";
    if (empty($password) || strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match";
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Email already registered";
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    try {
        $pdo->beginTransaction();
        
        // Create user
        $password_hash = hashPassword($password);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, blood_group, city, role) VALUES (?, ?, ?, ?, ?, ?, 'user')");
        $stmt->execute([$name, $email, $password_hash, $phone, $blood_group, $city]);
        $userId = $pdo->lastInsertId();
        
        // Create profile
        $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
        $stmt->execute([$userId]);
        
        // Handle referral
        if (!empty($referral_code)) {
            $stmt = $pdo->prepare("SELECT referrer_id FROM referrals WHERE referral_code = ?");
            $stmt->execute([$referral_code]);
            $referrer = $stmt->fetch();
            
            if ($referrer) {
                $newReferralCode = generateReferralCode($userId);
                $stmt = $pdo->prepare("INSERT INTO referrals (referrer_id, referred_user_id, referral_code) VALUES (?, ?, ?)");
                $stmt->execute([$referrer['referrer_id'], $userId, $newReferralCode]);
                
                // Notify referrer
                createNotification(
                    $pdo,
                    $referrer['referrer_id'],
                    'referral',
                    'New Referral Joined!',
                    "$name joined MZ Blood Bridge using your referral code."
                );
            }
        }
        
        $pdo->commit();
        
        // Auto login
        return loginUser($email, $password);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'error' => 'Registration failed. Please try again.'];
    }
}

// Logout user
function logoutUser() {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

// Request password reset
function requestPasswordReset($email) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'error' => 'No account found with this email'];
    }
    
    // Generate reset token
    $resetToken = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $stmt = $pdo->prepare("INSERT INTO sessions (user_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$user['id'], $resetToken, $expiresAt]);
    
    // Send email (implement mailer)
    $resetLink = SITE_URL . "reset_password.php?token=$resetToken";
    
    return [
        'success' => true,
        'message' => 'Password reset link sent to your email',
        'reset_link' => $resetLink // Remove in production
    ];
}

// Reset password with token
function resetPassword($token, $newPassword) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT user_id, expires_at FROM sessions WHERE token = ?");
    $stmt->execute([$token]);
    $session = $stmt->fetch();
    
    if (!$session || strtotime($session['expires_at']) < time()) {
        return ['success' => false, 'error' => 'Invalid or expired reset token'];
    }
    
    $password_hash = hashPassword($newPassword);
    
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$password_hash, $session['user_id']]);
    
    // Delete used token
    $stmt = $pdo->prepare("DELETE FROM sessions WHERE token = ?");
    $stmt->execute([$token]);
    
    return ['success' => true, 'message' => 'Password reset successfully'];
}

// Verify email (if implementing email verification)
function verifyEmail($token) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT user_id FROM sessions WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $session = $stmt->fetch();
    
    if (!$session) {
        return ['success' => false, 'error' => 'Invalid or expired verification token'];
    }
    
    $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
    $stmt->execute([$session['user_id']]);
    
    return ['success' => true, 'message' => 'Email verified successfully'];
}
