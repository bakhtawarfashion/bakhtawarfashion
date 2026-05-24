<?php
/**
 * MZ Blood Bridge - Installation Script
 * One-click installer for the blood donation social network
 */

session_start();

// Prevent re-installation
if (file_exists(__DIR__ . '/config.php') && !isset($_GET['force'])) {
    die('<h1>MZ Blood Bridge is already installed!</h1><p>Delete config.php to reinstall.</p>');
}

$errors = [];
$success = false;
$db_config = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $host = trim($_POST['db_host'] ?? 'localhost');
    $user = trim($_POST['db_user'] ?? '');
    $pass = $_POST['db_pass'] ?? '';
    $dbname = trim($_POST['db_name'] ?? 'mz_blood_bridge');
    $admin_email = trim($_POST['admin_email'] ?? '');
    $admin_password = $_POST['admin_password'] ?? '';
    
    if (empty($host)) $errors[] = "Database host is required";
    if (empty($user)) $errors[] = "Database username is required";
    if (empty($dbname)) $errors[] = "Database name is required";
    if (empty($admin_email) || !filter_var($admin_email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid admin email is required";
    if (empty($admin_password) || strlen($admin_password) < 6) $errors[] = "Admin password must be at least 6 characters";
    
    if (empty($errors)) {
        try {
            // Test connection without database
            $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database if not exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$dbname`");
            
            // Create all tables
            $sql = file_get_contents(__DIR__ . '/database.sql');
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            foreach ($statements as $statement) {
                if (!empty($statement) && !str_starts_with($statement, '--')) {
                    $pdo->exec($statement);
                }
            }
            
            // Insert default data
            $blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
            $stmt = $pdo->prepare("INSERT INTO blood_groups (name) VALUES (?)");
            foreach ($blood_groups as $bg) {
                $stmt->execute([$bg]);
            }
            
            // Insert sample cities
            $cities = [
                ['Karachi', 'Sindh'],
                ['Lahore', 'Punjab'],
                ['Islamabad', 'Punjab'],
                ['Rawalpindi', 'Punjab'],
                ['Faisalabad', 'Punjab'],
                ['Multan', 'Punjab'],
                ['Peshawar', 'KPK'],
                ['Quetta', 'Balochistan']
            ];
            $stmt = $pdo->prepare("INSERT INTO cities (name, province) VALUES (?, ?)");
            foreach ($cities as $city) {
                $stmt->execute($city);
            }
            
            // Create admin user
            $admin_hash = password_hash($admin_password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, is_verified, is_active, created_at) VALUES ('Admin', ?, ?, 'admin', 1, 1, NOW())");
            $stmt->execute([$admin_email, $admin_hash]);
            $admin_id = $pdo->lastInsertId();
            
            // Create admin profile
            $pdo->prepare("INSERT INTO profiles (user_id, donor_badge) VALUES (?, 'admin')")->execute([$admin_id]);
            
            // Generate config.php
            $config_content = "<?php\n";
            $config_content .= "define('DB_HOST', '" . addslashes($host) . "');\n";
            $config_content .= "define('DB_USER', '" . addslashes($user) . "');\n";
            $config_content .= "define('DB_PASS', '" . addslashes($pass) . "');\n";
            $config_content .= "define('DB_NAME', '" . addslashes($dbname) . "');\n";
            $config_content .= "define('SITE_URL', 'http://' . \$_SERVER['HTTP_HOST'] . '/');\n";
            $config_content .= "define('SITE_NAME', 'MZ Blood Bridge');\n";
            $config_content .= "\n";
            $config_content .= "// Database connection\n";
            $config_content .= "try {\n";
            $config_content .= "    \$pdo = new PDO(\"mysql:host=\".DB_HOST.\";dbname=\".DB_NAME.\";charset=utf8mb4\", DB_USER, DB_PASS);\n";
            $config_content .= "    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n";
            $config_content .= "    \$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);\n";
            $config_content .= "} catch (PDOException \$e) {\n";
            $config_content .= "    die('Database connection failed: ' . \$e->getMessage());\n";
            $config_content .= "}\n";
            $config_content .= "\n";
            $config_content .= "session_start();\n";
            
            file_put_contents(__DIR__ . '/config.php', $config_content);
            
            // Create upload directories with permissions
            $upload_dirs = [
                'uploads/profiles',
                'uploads/posts',
                'uploads/stories',
                'uploads/ads',
                'uploads/reports'
            ];
            foreach ($upload_dirs as $dir) {
                if (!is_dir(__DIR__ . '/' . $dir)) {
                    mkdir(__DIR__ . '/' . $dir, 0755, true);
                }
                // Create index.html to prevent directory listing
                file_put_contents(__DIR__ . '/' . $dir . '/index.html', '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 - Forbidden</h1></body></html>');
            }
            
            $success = true;
            $db_config = [
                'email' => $admin_email,
                'password' => $admin_password
            ];
            
            // Self-delete install.php after success
            // Uncomment below line in production
            // unlink(__FILE__);
            
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        } catch (Exception $e) {
            $errors[] = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install - MZ Blood Bridge</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .install-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        h1 {
            color: #DC2626;
            text-align: center;
            margin-bottom: 10px;
            font-size: 2rem;
        }
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .logo {
            text-align: center;
            font-size: 4rem;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="number"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #DC2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }
        .btn-install {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #DC2626, #991B1B);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-install:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(220, 38, 38, 0.3);
        }
        .error {
            background: #fee;
            color: #c00;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #c00;
        }
        .success {
            background: #efe;
            color: #060;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #060;
        }
        .credentials {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .credentials h3 {
            color: #333;
            margin-bottom: 10px;
        }
        .credential-item {
            margin: 10px 0;
            padding: 10px;
            background: white;
            border-radius: 5px;
        }
        .credential-label {
            font-weight: 600;
            color: #666;
        }
        .credential-value {
            color: #333;
            font-family: monospace;
            font-size: 14px;
        }
        .info-box {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #2196F3;
        }
        .section-title {
            color: #DC2626;
            margin: 30px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div class="logo">🩸</div>
        <h1>MZ Blood Bridge</h1>
        <p class="subtitle">Blood Donation Social Network - Installation</p>
        
        <?php if ($success): ?>
            <div class="success">
                <strong>✓ Installation Successful!</strong><br>
                MZ Blood Bridge has been installed successfully.
            </div>
            
            <div class="credentials">
                <h3>Admin Login Credentials</h3>
                <div class="credential-item">
                    <div class="credential-label">Email:</div>
                    <div class="credential-value"><?= htmlspecialchars($db_config['email']) ?></div>
                </div>
                <div class="credential-item">
                    <div class="credential-label">Password:</div>
                    <div class="credential-value"><?= htmlspecialchars($db_config['password']) ?></div>
                </div>
                <div class="credential-item">
                    <div class="credential-label">Login URL:</div>
                    <div class="credential-value"><?= htmlspecialchars('http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/login.php') ?></div>
                </div>
            </div>
            
            <div class="info-box">
                <strong>Important:</strong> For security, please delete the install.php file after installation.
            </div>
            
            <a href="login.php" class="btn-install" style="display:block;text-align:center;text-decoration:none;margin-top:20px;">Go to Login Page</a>
            
        <?php else: ?>
            <?php if (!empty($errors)): ?>
                <div class="error">
                    <strong>Installation Errors:</strong><br>
                    <ul style="margin:10px 0 0 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <h3 class="section-title">Database Configuration</h3>
                
                <div class="form-group">
                    <label>Database Host</label>
                    <input type="text" name="db_host" value="localhost" required>
                </div>
                
                <div class="form-group">
                    <label>Database Username</label>
                    <input type="text" name="db_user" required>
                </div>
                
                <div class="form-group">
                    <label>Database Password</label>
                    <input type="password" name="db_pass">
                </div>
                
                <div class="form-group">
                    <label>Database Name</label>
                    <input type="text" name="db_name" value="mz_blood_bridge" required>
                </div>
                
                <h3 class="section-title">Admin Account</h3>
                
                <div class="form-group">
                    <label>Admin Email</label>
                    <input type="email" name="admin_email" required>
                </div>
                
                <div class="form-group">
                    <label>Admin Password</label>
                    <input type="password" name="admin_password" required minlength="6">
                </div>
                
                <div class="info-box">
                    <strong>Note:</strong> This will create all database tables, insert default data (blood groups, cities), and set up the admin account.
                </div>
                
                <button type="submit" class="btn-install">🚀 Install MZ Blood Bridge</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
