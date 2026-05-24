<?php
/**
 * MZ Blood Bridge - Admin Dashboard
 * Complete admin panel for managing the blood donation platform
 */

session_start();
require_once '../includes/db.php';
require_once '../includes/security.php';
require_once '../includes/auth.php';

// Check if user is admin
if (!isLoggedIn() || getCurrentUserRole() !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$csrf_token = generateCSRFToken();
$current_user = getCurrentUser();

// Get dashboard statistics
$stats = getDashboardStats($pdo);

// Language handling
$language = $_GET['lang'] ?? 'en';
$_SESSION['admin_lang'] = $language;

// Load translations
$translations = getTranslations($pdo, $language);

function getDashboardStats($pdo) {
    $stats = [];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL");
    $stats['total_users'] = $stmt->fetch()['count'];
    
    // Total donors
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role IN ('donor', 'user') AND is_verified = 1");
    $stats['total_donors'] = $stmt->fetch()['count'];
    
    // Active emergency requests
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM emergency_requests WHERE status = 'pending'");
    $stats['emergency_requests'] = $stmt->fetch()['count'];
    
    // Pending blood requests
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM blood_requests WHERE status = 'pending'");
    $stats['blood_requests'] = $stmt->fetch()['count'];
    
    // Total posts
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM posts WHERE deleted_at IS NULL");
    $stats['total_posts'] = $stmt->fetch()['count'];
    
    // Reports pending
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reports WHERE status = 'pending'");
    $stats['pending_reports'] = $stmt->fetch()['count'];
    
    // Total donations completed
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM donation_history");
    $stats['total_donations'] = $stmt->fetch()['count'];
    
    // Lives saved counter
    $stmt = $pdo->query("SELECT COUNT(DISTINCT dh.user_id) as count FROM donation_history dh JOIN users u ON dh.user_id = u.id WHERE u.deleted_at IS NULL");
    $stats['lives_saved'] = $stmt->fetch()['count'] * 3; // Approximate
    
    return $stats;
}

function getTranslations($pdo, $lang) {
    $translations = [
        'dashboard' => $lang === 'ur' ? 'ڈیش بورڈ' : 'Dashboard',
        'users' => $lang === 'ur' ? 'صارفین' : 'Users',
        'donors' => $lang === 'ur' ? 'خون کے عطیہ کنندگان' : 'Donors',
        'requests' => $lang === 'ur' ? 'درخواستیں' : 'Requests',
        'posts' => $lang === 'ur' ? 'پوسٹس' : 'Posts',
        'reports' => $lang === 'ur' ? 'رپورٹس' : 'Reports',
        'ads' => $lang === 'ur' ? 'اشتہارات' : 'Ads',
        'settings' => $lang === 'ur' ? 'ترتیبات' : 'Settings',
        'qr_codes' => $lang === 'ur' ? 'کیو آر کوڈز' : 'QR Codes',
        'total_users' => $lang === 'ur' ? 'کل صارفین' : 'Total Users',
        'total_donors' => $lang === 'ur' ? 'کل عطیہ کنندگان' : 'Total Donors',
        'emergency_requests' => $lang === 'ur' ? 'ایمرجنسی درخواستیں' : 'Emergency Requests',
        'blood_requests' => $lang === 'ur' ? 'خون کی درخواستیں' : 'Blood Requests',
        'total_posts' => $lang === 'ur' ? 'کل پوسٹس' : 'Total Posts',
        'pending_reports' => $lang === 'ur' ? 'زیر التواء رپورٹس' : 'Pending Reports',
        'total_donations' => $lang === 'ur' ? 'کل عطیات' : 'Total Donations',
        'lives_saved' => $lang === 'ur' ? 'بچائی گئی جانیں' : 'Lives Saved',
        'welcome_admin' => $lang === 'ur' ? 'خوش آمدید، ایڈمن' : 'Welcome, Admin',
        'upload_qr_code' => $lang === 'ur' ? 'کیو آر کوڈ اپ لوڈ کریں' : 'Upload QR Code',
        'manage_ads' => $lang === 'ur' ? 'اشتہارات کا انتظام' : 'Manage Ads',
        'language' => $lang === 'ur' ? 'زبان' : 'Language',
        'english' => $lang === 'ur' ? 'انگریزی' : 'English',
        'urdu' => $lang === 'ur' ? 'اردو' : 'Urdu',
        'logout' => $lang === 'ur' ? 'لاگ آؤٹ' : 'Logout',
        'recent_emergency_requests' => $lang === 'ur' ? 'حالیہ ایمرجنسی درخواستیں' : 'Recent Emergency Requests',
        'patient_name' => $lang === 'ur' ? 'مریض کا نام' : 'Patient Name',
        'blood_group' => $lang === 'ur' ? 'خون کا گروپ' : 'Blood Group',
        'hospital' => $lang === 'ur' ? 'ہسپتال' : 'Hospital',
        'city' => $lang === 'ur' ? 'شہر' : 'City',
        'urgency' => $lang === 'ur' ? 'ہنگامی' : 'Urgency',
        'status' => $lang === 'ur' ? 'حیثیت' : 'Status',
        'action' => $lang === 'ur' ? 'عمل' : 'Action',
        'approve' => $lang === 'ur' ? 'منظور کریں' : 'Approve',
        'reject' => $lang === 'ur' ? 'رد کریں' : 'Reject',
        'view_all' => $lang === 'ur' ? 'سب دیکھیں' : 'View All',
        'critical' => $lang === 'ur' ? 'انتہائی اہم' : 'Critical',
        'high' => $lang === 'ur' ? 'زیادہ' : 'High',
        'medium' => $lang === 'ur' ? 'درمیانہ' : 'Medium',
        'low' => $lang === 'ur' ? 'کم' : 'Low',
        'pending' => $lang === 'ur' ? 'زیر التواء' : 'Pending',
        'completed' => $lang === 'ur' ? 'مکمل' : 'Completed',
        'cancelled' => $lang === 'ur' ? 'منسوخ' : 'Cancelled',
    ];
    
    return $translations;
}
?>
<!DOCTYPE html>
<html lang="<?php echo $language; ?>" dir="<?php echo $language === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $translations['dashboard']; ?> - MZ Blood Bridge Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary-red: #DC2626;
            --medical-green: #10B981;
            --dark-bg: #1A1A2E;
            --light-bg: #F8FAFC;
            --glass-bg: rgba(255, 255, 255, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 2rem 0;
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar-header {
            padding: 0 2rem 2rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--primary-red);
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .nav-menu {
            list-style: none;
            padding: 1rem 0;
        }
        
        .nav-item {
            margin: 0.25rem 1rem;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            color: #4B5563;
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover, .nav-link.active {
            background: linear-gradient(135deg, var(--primary-red), #991B1B);
            color: white;
            transform: translateX(5px);
        }
        
        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
        }
        
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: rgba(255, 255, 255, 0.95);
            padding: 1.5rem 2rem;
            border-radius: 1rem;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #1F2937;
        }
        
        .stat-label {
            color: #6B7280;
            font-size: 0.875rem;
        }
        
        .content-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        th {
            background: rgba(220, 38, 38, 0.1);
            color: var(--primary-red);
            font-weight: 600;
        }
        
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-critical { background: #EF4444; color: white; }
        .badge-high { background: #F97316; color: white; }
        .badge-medium { background: #EAB308; color: white; }
        .badge-low { background: #10B981; color: white; }
        .badge-pending { background: #6B7280; color: white; }
        .badge-completed { background: #10B981; color: white; }
        
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary-red);
            color: white;
        }
        
        .btn-success {
            background: var(--medical-green);
            color: white;
        }
        
        .btn-danger {
            background: #EF4444;
            color: white;
        }
        
        .lang-switch {
            display: flex;
            gap: 0.5rem;
        }
        
        .lang-btn {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            border: 2px solid var(--primary-red);
            background: transparent;
            color: var(--primary-red);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .lang-btn.active {
            background: var(--primary-red);
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #E5E7EB;
            border-radius: 0.5rem;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--primary-red);
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <span>🩸</span>
                    <span>MZ Blood Bridge</span>
                </div>
                <p style="margin-top: 0.5rem; color: #6B7280; font-size: 0.875rem;">Admin Panel</p>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="index.php" class="nav-link active">
                        <span>📊</span>
                        <span><?php echo $translations['dashboard']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="users.php" class="nav-link">
                        <span>👥</span>
                        <span><?php echo $translations['users']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="donors.php" class="nav-link">
                        <span>🩸</span>
                        <span><?php echo $translations['donors']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="requests.php" class="nav-link">
                        <span>🚨</span>
                        <span><?php echo $translations['requests']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="posts.php" class="nav-link">
                        <span>📝</span>
                        <span><?php echo $translations['posts']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports.php" class="nav-link">
                        <span>⚠️</span>
                        <span><?php echo $translations['reports']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="ads.php" class="nav-link">
                        <span>📢</span>
                        <span><?php echo $translations['ads']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="qr_codes.php" class="nav-link">
                        <span>📱</span>
                        <span><?php echo $translations['qr_codes']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="settings.php" class="nav-link">
                        <span>⚙️</span>
                        <span><?php echo $translations['settings']; ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="../index.php" class="nav-link">
                        <span>🏠</span>
                        <span>Back to Site</span>
                    </a>
                </li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div>
                    <h1 style="font-size: 1.5rem; color: #1F2937;"><?php echo $translations['welcome_admin']; ?></h1>
                    <p style="color: #6B7280;"><?php echo date('l, F j, Y'); ?></p>
                </div>
                
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div class="lang-switch">
                        <button class="lang-btn <?php echo $language === 'en' ? 'active' : ''; ?>" onclick="window.location.href='?lang=en'">
                            <?php echo $translations['english']; ?>
                        </button>
                        <button class="lang-btn <?php echo $language === 'ur' ? 'active' : ''; ?>" onclick="window.location.href='?lang=ur'">
                            <?php echo $translations['urdu']; ?>
                        </button>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <img src="../uploads/profiles/<?php echo htmlspecialchars($current_user['profile_photo']); ?>" 
                             alt="Profile" 
                             style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                        <span style="font-weight: 500;"><?php echo htmlspecialchars($current_user['name']); ?></span>
                    </div>
                    
                    <a href="../logout.php" class="btn btn-danger">
                        <?php echo $translations['logout']; ?>
                    </a>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(220, 38, 38, 0.1);">
                        👥
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                    <div class="stat-label"><?php echo $translations['total_users']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1);">
                        🩸
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_donors']); ?></div>
                    <div class="stat-label"><?php echo $translations['total_donors']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(239, 68, 68, 0.1);">
                        🚨
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['emergency_requests']); ?></div>
                    <div class="stat-label"><?php echo $translations['emergency_requests']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(249, 115, 22, 0.1);">
                        🏥
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['blood_requests']); ?></div>
                    <div class="stat-label"><?php echo $translations['blood_requests']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(59, 130, 246, 0.1);">
                        📝
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_posts']); ?></div>
                    <div class="stat-label"><?php echo $translations['total_posts']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(234, 179, 8, 0.1);">
                        ⚠️
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['pending_reports']); ?></div>
                    <div class="stat-label"><?php echo $translations['pending_reports']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1);">
                        💉
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_donations']); ?></div>
                    <div class="stat-label"><?php echo $translations['total_donations']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(139, 92, 246, 0.1);">
                        ❤️
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['lives_saved']); ?></div>
                    <div class="stat-label"><?php echo $translations['lives_saved']; ?></div>
                </div>
            </div>
            
            <!-- Recent Emergency Requests -->
            <div class="content-card">
                <div class="card-header">
                    <h2 style="font-size: 1.25rem; color: #1F2937;"><?php echo $translations['recent_emergency_requests']; ?></h2>
                    <a href="requests.php" class="btn btn-primary"><?php echo $translations['view_all']; ?></a>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th><?php echo $translations['patient_name']; ?></th>
                                <th><?php echo $translations['blood_group']; ?></th>
                                <th><?php echo $translations['hospital']; ?></th>
                                <th><?php echo $translations['city']; ?></th>
                                <th><?php echo $translations['urgency']; ?></th>
                                <th><?php echo $translations['status']; ?></th>
                                <th><?php echo $translations['action']; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("
                                SELECT er.*, bg.name as blood_group_name, c.name as city_name
                                FROM emergency_requests er
                                JOIN blood_groups bg ON er.blood_group_id = bg.id
                                JOIN cities c ON er.city_id = c.id
                                ORDER BY er.created_at DESC
                                LIMIT 10
                            ");
                            $emergency_requests = $stmt->fetchAll();
                            
                            foreach ($emergency_requests as $request):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($request['patient_name']); ?></td>
                                <td><span style="font-weight: bold; color: var(--primary-red);"><?php echo htmlspecialchars($request['blood_group_name']); ?></span></td>
                                <td><?php echo htmlspecialchars($request['hospital_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['city_name']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $request['urgency_level']; ?>">
                                        <?php echo $translations[strtolower($request['urgency_level'])]; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $request['status']; ?>">
                                        <?php echo $translations[$request['status']] ?? $request['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-success btn-sm" onclick="approveRequest(<?php echo $request['id']; ?>)">
                                        <?php echo $translations['approve']; ?>
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="rejectRequest(<?php echo $request['id']; ?>)">
                                        <?php echo $translations['reject']; ?>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- QR Code Upload Modal -->
    <div id="qrModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 1.5rem;"><?php echo $translations['upload_qr_code']; ?></h2>
            <form action="api/upload_qr.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label class="form-label">Select User</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">Choose a user...</option>
                        <?php
                        $stmt = $pdo->query("SELECT id, name, email FROM users WHERE deleted_at IS NULL ORDER BY name");
                        $users = $stmt->fetchAll();
                        foreach ($users as $user):
                        ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['email']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">QR Code Image</label>
                    <input type="file" name="qr_image" class="form-input" accept="image/*" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Description (Optional)</label>
                    <textarea name="description" class="form-textarea" rows="3"></textarea>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload QR Code</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function approveRequest(id) {
            if (confirm('Are you sure you want to approve this request?')) {
                fetch('api/approve_request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ request_id: id, action: 'approve' })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function rejectRequest(id) {
            const reason = prompt('Enter rejection reason:');
            if (reason) {
                fetch('api/approve_request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ request_id: id, action: 'reject', reason: reason })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function openQrModal() {
            document.getElementById('qrModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('qrModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('qrModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
