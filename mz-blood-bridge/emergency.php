<?php
/**
 * MZ Blood Bridge - Emergency Blood Requests Page
 */
require_once 'includes/db.php';
require_once 'includes/security.php';
require_once 'includes/auth.php';

$pdo = getDBConnection();
$isLoggedIn = isLoggedIn();
$currentUserId = $isLoggedIn ? getCurrentUserId() : null;

$cityFilter = isset($_GET['city']) ? (int)$_GET['city'] : 0;
$bloodGroupFilter = isset($_GET['blood_group']) ? (int)$_GET['blood_group'] : 0;

$where = ["er.status IN ('pending', 'accepted')"];
$params = [];

if ($cityFilter) { $where[] = "er.city = ?"; $params[] = $cityFilter; }
if ($bloodGroupFilter) { $where[] = "er.blood_group = ?"; $params[] = $bloodGroupFilter; }

$sql = "SELECT er.*, u.name as requester_name, bg.name as blood_group_name, c.name as city_name
        FROM emergency_requests er
        LEFT JOIN users u ON er.requester_id = u.id
        LEFT JOIN blood_groups bg ON er.blood_group = bg.id
        LEFT JOIN cities c ON er.city = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY er.created_at DESC LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$emergencyRequests = $stmt->fetchAll();

$cities = $pdo->query("SELECT * FROM cities ORDER BY name")->fetchAll();
$bloodGroups = $pdo->query("SELECT * FROM blood_groups ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Blood Requests | MZ Blood Bridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .emergency-hero {
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }
        .emergency-card {
            border-left: 5px solid #DC2626;
            animation: pulse-border 2s infinite;
        }
        @keyframes pulse-border {
            0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
            50% { box-shadow: 0 0 0 10px rgba(220, 38, 38, 0); }
        }
        .urgency-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .urgency-critical { background: #EF4444; color: white; }
        .urgency-high { background: #F97316; color: white; }
        .request-btn {
            background: linear-gradient(135deg, #DC2626, #991B1B);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 50px;
            font-size: 16px;
            cursor: pointer;
            animation: pulse-btn 2s infinite;
        }
        @keyframes pulse-btn {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
    </style>
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    
    <div class="emergency-hero">
        <h1><i class="fas fa-ambulance"></i> Emergency Blood Requests</h1>
        <p>Immediate blood needs - Every second counts!</p>
        <?php if ($isLoggedIn): ?>
            <button class="request-btn" onclick="openModal('emergency-modal')">
                <i class="fas fa-plus-circle"></i> Request Emergency Blood
            </button>
        <?php else: ?>
            <a href="login.php" class="request-btn"><i class="fas fa-sign-in-alt"></i> Login to Request</a>
        <?php endif; ?>
    </div>
    
    <div class="container" style="max-width: 1200px; margin: 30px auto; padding: 0 20px;">
        <div class="filters-bar glass-effect" style="margin-bottom: 20px;">
            <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap;">
                <select name="city" onchange="this.form.submit()" style="padding: 10px; border-radius: 8px; border: none;">
                    <option value="0">All Cities</option>
                    <?php foreach ($cities as $city): ?>
                        <option value="<?= $city['id'] ?>" <?= $cityFilter == $city['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($city['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="blood_group" onchange="this.form.submit()" style="padding: 10px; border-radius: 8px; border: none;">
                    <option value="0">All Groups</option>
                    <?php foreach ($bloodGroups as $bg): ?>
                        <option value="<?= $bg['id'] ?>" <?= $bloodGroupFilter == $bg['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($bg['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        
        <div class="requests-list">
            <?php if (empty($emergencyRequests)): ?>
                <div class="no-results glass-effect">
                    <i class="fas fa-inbox"></i>
                    <h3>No Emergency Requests</h3>
                </div>
            <?php else: ?>
                <?php foreach ($emergencyRequests as $req): ?>
                <div class="card emergency-card glass-effect" style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <img src="<?= htmlspecialchars($req['profile_photo'] ?? 'assets/images/placeholder.jpg') ?>" 
                                 style="width: 50px; height: 50px; border-radius: 50%;" alt="">
                            <div>
                                <h4><?= htmlspecialchars($req['requester_name']) ?></h4>
                                <span style="font-size: 12px; opacity: 0.7;"><?= timeAgo($req['created_at']) ?></span>
                            </div>
                        </div>
                        <span class="urgency-badge urgency-<?= $req['urgency_level'] ?>">
                            <?= ucfirst($req['urgency_level']) ?>
                        </span>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px;">
                        <div><i class="fas fa-user"></i> Patient: <strong><?= htmlspecialchars($req['patient_name']) ?></strong></div>
                        <div><i class="fas fa-tint"></i> Blood: <strong><?= htmlspecialchars($req['blood_group_name']) ?></strong></div>
                        <div><i class="fas fa-hospital"></i> Hospital: <strong><?= htmlspecialchars($req['hospital']) ?></strong></div>
                        <div><i class="fas fa-city"></i> City: <strong><?= htmlspecialchars($req['city_name']) ?></strong></div>
                        <div><i class="fas fa-flask"></i> Units: <strong><?= $req['units'] ?></strong></div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong>Contact:</strong> <?= htmlspecialchars($req['contact_number']) ?>
                        <?php if ($req['attendant_name']): ?>
                            (<?= htmlspecialchars($req['attendant_name']) ?>)
                        <?php endif; ?>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <?php if ($isLoggedIn && $currentUserId != $req['requester_id']): ?>
                            <button class="btn btn-primary" onclick="window.location.href='chat.php?user=<?= $req['requester_id'] ?>'">
                                <i class="fas fa-phone"></i> Contact Now
                            </button>
                            <button class="btn btn-success" onclick="showToast('Thank you! Your response recorded.', 'success')">
                                <i class="fas fa-hand-holding-medical"></i> I Can Donate
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-outline"><i class="fas fa-share-alt"></i> Share</button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if ($isLoggedIn): ?>
    <div id="emergency-modal" class="modal">
        <div class="modal-content glass-effect" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fas fa-ambulance"></i> Emergency Blood Request</h2>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="api/emergency_request.php">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> For CRITICAL emergencies only
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Patient Name *</label>
                        <input type="text" name="patient_name" required>
                    </div>
                    <div class="form-group">
                        <label>Blood Group *</label>
                        <select name="blood_group" required>
                            <option value="">Select</option>
                            <?php foreach ($bloodGroups as $bg): ?>
                                <option value="<?= $bg['id'] ?>"><?= htmlspecialchars($bg['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Hospital *</label>
                        <input type="text" name="hospital" required>
                    </div>
                    <div class="form-group">
                        <label>City *</label>
                        <select name="city" required>
                            <option value="">Select</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= $city['id'] ?>"><?= htmlspecialchars($city['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Units *</label>
                        <input type="number" name="units" min="1" max="10" required>
                    </div>
                    <div class="form-group">
                        <label>Urgency *</label>
                        <select name="urgency_level" required>
                            <option value="critical">Critical</option>
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Contact Number *</label>
                    <input type="tel" name="contact_number" required>
                </div>
                <div class="form-group">
                    <label>Attendant Name</label>
                    <input type="text" name="attendant_name">
                </div>
                <div class="form-group">
                    <label>Doctor's Note</label>
                    <textarea name="doctor_note" rows="3"></textarea>
                </div>
                <button type="submit" name="submit_emergency" class="btn btn-danger btn-block">
                    <i class="fas fa-bell"></i> Submit Emergency Request
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/main.js"></script>
</body>
</html>
