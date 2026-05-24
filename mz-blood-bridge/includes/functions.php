<?php
/**
 * MZ Blood Bridge - General Functions
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Get all blood groups
function getBloodGroups($pdo) {
    $stmt = $pdo->query("SELECT * FROM blood_groups ORDER BY name");
    return $stmt->fetchAll();
}

// Get all cities
function getCities($pdo, $province = null) {
    if ($province) {
        $stmt = $pdo->prepare("SELECT * FROM cities WHERE province = ? ORDER BY name");
        $stmt->execute([$province]);
    } else {
        $stmt = $pdo->query("SELECT * FROM cities ORDER BY name");
    }
    return $stmt->fetchAll();
}

// Get user by ID
function getUserById($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT u.*, p.* FROM users u LEFT JOIN profiles p ON u.id = p.user_id WHERE u.id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

// Get posts for feed
function getFeedPosts($pdo, $userId = null, $limit = 20, $offset = 0, $filters = []) {
    $where = ["p.deleted_at IS NULL"];
    $params = [];
    
    // Filter by city
    if (!empty($filters['city'])) {
        $where[] = "p.city = ?";
        $params[] = $filters['city'];
    }
    
    // Filter by blood group
    if (!empty($filters['blood_group'])) {
        $where[] = "p.blood_group = ?";
        $params[] = $filters['blood_group'];
    }
    
    // Filter by type
    if (!empty($filters['type'])) {
        $where[] = "p.type = ?";
        $params[] = $filters['type'];
    }
    
    // Emergency posts first
    $orderBy = "p.is_emergency DESC, p.created_at DESC";
    
    $whereClause = implode(' AND ', $where);
    
    $sql = "SELECT p.*, u.name, u.profile_photo, u.blood_group as user_blood_group, u.is_verified,
            (SELECT COUNT(*) FROM reactions WHERE post_id = p.id) as reaction_count,
            (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
            (SELECT COUNT(*) FROM shares WHERE post_id = p.id) as share_count
            FROM posts p 
            JOIN users u ON p.user_id = u.id 
            WHERE $whereClause 
            ORDER BY $orderBy 
            LIMIT ? OFFSET ?";
    
    $stmt = $pdo->prepare($sql);
    foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param);
    }
    $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// Get post with details
function getPostById($pdo, $postId) {
    $stmt = $pdo->prepare("SELECT p.*, u.name, u.profile_photo, u.blood_group as user_blood_group, u.is_verified, u.city as user_city
            FROM posts p 
            JOIN users u ON p.user_id = u.id 
            WHERE p.id = ? AND p.deleted_at IS NULL");
    $stmt->execute([$postId]);
    return $stmt->fetch();
}

// Create post
function createPost($pdo, $data) {
    $user_id = getCurrentUserId();
    $type = sanitizeInput($data['type'] ?? 'text');
    $content = sanitizeInput($data['content'] ?? '');
    $blood_group = sanitizeInput($data['blood_group'] ?? null);
    $city = sanitizeInput($data['city'] ?? null);
    $hospital_name = sanitizeInput($data['hospital_name'] ?? null);
    $urgency = sanitizeInput($data['urgency'] ?? 'low');
    $is_emergency = !empty($data['is_emergency']) ? 1 : 0;
    $visibility = sanitizeInput($data['visibility'] ?? 'public');
    $media_url = sanitizeInput($data['media_url'] ?? null);
    
    $stmt = $pdo->prepare("INSERT INTO posts (user_id, type, content, media_url, blood_group, city, hospital_name, urgency, is_emergency, visibility) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $type, $content, $media_url, $blood_group, $city, $hospital_name, $urgency, $is_emergency, $visibility]);
    
    return $pdo->lastInsertId();
}

// Delete post
function deletePost($pdo, $postId, $userId) {
    $stmt = $pdo->prepare("UPDATE posts SET deleted_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->execute([$postId, $userId]);
    return $stmt->rowCount() > 0;
}

// Add reaction
function addReaction($pdo, $postId, $userId, $reactionType = 'like') {
    $stmt = $pdo->prepare("INSERT INTO reactions (post_id, user_id, reaction_type) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE reaction_type = ?");
    $stmt->execute([$postId, $userId, $reactionType, $reactionType]);
    return $pdo->lastInsertId();
}

// Remove reaction
function removeReaction($pdo, $postId, $userId) {
    $stmt = $pdo->prepare("DELETE FROM reactions WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $userId]);
}

// Get user reaction to post
function getUserReaction($pdo, $postId, $userId) {
    $stmt = $pdo->prepare("SELECT reaction_type FROM reactions WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $userId]);
    return $stmt->fetchColumn();
}

// Add comment
function addComment($pdo, $postId, $userId, $content, $parentCommentId = null) {
    $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, content, parent_comment_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$postId, $userId, $content, $parentCommentId]);
    
    // Create notification for post owner
    $post = getPostById($pdo, $postId);
    if ($post && $post['user_id'] != $userId) {
        createNotification($pdo, $post['user_id'], 'comment', 'New Comment', 'Someone commented on your post', ['post_id' => $postId]);
    }
    
    return $pdo->lastInsertId();
}

// Get comments for post
function getComments($pdo, $postId, $limit = 50) {
    $stmt = $pdo->prepare("SELECT c.*, u.name, u.profile_photo FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = ? AND c.deleted_at IS NULL AND c.parent_comment_id IS NULL ORDER BY c.created_at ASC LIMIT ?");
    $stmt->execute([$postId, $limit]);
    return $stmt->fetchAll();
}

// Get replies to comment
function getCommentReplies($pdo, $commentId) {
    $stmt = $pdo->prepare("SELECT c.*, u.name, u.profile_photo FROM comments c JOIN users u ON c.user_id = u.id WHERE c.parent_comment_id = ? AND c.deleted_at IS NULL ORDER BY c.created_at ASC");
    $stmt->execute([$commentId]);
    return $stmt->fetchAll();
}

// Share post
function sharePost($pdo, $postId, $userId, $sharedFromUserId) {
    $stmt = $pdo->prepare("INSERT INTO shares (post_id, user_id, shared_from_user_id) VALUES (?, ?, ?)");
    $stmt->execute([$postId, $userId, $sharedFromUserId]);
    
    // Notify original poster
    if ($sharedFromUserId != $userId) {
        createNotification($pdo, $sharedFromUserId, 'share', 'Post Shared', 'Someone shared your post', ['post_id' => $postId]);
    }
}

// Save post
function savePost($pdo, $postId, $userId) {
    try {
        $stmt = $pdo->prepare("INSERT INTO saved_posts (user_id, post_id) VALUES (?, ?)");
        $stmt->execute([$userId, $postId]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            // Already saved
            return false;
        }
        throw $e;
    }
}

// Unsave post
function unsavePost($pdo, $postId, $userId) {
    $stmt = $pdo->prepare("DELETE FROM saved_posts WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$userId, $postId]);
}

// Get saved posts
function getSavedPosts($pdo, $userId, $limit = 20) {
    $stmt = $pdo->prepare("SELECT p.*, sp.created_at as saved_at FROM saved_posts sp JOIN posts p ON sp.post_id = p.id WHERE sp.user_id = ? AND p.deleted_at IS NULL ORDER BY sp.created_at DESC LIMIT ?");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

// Search posts
function searchPosts($pdo, $query, $limit = 20) {
    $searchTerm = "%$query%";
    $stmt = $pdo->prepare("SELECT p.*, u.name, u.profile_photo FROM posts p JOIN users u ON p.user_id = u.id WHERE (p.content LIKE ? OR u.name LIKE ?) AND p.deleted_at IS NULL ORDER BY p.created_at DESC LIMIT ?");
    $stmt->execute([$searchTerm, $searchTerm, $limit]);
    return $stmt->fetchAll();
}

// Search users
function searchUsers($pdo, $query, $limit = 20) {
    $searchTerm = "%$query%";
    $stmt = $pdo->prepare("SELECT u.*, p.donor_badge FROM users u LEFT JOIN profiles p ON u.id = p.user_id WHERE (u.name LIKE ? OR u.email LIKE ?) AND u.is_active = 1 ORDER BY u.name LIMIT ?");
    $stmt->execute([$searchTerm, $searchTerm, $limit]);
    return $stmt->fetchAll();
}

// Get nearby donors
function getNearbyDonors($pdo, $city, $bloodGroup = null, $limit = 20) {
    $where = ["u.is_active = 1", "u.city = ?"];
    $params = [$city];
    
    if ($bloodGroup) {
        $compatible = getCompatibleDonors($bloodGroup);
        $placeholders = implode(',', array_fill(0, count($compatible), '?'));
        $where[] = "u.blood_group IN ($placeholders)";
        $params = array_merge($params, $compatible);
    }
    
    $whereClause = implode(' AND ', $where);
    
    $stmt = $pdo->prepare("SELECT u.*, p.total_donations, p.last_donation_date, p.eligibility_status FROM users u LEFT JOIN profiles p ON u.id = p.user_id WHERE $whereClause ORDER BY u.blood_group, u.name LIMIT ?");
    $params[] = $limit;
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

// Get emergency requests
function getEmergencyRequests($pdo, $city = null, $limit = 20) {
    $where = ["er.status IN ('pending', 'active')"];
    $params = [];
    
    if ($city) {
        $where[] = "er.city = ?";
        $params[] = $city;
    }
    
    $whereClause = implode(' AND ', $where);
    
    $stmt = $pdo->prepare("SELECT er.*, u.name as requester_name, u.phone as requester_phone FROM emergency_requests er JOIN users u ON er.requester_id = u.id WHERE $whereClause ORDER BY er.urgency_level DESC, er.created_at DESC LIMIT ?");
    $params[] = $limit;
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

// Get stories
function getStories($pdo, $userId = null) {
    $stmt = $pdo->query("SELECT s.*, u.name, u.profile_photo FROM stories s JOIN users u ON s.user_id = u.id WHERE s.expires_at > NOW() ORDER BY s.created_at DESC");
    return $stmt->fetchAll();
}

// Create story
function createStory($pdo, $userId, $mediaUrl, $mediaType = 'image', $caption = null) {
    $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
    $stmt = $pdo->prepare("INSERT INTO stories (user_id, media_url, media_type, caption, expires_at) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $mediaUrl, $mediaType, $caption, $expiresAt]);
    return $pdo->lastInsertId();
}

// View story
function viewStory($pdo, $storyId, $userId) {
    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO story_views (story_id, user_id) VALUES (?, ?)");
        $stmt->execute([$storyId, $userId]);
    } catch (PDOException $e) {
        // Ignore duplicate views
    }
}

// Count story views
function countStoryViews($pdo, $storyId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM story_views WHERE story_id = ?");
    $stmt->execute([$storyId]);
    return (int)$stmt->fetchColumn();
}

// Get friend requests
function getFriendRequests($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT f.*, u.name, u.profile_photo, u.blood_group, u.city FROM friendships f JOIN users u ON f.user_id = u.id WHERE f.friend_id = ? AND f.status = 'pending'");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Send friend request
function sendFriendRequest($pdo, $userId, $friendId) {
    try {
        $stmt = $pdo->prepare("INSERT INTO friendships (user_id, friend_id) VALUES (?, ?)");
        $stmt->execute([$userId, $friendId]);
        
        // Create notification
        createNotification($pdo, $friendId, 'friend_request', 'New Friend Request', 'Someone wants to be your friend', ['from_user_id' => $userId]);
        
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Accept friend request
function acceptFriendRequest($pdo, $userId, $friendId) {
    $stmt = $pdo->prepare("UPDATE friendships SET status = 'accepted' WHERE user_id = ? AND friend_id = ?");
    $stmt->execute([$friendId, $userId]);
}

// Reject friend request
function rejectFriendRequest($pdo, $userId, $friendId) {
    $stmt = $pdo->prepare("UPDATE friendships SET status = 'rejected' WHERE user_id = ? AND friend_id = ?");
    $stmt->execute([$friendId, $userId]);
}

// Check friendship status
function getFriendshipStatus($pdo, $userId1, $userId2) {
    $stmt = $pdo->prepare("SELECT status FROM friendships WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
    $stmt->execute([$userId1, $userId2, $userId2, $userId1]);
    return $stmt->fetchColumn();
}

// Get friends
function getFriends($pdo, $userId, $limit = 50) {
    $stmt = $pdo->prepare("SELECT u.*, f.created_at as friend_since FROM friendships f JOIN users u ON (f.user_id = u.id AND f.friend_id = ?) OR (f.friend_id = u.id AND f.user_id = ?) WHERE f.status = 'accepted' ORDER BY f.created_at DESC LIMIT ?");
    $stmt->execute([$userId, $userId, $limit]);
    return $stmt->fetchAll();
}

// Follow user
function followUser($pdo, $followerId, $followingId) {
    try {
        $stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
        $stmt->execute([$followerId, $followingId]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Unfollow user
function unfollowUser($pdo, $followerId, $followingId) {
    $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$followerId, $followingId]);
}

// Get donor requests for user
function getDonorRequests($pdo, $userId, $status = null) {
    $where = ["donor_id = ?"];
    $params = [$userId];
    
    if ($status) {
        $where[] = "status = ?";
        $params[] = $status;
    }
    
    $whereClause = implode(' AND ', $where);
    
    $stmt = $pdo->prepare("SELECT dr.*, u.name as requester_name, u.phone as requester_phone FROM donor_requests dr JOIN users u ON dr.requester_id = u.id WHERE $whereClause ORDER BY dr.created_at DESC");
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

// Create donor request
function createDonorRequest($pdo, $data) {
    $requester_id = getCurrentUserId();
    
    $stmt = $pdo->prepare("INSERT INTO donor_requests (requester_id, donor_id, patient_name, blood_group, hospital, city, urgency, required_date, contact_number, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $requester_id,
        $data['donor_id'],
        sanitizeInput($data['patient_name']),
        sanitizeInput($data['blood_group']),
        sanitizeInput($data['hospital']),
        sanitizeInput($data['city']),
        sanitizeInput($data['urgency'] ?? 'medium'),
        $data['required_date'] ?? null,
        sanitizeInput($data['contact_number']),
        sanitizeInput($data['message'] ?? '')
    ]);
    
    $requestId = $pdo->lastInsertId();
    
    // Notify donor
    createNotification($pdo, $data['donor_id'], 'donor_request', 'Blood Request', 'Someone needs your blood donation', ['request_id' => $requestId]);
    
    return $requestId;
}

// Update donor request status
function updateDonorRequestStatus($pdo, $requestId, $status, $userId) {
    $stmt = $pdo->prepare("UPDATE donor_requests SET status = ? WHERE id = ? AND donor_id = ?");
    $stmt->execute([$status, $requestId, $userId]);
    
    // Get request details
    $stmt = $pdo->prepare("SELECT requester_id FROM donor_requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    
    if ($request) {
        createNotification($pdo, $request['requester_id'], 'donor_request', 'Request ' . ucfirst($status), "Your blood request has been $status", ['request_id' => $requestId]);
    }
}

// Get lives saved count
function getLivesSavedCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM donation_history");
    return (int)$stmt->fetchColumn();
}

// Get total donors count
function getTotalDonorsCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'donor' OR blood_group IS NOT NULL");
    return (int)$stmt->fetchColumn();
}

// Get total users count
function getTotalUsersCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
    return (int)$stmt->fetchColumn();
}
