<?php
/**
 * MZ Blood Bridge - Register Page
 * Complete registration system with validation
 */
require_once 'includes/db.php';
require_once 'includes/security.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $cnic = sanitizeInput($_POST['cnic'] ?? '');
    $blood_group = sanitizeInput($_POST['blood_group'] ?? '');
    $city = sanitizeInput($_POST['city'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? '');
    $dob = sanitizeInput($_POST['dob'] ?? '');
    
    // Validation
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if (empty($password) || strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($blood_group)) $errors[] = "Blood group is required";
    if (empty($city)) $errors[] = "City is required";
    
    // Check if email exists
    if (!empty($email) && emailExists($email)) {
        $errors[] = "Email already registered";
    }
    
    if (empty($errors)) {
        $result = registerUser([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'phone' => $phone,
            'cnic' => $cnic,
            'blood_group' => $blood_group,
            'city' => $city,
            'gender' => $gender,
            'dob' => $dob
        ]);
        
        if ($result['success']) {
            $success = "Registration successful! Please login.";
            // Auto login
            loginUser($email, $password);
            redirect('index.php');
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Get blood groups and cities for dropdown
$pdo = getDBConnection();
$bloodGroups = $pdo->query("SELECT * FROM blood_groups ORDER BY name")->fetchAll();
$cities = $pdo->query("SELECT * FROM cities ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MZ Blood Bridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card glass-effect">
            <div class="auth-header">
                <div class="logo">
                    <i class="fas fa-hand-holding-drop"></i>
                </div>
                <h1>MZ Blood Bridge</h1>
                <p>Join the world's largest blood donation community</p>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name *</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone *</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password *</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Confirm Password *</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tint"></i> Blood Group *</label>
                        <select name="blood_group" required>
                            <option value="">Select Blood Group</option>
                            <?php foreach ($bloodGroups as $bg): ?>
                                <option value="<?= $bg['id'] ?>" <?= (($_POST['blood_group'] ?? '') == $bg['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($bg['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-city"></i> City *</label>
                        <select name="city" required>
                            <option value="">Select City</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= $city['id'] ?>" <?= (($_POST['city'] ?? '') == $city['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($city['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> CNIC (Optional)</label>
                        <input type="text" name="cnic" value="<?= htmlspecialchars($_POST['cnic'] ?? '') ?>" placeholder="12345-1234567-1">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Gender</label>
                        <select name="gender">
                            <option value="">Select</option>
                            <option value="male" <?= (($_POST['gender'] ?? '') == 'male') ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= (($_POST['gender'] ?? '') == 'female') ? 'selected' : '' ?>>Female</option>
                            <option value="other" <?= (($_POST['gender'] ?? '') == 'other') ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Date of Birth</label>
                    <input type="date" name="dob" value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>
            
            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>
