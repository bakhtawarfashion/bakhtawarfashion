<?php
/**
 * MZ Blood Bridge - User Profile Page
 * Complete profile with timeline, stats, edit functionality
 */
require_once 'includes/db.php';
require_once 'includes/security.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$pdo = getDBConnection();
$currentUserId = getCurrentUserId();
$user = getUser($currentUserId);

if (!$user) {
    redirect('login.php');
}

// Get profile stats
$stats = getProfileStats($currentUserId);
$posts = getUserPosts($currentUserId, 10);
$friends = getUserFriends($currentUserId, 12);
$donations = getDonationHistory($currentUserId);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrfToken)) {
        $error = "Invalid security token";
    } else {
        $bio = sanitizeInput($_POST['bio'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $city = sanitizeInput($_POST['city_id'] ?? '');
        $emergency_contact = sanitizeInput($_POST['emergency_contact'] ?? '');
        
        updateUserProfile($currentUserId, [
            'bio' => $bio,
            'phone' => $phone,
            'city' => $city
        ]);
        
        updateProfileDetails($currentUserId, [
            'emergency_contact' => $emergency_contact
        ]);
        
        // Handle photo upload
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadProfilePhoto($_FILES['profile_photo'], $currentUserId);
            if ($uploadResult['success']) {
                $success = "Profile updated successfully!";
            }
        } else {
            $success = "Profile updated successfully!";
        }
    }
}

$bloodGroups = $pdo->query("SELECT * FROM blood_groups ORDER BY name")->fetchAll();
$cities = $pdo->query("SELECT * FROM cities ORDER BY name")->fetchAll();
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($user['name']) ?> - Profile | MZ Blood Bridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    
    <div class="profile-container">
        <!-- Cover Photo -->
        <div class="profile-cover" style="background-image: url('<?= htmlspecialchars($user['cover_photo'] ?? 'assets/images/bg-pattern.png') ?>')">
            <div class="cover-overlay"></div>
        </div>
        
        <!-- Profile Header -->
        <div class="profile-header glass-effect">
            <div class="profile-avatar">
                <img src="<?= htmlspecialchars($user['profile_photo'] ?? 'assets/images/placeholder.jpg') ?>" 
                     alt="<?= htmlspecialchars($user['name']) ?>" 
                     class="avatar-large <?= $user['is_verified'] ? 'verified' : '' ?>">
                <?php if ($user['is_verified']): ?>
                    <span class="verified-badge"><i class="fas fa-check-circle"></i></span>
                <?php endif; ?>
            </div>
            
            <div class="profile-info">
                <h1 class="profile-name"><?= htmlspecialchars($user['name']) ?></h1>
                <div class="profile-meta">
                    <span class="blood-group-badge"><?= getBloodGroupName($user['blood_group']) ?></span>
                    <span><i class="fas fa-map-marker-alt"></i> <?= getCityName($user['city']) ?></span>
                    <?php if ($user['is_verified']): ?>
                        <span class="donor-badge"><i class="fas fa-hand-holding-medical"></i> Verified Donor</span>
                    <?php endif; ?>
                </div>
                <p class="profile-bio"><?= htmlspecialchars($user['bio'] ?? 'No bio yet') ?></p>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <strong><?= $stats['total_donations'] ?></strong>
                        <span>Donations</span>
                    </div>
                    <div class="stat-item">
                        <strong><?= $stats['lives_saved'] ?></strong>
                        <span>Lives Saved</span>
                    </div>
                    <div class="stat-item">
                        <strong><?= $stats['friends_count'] ?></strong>
                        <span>Friends</span>
                    </div>
                    <div class="stat-item">
                        <strong><?= $stats['posts_count'] ?></strong>
                        <span>Posts</span>
                    </div>
                </div>
            </div>
            
            <div class="profile-actions">
                <button class="btn btn-primary" onclick="openModal('edit-profile-modal')">
                    <i class="fas fa-edit"></i> Edit Profile
                </button>
                <button class="btn btn-outline">
                    <i class="fas fa-share-alt"></i> Share
                </button>
            </div>
        </div>
        
        <!-- Profile Content -->
        <div class="profile-content">
            <!-- Left Sidebar -->
            <div class="profile-sidebar">
                <div class="card glass-effect">
                    <h3><i class="fas fa-info-circle"></i> About</h3>
                    <div class="info-list">
                        <div class="info-item">
                            <i class="fas fa-tint"></i>
                            <span>Blood Group: <strong><?= getBloodGroupName($user['blood_group']) ?></strong></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-phone"></i>
                            <span>Phone: <strong><?= htmlspecialchars($user['phone'] ?? 'Not set') ?></strong></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-envelope"></i>
                            <span>Email: <strong><?= htmlspecialchars($user['email']) ?></strong></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-city"></i>
                            <span>City: <strong><?= getCityName($user['city']) ?></strong></span>
                        </div>
                        <?php if ($user['is_verified']): ?>
                        <div class="info-item">
                            <i class="fas fa-calendar-check"></i>
                            <span>Last Donation: <strong><?= $user['last_donation_date'] ?? 'N/A' ?></strong></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-calendar"></i>
                            <span>Next Eligible: <strong><?= $user['next_donation_date'] ?? 'N/A' ?></strong></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card glass-effect">
                    <h3><i class="fas fa-users"></i> Friends (<?= $stats['friends_count'] ?>)</h3>
                    <div class="friends-grid">
                        <?php foreach ($friends as $friend): ?>
                        <a href="profile.php?id=<?= $friend['id'] ?>" class="friend-item">
                            <img src="<?= htmlspecialchars($friend['profile_photo'] ?? 'assets/images/placeholder.jpg') ?>" 
                                 alt="<?= htmlspecialchars($friend['name']) ?>">
                            <span><?= htmlspecialchars($friend['name']) ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="profile-main">
                <!-- Create Post -->
                <div class="card glass-effect create-post-card">
                    <div class="create-post-input">
                        <img src="<?= htmlspecialchars($user['profile_photo'] ?? 'assets/images/placeholder.jpg') ?>" alt="">
                        <input type="text" placeholder="Share your donation story..." onclick="openModal('create-post-modal')">
                    </div>
                    <div class="create-post-actions">
                        <button class="btn-action"><i class="fas fa-image"></i> Photo</button>
                        <button class="btn-action"><i class="fas fa-video"></i> Video</button>
                        <button class="btn-action"><i class="fas fa-tint"></i> Blood Need</button>
                    </div>
                </div>
                
                <!-- Posts Timeline -->
                <div class="posts-timeline">
                    <h3><i class="fas fa-newspaper"></i> Posts</h3>
                    <?php foreach ($posts as $post): ?>
                    <div class="post-card glass-effect" data-post-id="<?= $post['id'] ?>">
                        <div class="post-header">
                            <img src="<?= htmlspecialchars($post['profile_photo'] ?? 'assets/images/placeholder.jpg') ?>" 
                                 alt="<?= htmlspecialchars($post['name']) ?>" class="avatar-small">
                            <div class="post-author">
                                <h4><?= htmlspecialchars($post['name']) ?>
                                    <?php if ($post['is_verified']): ?>
                                        <i class="fas fa-check-circle verified-icon"></i>
                                    <?php endif; ?>
                                </h4>
                                <span class="post-time"><?= timeAgo($post['created_at']) ?></span>
                            </div>
                            <button class="post-menu"><i class="fas fa-ellipsis-h"></i></button>
                        </div>
                        
                        <div class="post-content">
                            <p><?= nl2br(htmlspecialchars($post['content'])) ?></p>
                            <?php if ($post['media_url']): ?>
                                <img src="<?= htmlspecialchars($post['media_url']) ?>" alt="" class="post-image" loading="lazy">
                            <?php endif; ?>
                        </div>
                        
                        <div class="post-stats">
                            <span class="reactions-count">
                                <i class="fas fa-heart"></i> <?= $post['reactions_count'] ?? 0 ?>
                            </span>
                            <span class="comments-count">
                                <i class="fas fa-comment"></i> <?= $post['comments_count'] ?? 0 ?>
                            </span>
                        </div>
                        
                        <div class="post-actions">
                            <button class="btn-action like-btn" data-post-id="<?= $post['id'] ?>">
                                <i class="far fa-heart"></i> Like
                            </button>
                            <button class="btn-action comment-btn" data-post-id="<?= $post['id'] ?>">
                                <i class="far fa-comment"></i> Comment
                            </button>
                            <button class="btn-action share-btn" data-post-id="<?= $post['id'] ?>">
                                <i class="fas fa-share"></i> Share
                            </button>
                            <button class="btn-action save-btn" data-post-id="<?= $post['id'] ?>">
                                <i class="far fa-bookmark"></i> Save
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($posts)): ?>
                        <div class="no-posts">
                            <i class="fas fa-inbox"></i>
                            <p>No posts yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Profile Modal -->
    <div id="edit-profile-modal" class="modal">
        <div class="modal-content glass-effect">
            <div class="modal-header">
                <h2>Edit Profile</h2>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                
                <div class="form-group">
                    <label>Profile Photo</label>
                    <input type="file" name="profile_photo" accept="image/*">
                </div>
                
                <div class="form-group">
                    <label>Bio</label>
                    <textarea name="bio" rows="3"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>City</label>
                        <select name="city_id">
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= $city['id'] ?>" <?= $user['city'] == $city['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($city['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Emergency Contact</label>
                    <input type="tel" name="emergency_contact" value="<?= htmlspecialchars($user['emergency_contact'] ?? '') ?>">
                </div>
                
                <button type="submit" name="update_profile" class="btn btn-primary btn-block">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/main.js"></script>
</body>
</html>
