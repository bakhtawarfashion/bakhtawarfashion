// MZ Blood Bridge - Main JavaScript

// Dark Mode Toggle
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    localStorage.setItem('darkMode', isDark);
}

// Check for saved dark mode preference
if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
}

// Modal Functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Close modal when clicking outside
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
});

// Toast Notification System
function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    const icons = {
        success: '✓',
        error: '✕',
        warning: '⚠',
        info: 'ℹ'
    };
    
    toast.innerHTML = `
        <span style="font-size: 20px;">${icons[type] || icons.info}</span>
        <span>${message}</span>
    `;
    
    container.appendChild(toast);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        toast.style.animation = 'toast-slide-in 0.3s ease reverse';
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

// AJAX Helper
async function apiRequest(url, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        }
    };
    
    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        const result = await response.json();
        
        if (!response.ok) {
            throw new Error(result.error || 'Request failed');
        }
        
        return result;
    } catch (error) {
        console.error('API Error:', error);
        showToast(error.message, 'error');
        throw error;
    }
}

// Form Submit Handler
function handleFormSubmit(formId, successMessage = 'Success!') {
    const form = document.getElementById(formId);
    if (!form) return;
    
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Processing...';
        
        try {
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());
            
            const result = await apiRequest(form.action, 'POST', data);
            
            if (result.success) {
                showToast(result.message || successMessage, 'success');
                form.reset();
                closeModal(form.closest('.modal-overlay')?.id);
                
                // Reload page if redirect provided
                if (result.redirect) {
                    setTimeout(() => window.location.href = result.redirect, 1000);
                }
            } else {
                showToast(result.error || 'Operation failed', 'error');
            }
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
}

// Initialize forms on page load
document.addEventListener('DOMContentLoaded', () => {
    handleFormSubmit('emergencyForm', 'Emergency request submitted! Donors will be notified.');
    handleFormSubmit('createPostForm', 'Post created successfully!');
});

// Infinite Scroll
let isLoading = false;
let offset = 0;
const limit = 10;

async function loadMorePosts() {
    if (isLoading) return;
    
    isLoading = true;
    offset += limit;
    
    try {
        const city = document.getElementById('cityFilter')?.value || '';
        const bloodGroup = document.getElementById('bloodGroupFilter')?.value || '';
        
        const params = new URLSearchParams({ offset, limit, city, blood_group: bloodGroup });
        const response = await fetch(`api/feed.php?${params}`);
        const result = await response.json();
        
        if (result.posts && result.posts.length > 0) {
            renderPosts(result.posts);
        }
    } catch (error) {
        console.error('Error loading posts:', error);
    }
    
    isLoading = false;
}

function renderPosts(posts) {
    const container = document.getElementById('feedContainer');
    if (!container) return;
    
    posts.forEach(post => {
        const postElement = createPostElement(post);
        container.appendChild(postElement);
    });
}

function createPostElement(post) {
    const div = document.createElement('div');
    div.className = `post-card ${post.is_emergency ? 'emergency-post' : ''}`;
    
    div.innerHTML = `
        <div class="post-header">
            <img src="uploads/profiles/${post.profile_photo}" alt="${post.name}" class="user-avatar">
            <div class="post-user-info">
                <div class="post-user-name">
                    ${post.name} ${post.is_verified ? '<span class="verified-badge" title="Verified">✓</span>' : ''}
                </div>
                <div class="post-meta">
                    ${post.user_blood_group ? `<span class="blood-group-badge" style="width: 24px; height: 24px; font-size: 11px;">${post.user_blood_group}</span>` : ''}
                    ${post.city} • ${timeAgo(post.created_at)}
                </div>
            </div>
        </div>
        <div class="post-content">${post.content.replace(/\n/g, '<br>')}</div>
        ${post.media_url ? `<div class="post-media"><img src="uploads/posts/${post.media_url}" loading="lazy"></div>` : ''}
        <div class="post-actions">
            <button class="action-btn" onclick="toggleReaction(${post.id}, 'like')">
                <span class="reaction-emoji">👍</span><span>Like</span>
            </button>
            <button class="action-btn" onclick="openCommentsModal(${post.id})">
                <span class="reaction-emoji">💬</span><span>${post.comment_count} Comments</span>
            </button>
            <button class="action-btn" onclick="sharePost(${post.id})">
                <span class="reaction-emoji">🔄</span><span>Share</span>
            </button>
            <button class="action-btn" onclick="savePost(${post.id})">
                <span class="reaction-emoji">🔖</span><span>Save</span>
            </button>
        </div>
    `;
    
    return div;
}

// Time Ago Helper
function timeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)} minutes ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)} hours ago`;
    if (seconds < 604800) return `${Math.floor(seconds / 86400)} days ago`;
    
    return date.toLocaleDateString();
}

// Filter Change Handlers
document.getElementById('cityFilter')?.addEventListener('change', () => {
    offset = 0;
    // Reload feed with filter
});

document.getElementById('bloodGroupFilter')?.addEventListener('change', () => {
    offset = 0;
    // Reload feed with filter
});

// Search Functionality
async function search(query, type = 'all') {
    try {
        const params = new URLSearchParams({ q: query, type });
        const response = await fetch(`api/search.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            displaySearchResults(result.data);
        }
    } catch (error) {
        console.error('Search error:', error);
    }
}

function displaySearchResults(data) {
    // Implement search results display
    console.log('Search results:', data);
}

// Service Worker Registration (for PWA)
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(console.error);
}
