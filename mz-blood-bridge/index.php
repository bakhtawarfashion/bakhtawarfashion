<?php
/**
 * MZ Blood Bridge - Homepage
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';

// Get data for homepage
$bloodGroups = getBloodGroups($pdo);
$cities = getCities($pdo);
$stories = getStories($pdo);
$emergencyRequests = getEmergencyRequests($pdo, null, 5);
$livesSaved = getLivesSavedCount($pdo);
$totalDonors = getTotalDonorsCount($pdo);

// Get feed posts
$feedPosts = getFeedPosts($pdo, getCurrentUserId(), 10, 0);

$currentUser = isLoggedIn() ? getCurrentUser($pdo) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MZ Blood Bridge - Be a Hero, Donate Blood</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <link rel="stylesheet" href="assets/css/dark-mode.css">
    <link rel="stylesheet" href="assets/css/mobile.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container navbar-content">
            <a href="index.php" class="logo">
                <span class="logo-icon">🩸</span>
                <span>MZ Blood Bridge</span>
            </a>
            
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="donors.php">Find Donors</a></li>
                <li><a href="emergency.php">Emergency</a></li>
                <li><a href="explore.php">Explore</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="feed.php">Feed</a></li>
                <?php endif; ?>
            </ul>
            
            <div class="nav-icons">
                <button class="nav-icon" onclick="toggleDarkMode()" title="Toggle Dark Mode">
                    🌙
                </button>
                
                <?php if (isLoggedIn()): ?>
                    <a href="notifications.php" class="nav-icon">
                        🔔
                        <?php 
                        $unreadCount = countUnreadNotifications($pdo, getCurrentUserId());
                        if ($unreadCount > 0): ?>
                            <span class="nav-icon-badge"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="messages.php" class="nav-icon">💬</a>
                    <a href="profile.php?id=<?= getCurrentUserId() ?>">
                        <img src="uploads/profiles/<?= e($currentUser['profile_photo']) ?>" alt="Profile" class="user-avatar">
                    </a>
                    <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline btn-sm">Login</a>
                    <a href="register.php" class="btn btn-primary btn-sm">Join Now</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main style="margin-top: 80px;">
        <!-- Hero Section -->
        <section class="hero-section">
            <div class="floating-blood-drop" style="top: 10%; left: 10%;">🩸</div>
            <div class="floating-blood-drop" style="top: 20%; right: 15%; animation-delay: 1s;">🩸</div>
            <div class="floating-blood-drop" style="bottom: 30%; left: 20%; animation-delay: 2s;">🩸</div>
            
            <h1 class="hero-title">Be a Hero, Donate Blood, Save Lives</h1>
            <p class="hero-subtitle">Join Pakistan's largest blood donation community. Connect with donors, find blood in emergencies, and make a difference.</p>
            
            <?php if (!isLoggedIn()): ?>
                <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                    <a href="register.php" class="btn btn-success btn-lg">🎯 Join Now - It's Free!</a>
                    <a href="login.php" class="btn btn-outline btn-lg" style="border-color: white; color: white;">Login</a>
                </div>
            <?php else: ?>
                <button class="btn btn-success btn-lg" onclick="openModal('emergencyModal')">🚨 Urgent Need Blood</button>
            <?php endif; ?>
            
            <div class="stats-container">
                <div class="stat-item">
                    <div class="stat-number" id="livesSaved"><?= $livesSaved ?></div>
                    <div class="stat-label">Lives Saved</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?= $totalDonors ?></div>
                    <div class="stat-label">Registered Donors</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?= count($cities) ?>+</div>
                    <div class="stat-label">Cities Covered</div>
                </div>
            </div>
        </section>

        <div class="container" style="padding: 40px 20px;">
            <!-- Stories Section -->
            <?php if (!empty($stories)): ?>
            <section class="mb-2">
                <h2 style="margin-bottom: 20px;">Recent Stories</h2>
                <div class="stories-container">
                    <?php foreach ($stories as $story): ?>
                    <div class="story-item" onclick="viewStory(<?= $story['id'] ?>)">
                        <div class="story-ring">
                            <img src="uploads/profiles/<?= e($story['profile_photo']) ?>" alt="<?= e($story['name']) ?>">
                        </div>
                        <img src="uploads/stories/<?= e($story['media_url']) ?>" alt="Story">
                        <div class="story-overlay"><?= e($story['name']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Quick Actions -->
            <section class="grid-4 mb-2">
                <a href="donate.php" class="glass-card p-2 text-center">
                    <div style="font-size: 40px; margin-bottom: 10px;">🩸</div>
                    <h3>Become a Donor</h3>
                    <p style="color: var(--text-secondary); font-size: 14px;">Register as a donor and save lives</p>
                </a>
                
                <a href="donors.php" class="glass-card p-2 text-center">
                    <div style="font-size: 40px; margin-bottom: 10px;">🔍</div>
                    <h3>Find Donors</h3>
                    <p style="color: var(--text-secondary); font-size: 14px;">Search donors by blood group & city</p>
                </a>
                
                <a href="needy.php" class="glass-card p-2 text-center">
                    <div style="font-size: 40px; margin-bottom: 10px;">❤️</div>
                    <h3>Request Blood</h3>
                    <p style="color: var(--text-secondary); font-size: 14px;">Post your blood requirement</p>
                </a>
                
                <a href="referrals.php" class="glass-card p-2 text-center">
                    <div style="font-size: 40px; margin-bottom: 10px;">🎁</div>
                    <h3>Earn Rewards</h3>
                    <p style="color: var(--text-secondary); font-size: 14px;">Refer friends & earn badges</p>
                </a>
            </section>

            <!-- Emergency Requests -->
            <?php if (!empty($emergencyRequests)): ?>
            <section class="mb-2">
                <div class="flex justify-between items-center mb-1">
                    <h2>🚨 Emergency Blood Requests</h2>
                    <a href="emergency.php" class="btn btn-outline btn-sm">View All</a>
                </div>
                
                <div class="grid-2">
                    <?php foreach ($emergencyRequests as $request): ?>
                    <div class="post-card emergency-post">
                        <div class="post-header">
                            <div class="blood-group-badge"><?= e($request['blood_group']) ?></div>
                            <div>
                                <div class="post-user-name"><?= e($request['patient_name']) ?></div>
                                <div class="post-meta">📍 <?= e($request['hospital']) ?>, <?= e($request['city']) ?></div>
                            </div>
                            <span class="urgency-badge urgency-<?= e($request['urgency_level']) ?>"><?= e($request['urgency_level']) ?></span>
                        </div>
                        <p><?= e($request['doctor_note']) ?></p>
                        <div class="mt-1">
                            <strong>Contact:</strong> <?= e($request['contact_number']) ?>
                        </div>
                        <button class="btn btn-primary btn-sm mt-1" onclick="openDonorModal(<?= $request['id'] ?>)">I Can Donate</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- News Feed -->
            <section>
                <div class="flex justify-between items-center mb-1">
                    <h2>📰 Latest Updates</h2>
                    <div class="flex gap-1">
                        <select class="form-select" style="width: auto;" id="cityFilter">
                            <option value="">All Cities</option>
                            <?php foreach ($cities as $city): ?>
                            <option value="<?= e($city['name']) ?>"><?= e($city['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select class="form-select" style="width: auto;" id="bloodGroupFilter">
                            <option value="">All Blood Groups</option>
                            <?php foreach ($bloodGroups as $bg): ?>
                            <option value="<?= e($bg['name']) ?>"><?= e($bg['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div id="feedContainer">
                    <?php if (isLoggedIn()): ?>
                    <!-- Create Post -->
                    <div class="post-card">
                        <div class="flex gap-1 items-center">
                            <img src="uploads/profiles/<?= e($currentUser['profile_photo']) ?>" alt="Profile" class="user-avatar">
                            <button class="btn btn-outline" style="flex: 1; justify-content: flex-start;" onclick="openModal('createPostModal')">What's on your mind?</button>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Posts -->
                    <?php foreach ($feedPosts as $post): ?>
                    <div class="post-card <?= $post['is_emergency'] ? 'emergency-post' : '' ?>">
                        <div class="post-header">
                            <img src="uploads/profiles/<?= e($post['profile_photo']) ?>" alt="<?= e($post['name']) ?>" class="user-avatar">
                            <div class="post-user-info">
                                <div class="post-user-name">
                                    <?= e($post['name']) ?>
                                    <?php if ($post['is_verified']): ?>
                                        <span class="verified-badge" title="Verified">✓</span>
                                    <?php endif; ?>
                                </div>
                                <div class="post-meta">
                                    <?php if ($post['user_blood_group']): ?>
                                        <span class="blood-group-badge" style="width: 24px; height: 24px; font-size: 11px;"><?= e($post['user_blood_group']) ?></span>
                                    <?php endif; ?>
                                    <?= e($post['city']) ?> • <?= timeAgo($post['created_at']) ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="post-content">
                            <?= nl2br(e($post['content'])) ?>
                        </div>
                        
                        <?php if ($post['media_url']): ?>
                        <div class="post-media">
                            <img src="uploads/posts/<?= e($post['media_url']) ?>" alt="Post Media" loading="lazy">
                        </div>
                        <?php endif; ?>
                        
                        <div class="post-actions">
                            <button class="action-btn" onclick="toggleReaction(<?= $post['id'] ?>, 'like')">
                                <span class="reaction-emoji">👍</span>
                                <span>Like</span>
                            </button>
                            <button class="action-btn" onclick="toggleReaction(<?= $post['id'] ?>, 'support')">
                                <span class="reaction-emoji">❤️</span>
                                <span>Support</span>
                            </button>
                            <button class="action-btn" onclick="openCommentsModal(<?= $post['id'] ?>)">
                                <span class="reaction-emoji">💬</span>
                                <span><?= $post['comment_count'] ?> Comments</span>
                            </button>
                            <button class="action-btn" onclick="sharePost(<?= $post['id'] ?>)">
                                <span class="reaction-emoji">🔄</span>
                                <span>Share</span>
                            </button>
                            <button class="action-btn" onclick="savePost(<?= $post['id'] ?>)">
                                <span class="reaction-emoji">🔖</span>
                                <span>Save</span>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="text-center mt-2">
                    <button class="btn btn-outline" onclick="loadMorePosts()">Load More</button>
                </div>
            </section>
        </div>
    </main>

    <!-- Bottom Navigation (Mobile) -->
    <nav class="bottom-nav">
        <a href="index.php" class="bottom-nav-item active">
            <span class="bottom-nav-icon">🏠</span>
            <span>Home</span>
        </a>
        <a href="donors.php" class="bottom-nav-item">
            <span class="bottom-nav-icon">🔍</span>
            <span>Donors</span>
        </a>
        <?php if (isLoggedIn()): ?>
        <a href="chat.php" class="bottom-nav-item">
            <span class="bottom-nav-icon">💬</span>
            <span>Chat</span>
        </a>
        <a href="reels.php" class="bottom-nav-item">
            <span class="bottom-nav-icon">🎬</span>
            <span>Reels</span>
        </a>
        <a href="profile.php?id=<?= getCurrentUserId() ?>" class="bottom-nav-item">
            <span class="bottom-nav-icon">👤</span>
            <span>Profile</span>
        </a>
        <?php endif; ?>
    </nav>

    <!-- Emergency Request Modal -->
    <div class="modal-overlay" id="emergencyModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">🚨 Emergency Blood Request</h3>
                <button class="modal-close" onclick="closeModal('emergencyModal')">&times;</button>
            </div>
            <form id="emergencyForm" action="api/emergency_request.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Patient Name *</label>
                        <input type="text" name="patient_name" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Blood Group *</label>
                        <select name="blood_group" class="form-select" required>
                            <option value="">Select Blood Group</option>
                            <?php foreach ($bloodGroups as $bg): ?>
                            <option value="<?= e($bg['name']) ?>"><?= e($bg['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hospital *</label>
                        <input type="text" name="hospital" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">City *</label>
                        <select name="city" class="form-select" required>
                            <option value="">Select City</option>
                            <?php foreach ($cities as $city): ?>
                            <option value="<?= e($city['name']) ?>"><?= e($city['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Units Required</label>
                        <input type="number" name="units" class="form-input" value="1" min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Urgency Level *</label>
                        <select name="urgency_level" class="form-select" required>
                            <option value="critical">Critical (Immediate)</option>
                            <option value="high">High (Within 6 hours)</option>
                            <option value="medium">Medium (Within 24 hours)</option>
                            <option value="low">Low (Within 48 hours)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact Number *</label>
                        <input type="tel" name="contact_number" class="form-input" required placeholder="03XXXXXXXXX">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Attendant Name</label>
                        <input type="text" name="attendant_name" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Doctor Note / Details</label>
                        <textarea name="doctor_note" class="form-textarea"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Upload Medical Report</label>
                        <input type="file" name="report_file" class="form-input" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('emergencyModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Emergency Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Post Modal -->
    <div class="modal-overlay" id="createPostModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Create Post</h3>
                <button class="modal-close" onclick="closeModal('createPostModal')">&times;</button>
            </div>
            <form id="createPostForm" action="api/create_post.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Post Type</label>
                        <select name="type" class="form-select" id="postType">
                            <option value="text">General Post</option>
                            <option value="blood_need">Blood Needed</option>
                            <option value="donor_available">I'm Available to Donate</option>
                            <option value="success_story">Success Story</option>
                            <option value="image">Photo Post</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Your Message</label>
                        <textarea name="content" class="form-textarea" placeholder="Share your thoughts..." required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Blood Group</label>
                        <select name="blood_group" class="form-select">
                            <option value="">Select Blood Group</option>
                            <?php foreach ($bloodGroups as $bg): ?>
                            <option value="<?= e($bg['name']) ?>"><?= e($bg['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <select name="city" class="form-select">
                            <option value="">Select City</option>
                            <?php foreach ($cities as $city): ?>
                            <option value="<?= e($city['name']) ?>"><?= e($city['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Upload Image</label>
                        <input type="file" name="media" class="form-input" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label class="form-label">
                            <input type="checkbox" name="is_emergency" value="1"> Mark as Emergency
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('createPostModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Post</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script src="assets/js/main.js"></script>
    <script src="assets/js/modals.js"></script>
    <script src="assets/js/feed.js"></script>
</body>
</html>
