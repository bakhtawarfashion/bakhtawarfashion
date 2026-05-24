<?php
/**
 * MZ Blood Bridge - Chat/Messenger Page
 * Real-time messaging system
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

// Get chat ID if specified
$chatId = isset($_GET['chat']) ? (int)$_GET['chat'] : null;
$selectedUser = isset($_GET['user']) ? (int)$_GET['user'] : null;

// Get user's chats
$chats = getUserChats($currentUserId);

// Get messages for selected chat
$messages = [];
if ($chatId) {
    $messages = getChatMessages($chatId, $currentUserId, 50);
    markMessagesAsRead($chatId, $currentUserId);
}

// Get all users for sidebar
$allUsers = getAllUsersExcluding($currentUserId, 20);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages | MZ Blood Bridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .chat-container {
            display: flex;
            height: calc(100vh - 70px);
            background: var(--bg-dark);
        }
        .chat-sidebar {
            width: 350px;
            border-right: 1px solid rgba(255,255,255,0.1);
            display: flex;
            flex-direction: column;
        }
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .chat-search {
            padding: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .chat-list {
            flex: 1;
            overflow-y: auto;
        }
        .chat-item {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            cursor: pointer;
            transition: background 0.2s;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .chat-item:hover, .chat-item.active {
            background: rgba(255,255,255,0.05);
        }
        .chat-item-avatar {
            position: relative;
            margin-right: 12px;
        }
        .chat-item-avatar img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        .online-dot {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            background: #10B981;
            border: 2px solid var(--bg-dark);
            border-radius: 50%;
        }
        .chat-item-info {
            flex: 1;
            min-width: 0;
        }
        .chat-item-name {
            font-weight: 600;
            margin-bottom: 3px;
        }
        .chat-item-last-message {
            color: rgba(255,255,255,0.6);
            font-size: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .chat-item-time {
            font-size: 11px;
            color: rgba(255,255,255,0.4);
        }
        .unread-badge {
            background: #DC2626;
            color: white;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 11px;
            margin-left: 8px;
        }
        .messages-container {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }
        .message-bubble {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 18px;
            margin-bottom: 10px;
            position: relative;
        }
        .message-received {
            background: rgba(255,255,255,0.1);
            align-self: flex-start;
            border-bottom-left-radius: 4px;
        }
        .message-sent {
            background: linear-gradient(135deg, #DC2626, #991B1B);
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }
        .message-sender {
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 4px;
            opacity: 0.8;
        }
        .message-text {
            word-wrap: break-word;
        }
        .message-time {
            font-size: 11px;
            opacity: 0.6;
            margin-top: 4px;
            text-align: right;
        }
        .message-input-area {
            padding: 15px 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .message-input {
            flex: 1;
            background: rgba(255,255,255,0.1);
            border: none;
            border-radius: 24px;
            padding: 12px 20px;
            color: white;
            font-size: 14px;
        }
        .message-input:focus {
            outline: none;
            background: rgba(255,255,255,0.15);
        }
        .send-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #DC2626, #991B1B);
            border: none;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .no-chat-selected {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: rgba(255,255,255,0.5);
            text-align: center;
        }
        @media (max-width: 768px) {
            .chat-sidebar {
                width: 100%;
                position: absolute;
                z-index: 10;
                background: var(--bg-dark);
            }
            .chat-sidebar.hidden {
                display: none;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    
    <div class="chat-container">
        <!-- Sidebar -->
        <div class="chat-sidebar <?= $chatId ? 'hidden-mobile' : '' ?>">
            <div class="chat-header">
                <h2><i class="fas fa-comments"></i> Messages</h2>
                <button class="btn-icon" title="New Chat">
                    <i class="fas fa-edit"></i>
                </button>
            </div>
            
            <div class="chat-search">
                <input type="text" class="search-input" placeholder="Search chats..." id="chatSearch">
            </div>
            
            <div class="chat-list">
                <?php if (empty($chats)): ?>
                    <div class="no-chats" style="padding: 30px; text-align: center;">
                        <i class="fas fa-inbox" style="font-size: 48px; opacity: 0.3;"></i>
                        <p style="margin-top: 15px; opacity: 0.6;">No conversations yet</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($chats as $chat): ?>
                    <div class="chat-item <?= $chatId == $chat['id'] ? 'active' : '' ?>" 
                         onclick="window.location.href='chat.php?chat=<?= $chat['id'] ?>'">
                        <div class="chat-item-avatar">
                            <img src="<?= htmlspecialchars($chat['other_user_photo'] ?? 'assets/images/placeholder.jpg') ?>" alt="">
                            <?php if ($chat['is_online']): ?>
                                <span class="online-dot"></span>
                            <?php endif; ?>
                        </div>
                        <div class="chat-item-info">
                            <div class="chat-item-name">
                                <?= htmlspecialchars($chat['other_user_name']) ?>
                                <?php if ($chat['unread_count'] > 0): ?>
                                    <span class="unread-badge"><?= $chat['unread_count'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="chat-item-last-message">
                                <?= htmlspecialchars(mb_substr($chat['last_message'] ?? 'Start a conversation', 0, 40)) ?>
                            </div>
                        </div>
                        <div class="chat-item-time">
                            <?= timeAgo($chat['updated_at']) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Main Chat Area -->
        <div class="chat-main">
            <?php if ($chatId && !empty($messages)): ?>
                <div class="chat-header">
                    <div style="display: flex; align-items: center;">
                        <button class="btn-icon mobile-only" onclick="toggleSidebar()" style="margin-right: 10px;">
                            <i class="fas fa-arrow-left"></i>
                        </button>
                        <img src="<?= htmlspecialchars($messages[0]['other_user_photo'] ?? 'assets/images/placeholder.jpg') ?>" 
                             style="width: 40px; height: 40px; border-radius: 50%; margin-right: 10px;" alt="">
                        <div>
                            <h3><?= htmlspecialchars($messages[0]['other_user_name']) ?></h3>
                            <span class="status-text" style="font-size: 12px; color: rgba(255,255,255,0.6);">
                                <?php if ($messages[0]['is_online']): ?>
                                    <span style="color: #10B981;"><i class="fas fa-circle" style="font-size: 8px;"></i> Online</span>
                                <?php else: ?>
                                    Last seen <?= timeAgo($messages[0]['last_active']) ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    <div class="chat-actions">
                        <button class="btn-icon" title="Voice Call"><i class="fas fa-phone"></i></button>
                        <button class="btn-icon" title="Video Call"><i class="fas fa-video"></i></button>
                        <button class="btn-icon" title="More"><i class="fas fa-ellipsis-v"></i></button>
                    </div>
                </div>
                
                <div class="messages-container" id="messagesContainer">
                    <?php foreach ($messages as $msg): ?>
                        <div class="message-bubble <?= $msg['sender_id'] == $currentUserId ? 'message-sent' : 'message-received' ?>">
                            <?php if ($msg['sender_id'] != $currentUserId): ?>
                                <div class="message-sender"><?= htmlspecialchars($msg['sender_name']) ?></div>
                            <?php endif; ?>
                            <div class="message-text"><?= nl2br(htmlspecialchars($msg['content'])) ?></div>
                            <div class="message-time">
                                <?= date('g:i A', strtotime($msg['created_at'])) ?>
                                <?php if ($msg['sender_id'] == $currentUserId && $msg['is_read']): ?>
                                    <i class="fas fa-check-double" style="color: #3B82F6;"></i>
                                <?php elseif ($msg['sender_id'] == $currentUserId): ?>
                                    <i class="fas fa-check"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="message-input-area">
                    <button class="btn-icon"><i class="fas fa-paperclip"></i></button>
                    <button class="btn-icon"><i class="fas fa-camera"></i></button>
                    <input type="text" class="message-input" placeholder="Type a message..." id="messageInput" 
                           data-chat-id="<?= $chatId ?>">
                    <button class="send-btn" onclick="sendMessage()">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            <?php else: ?>
                <div class="no-chat-selected">
                    <div>
                        <i class="fas fa-comments" style="font-size: 80px; opacity: 0.2; margin-bottom: 20px;"></i>
                        <h3>Select a conversation</h3>
                        <p>Choose a chat from the sidebar to start messaging</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
    <script>
        const currentUserId = <?= $currentUserId ?>;
        const currentChatId = <?= $chatId ? $chatId : 'null' ?>;
        
        // Auto-scroll to bottom
        const messagesContainer = document.getElementById('messagesContainer');
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
        
        // Send message on Enter
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    sendMessage();
                }
            });
        }
        
        function sendMessage() {
            const input = document.getElementById('messageInput');
            const content = input.value.trim();
            const chatId = input.dataset.chatId;
            
            if (!content || !chatId) return;
            
            fetch('api/chat_send.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    chat_id: chatId,
                    content: content,
                    message_type: 'text'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    appendMessage(data.message);
                    messagesContainer.scrollTop = messagesContainer.scrollHeight;
                } else {
                    showToast(data.message || 'Failed to send', 'error');
                }
            });
        }
        
        function appendMessage(msg) {
            const container = document.getElementById('messagesContainer');
            const isSent = msg.sender_id == currentUserId;
            const bubble = document.createElement('div');
            bubble.className = `message-bubble ${isSent ? 'message-sent' : 'message-received'}`;
            bubble.innerHTML = `
                ${!isSent ? `<div class="message-sender">${msg.sender_name}</div>` : ''}
                <div class="message-text">${msg.content}</div>
                <div class="message-time">${new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
            `;
            container.appendChild(bubble);
        }
        
        function toggleSidebar() {
            document.querySelector('.chat-sidebar').classList.toggle('hidden');
        }
        
        // Poll for new messages every 5 seconds
        if (currentChatId) {
            setInterval(() => {
                fetch(`api/chat_fetch.php?chat_id=${currentChatId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && data.messages) {
                            // Could implement smarter diff here
                        }
                    });
            }, 5000);
        }
    </script>
</body>
</html>
