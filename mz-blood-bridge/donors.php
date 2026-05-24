<?php
/**
 * MZ Blood Bridge - Donors Directory Page
 * Browse and search blood donors
 */
require_once 'includes/db.php';
require_once 'includes/security.php';
require_once 'includes/auth.php';

$pdo = getDBConnection();
$isLoggedIn = isLoggedIn();

// Get filters
$cityFilter = isset($_GET['city']) ? (int)$_GET['city'] : 0;
$bloodGroupFilter = isset($_GET['blood_group']) ? (int)$_GET['blood_group'] : 0;
$searchQuery = sanitizeInput($_GET['q'] ?? '');
$sortBy = $_GET['sort'] ?? 'recent';

// Build query for donors
$where = ["u.is_active = 1"];
$params = [];

if ($cityFilter) {
    $where[] = "u.city = ?";
    $params[] = $cityFilter;
}
if ($bloodGroupFilter) {
    $where[] = "u.blood_group = ?";
    $params[] = $bloodGroupFilter;
}
if ($searchQuery) {
    $where[] = "(u.name LIKE ? OR u.phone LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

// Sorting
$orderBy = "u.created_at DESC";
if ($sortBy === 'donations') $orderBy = "p.total_donations DESC";
if ($sortBy === 'name') $orderBy = "u.name ASC";

$sql = "SELECT u.*, p.total_donations, p.last_donation_date, p.next_donation_date,
        bg.name as blood_group_name, c.name as city_name
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN blood_groups bg ON u.blood_group = bg.id
        LEFT JOIN cities c ON u.city = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy
        LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$donors = $stmt->fetchAll();

$cities = $pdo->query("SELECT * FROM cities ORDER BY name")->fetchAll();
$bloodGroups = $pdo->query("SELECT * FROM blood_groups ORDER BY name")->fetchAll();

// Count stats
$totalDonors = count($donors);
$verifiedDonors = count(array_filter($donors, fn($d) => $d['is_verified']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Donors | MZ Blood Bridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .donors-hero {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
            padding: 50px 20px;
            text-align: center;
        }
        .donor-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .donor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .donor-avatar {
            position: relative;
            display: inline-block;
        }
        .online-indicator {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 15px;
            height: 15px;
            background: #10B981;
            border: 2px solid white;
            border-radius: 50%;
        }
        .blood-group-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #DC2626, #991B1B);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            margin: 0 auto 15px;
        }
        .donor-stats {
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .stat-mini {
            text-align: center;
        }
        .stat-mini strong {
            display: block;
            font-size: 20px;
            color: #10B981;
        }
        .stat-mini span {
            font-size: 12px;
            opacity: 0.7;
        }
    </style>
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    
    <!-- Hero Section -->
    <div class="donors-hero">
        <h1><i class="fas fa-hand-holding-medical"></i> Find Blood Donors</h1>
        <p>Connect with verified donors in your area</p>
        <div class="hero-stats">
            <span><strong><?= $totalDonors ?></strong> Total Donors</span>
            <span><strong><?= $verifiedDonors ?></strong> Verified</span>
        </div>
    </div>
    
    <div class="container" style="max-width: 1200px; margin: 30px auto; padding: 0 20px;">
        <!-- Filters -->
        <div class="filters-bar glass-effect">
            <form method="GET" class="filters-form">
                <div class="filter-row">
                    <div class="filter-group">
                        <label><i class="fas fa-city"></i> City</label>
                        <select name="city" onchange="this.form.submit()">
                            <option value="0">All Cities</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= $city['id'] ?>" <?= $cityFilter == $city['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($city['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-tint"></i> Blood Group</label>
                        <select name="blood_group" onchange="this.form.submit()">
                            <option value="0">All Groups</option>
                            <?php foreach ($bloodGroups as $bg): ?>
                                <option value="<?= $bg['id'] ?>" <?= $bloodGroupFilter == $bg['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($bg['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-sort"></i> Sort By</label>
                        <select name="sort" onchange="this.form.submit()">
                            <option value="recent" <?= $sortBy === 'recent' ? 'selected' : '' ?>>Most Recent</option>
                            <option value="donations" <?= $sortBy === 'donations' ? 'selected' : '' ?>>Most Donations</option>
                            <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>Name (A-Z)</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <input type="text" name="q" placeholder="Search donors..." value="<?= htmlspecialchars($searchQuery) ?>">
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Donors Grid -->
        <div class="donors-grid">
            <?php if (empty($donors)): ?>
                <div class="no-results glass-effect">
                    <i class="fas fa-user-slash"></i>
                    <h3>No Donors Found</h3>
                    <p>Try adjusting your filters or search criteria.</p>
                </div>
            <?php else: ?>
                <?php foreach ($donors as $donor): ?>
                <div class="card donor-card glass-effect">
                    <div class="donor-header">
                        <div class="donor-avatar">
                            <img src="<?= htmlspecialchars($donor['profile_photo'] ?? 'assets/images/placeholder.jpg') ?>" 
                                 alt="<?= htmlspecialchars($donor['name']) ?>" class="avatar-large">
                            <?php if ($donor['last_active'] && strtotime($donor['last_active']) > time() - 300): ?>
                                <span class="online-indicator" title="Online"></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($donor['is_verified']): ?>
                            <span class="verified-badge-lg">
                                <i class="fas fa-check-circle"></i> Verified
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="donor-info">
                        <h3><?= htmlspecialchars($donor['name']) ?></h3>
                        <div class="blood-group-circle">
                            <?= htmlspecialchars($donor['blood_group_name'] ?? '?') ?>
                        </div>
                        <p class="donor-location">
                            <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($donor['city_name'] ?? 'Unknown') ?>
                        </p>
                        
                        <?php if ($donor['bio']): ?>
                            <p class="donor-bio"><?= nl2br(htmlspecialchars(mb_substr($donor['bio'], 0, 80))) ?>...</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="donor-stats">
                        <div class="stat-mini">
                            <strong><?= $donor['total_donations'] ?? 0 ?></strong>
                            <span>Donations</span>
                        </div>
                        <div class="stat-mini">
                            <strong><?= $donor['last_donation_date'] ? timeAgo($donor['last_donation_date']) : 'Never' ?></strong>
                            <span>Last Donation</span>
                        </div>
                    </div>
                    
                    <div class="donor-actions">
                        <?php if ($isLoggedIn): ?>
                            <button class="btn btn-primary btn-block" onclick="requestBlood(<?= $donor['id'] ?>)">
                                <i class="fas fa-hand-holding-medical"></i> Request Blood
                            </button>
                            <button class="btn btn-outline" onclick="window.location.href='chat.php?user=<?= $donor['id'] ?>'">
                                <i class="fas fa-comment"></i> Message
                            </button>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-primary btn-block">Login to Contact</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Donor Request Modal -->
    <?php if ($isLoggedIn): ?>
    <div id="donor-request-modal" class="modal">
        <div class="modal-content glass-effect" style="max-width: 500px;">
            <div class="modal-header">
                <h2><i class="fas fa-hand-holding-medical"></i> Request Blood from Donor</h2>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="api/donor_request.php">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="donor_id" id="modal_donor_id">
                
                <div class="form-group">
                    <label>Patient Name *</label>
                    <input type="text" name="patient_name" required>
                </div>
                
                <div class="form-group">
                    <label>Hospital *</label>
                    <input type="text" name="hospital" required>
                </div>
                
                <div class="form-group">
                    <label>Urgency *</label>
                    <select name="urgency" required>
                        <option value="normal">Normal</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Required Date</label>
                    <input type="date" name="required_date">
                </div>
                
                <div class="form-group">
                    <label>Your Contact Number *</label>
                    <input type="tel" name="contact_number" required>
                </div>
                
                <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" rows="3" placeholder="Add any additional details..."></textarea>
                </div>
                
                <button type="submit" name="submit_donor_request" class="btn btn-primary btn-block">
                    <i class="fas fa-paper-plane"></i> Send Request
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/main.js"></script>
    <script>
        function requestBlood(donorId) {
            document.getElementById('modal_donor_id').value = donorId;
            openModal('donor-request-modal');
        }
    </script>
</body>
</html>
