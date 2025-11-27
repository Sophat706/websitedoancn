// User Notifications Page Script

document.addEventListener('DOMContentLoaded', function() {
    initializeNotifications();
});

function initializeNotifications() {
    // Setup filter buttons
    setupFilterButtons();

    // Setup mark as read
    setupMarkAsRead();

    // Setup delete buttons
    setupDeleteButtons();

    // Setup mark all button
    setupMarkAllButton();

    // Real-time notification updates
    setupRealtimeUpdates();
}

/**
 * Setup filter buttons
 */
function setupFilterButtons() {
    const buttons = document.querySelectorAll('.filter-btn');
    
    buttons.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active class from all buttons
            buttons.forEach(b => b.classList.remove('active'));
            
            // Add active class to clicked button
            this.classList.add('active');

            const filter = this.dataset.filter;
            filterNotifications(filter);
        });
    });
}

/**
 * Filter notifications
 */
function filterNotifications(filter) {
    const notifications = document.querySelectorAll('.notification-item');
    
    notifications.forEach(notif => {
        if (filter === 'all') {
            notif.style.display = '';
        } else if (filter === 'unread') {
            notif.style.display = notif.classList.contains('unread') ? '' : 'none';
        } else if (filter === 'read') {
            notif.style.display = notif.classList.contains('read') ? '' : 'none';
        }
    });
}

/**
 * Setup mark as read
 */
function setupMarkAsRead() {
    const items = document.querySelectorAll('.notification-item.unread');
    
    items.forEach(item => {
        item.addEventListener('click', function(e) {
            if (e.target.closest('.action-btn') || e.target.closest('.action-link')) {
                return; // Don't mark as read if clicking action buttons
            }
            
            const notifId = this.dataset.notificationId;
            markAsRead(notifId, this);
        });
    });
}

/**
 * Mark notification as read
 */
function markAsRead(notifId, element) {
    fetch(`${SITE_URL}/api/mark-notification-read.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `notification_id=${notifId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            element.classList.remove('unread');
            element.classList.add('read');
            element.style.background = 'white';
            
            // Update unread count
            updateUnreadCount();
        }
    })
    .catch(error => console.error('Error:', error));
}

/**
 * Setup delete buttons
 */
function setupDeleteButtons() {
    const buttons = document.querySelectorAll('.action-btn.delete');
    
    buttons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const notifId = this.closest('.notification-item').dataset.notificationId;
            confirmDeleteNotification(notifId, this.closest('.notification-item'));
        });
    });
}

/**
 * Confirm delete notification
 */
function confirmDeleteNotification(notifId, element) {
    if (confirm('Bạn có chắc chắn muốn xóa thông báo này?')) {
        deleteNotification(notifId, element);
    }
}

/**
 * Delete notification
 */
function deleteNotification(notifId, element) {
    fetch(`${SITE_URL}/api/delete-notification.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `notification_id=${notifId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove with animation
            element.style.opacity = '0';
            element.style.transform = 'translateX(100%)';
            element.style.transition = 'all 0.3s ease';
            
            setTimeout(() => {
                element.remove();
                updateUnreadCount();
            }, 300);
        }
    })
    .catch(error => console.error('Error:', error));
}

/**
 * Setup mark all button
 */
function setupMarkAllButton() {
    const btn = document.querySelector('.btn-mark-all');
    if (btn) {
        btn.addEventListener('click', function() {
            markAllAsRead();
        });
    }
}

/**
 * Mark all notifications as read
 */
function markAllAsRead() {
    fetch(`${SITE_URL}/api/mark-all-notifications-read.php`, {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update all unread items
            const items = document.querySelectorAll('.notification-item.unread');
            items.forEach(item => {
                item.classList.remove('unread');
                item.classList.add('read');
                item.style.background = 'white';
            });
            
            showNotification('Đã đánh dấu tất cả là đã đọc', 'success');
            updateUnreadCount();
        }
    })
    .catch(error => console.error('Error:', error));
}

/**
 * Update unread count badge
 */
function updateUnreadCount() {
    const unreadItems = document.querySelectorAll('.notification-item.unread');
    const badge = document.querySelector('.notification-badge');
    
    if (badge) {
        if (unreadItems.length > 0) {
            badge.textContent = unreadItems.length;
        } else {
            badge.style.display = 'none';
        }
    }
}

/**
 * Setup real-time notification updates (polling)
 */
function setupRealtimeUpdates() {
    // Poll for new notifications every 30 seconds
    setInterval(() => {
        checkForNewNotifications();
    }, 30000);
}

/**
 * Check for new notifications
 */
function checkForNewNotifications() {
    fetch(`${SITE_URL}/api/get-notifications-count.php`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.new_count > 0) {
                showNotification('Bạn có thông báo mới', 'info');
                // Optionally reload the page or just show notification
            }
        })
        .catch(error => console.error('Error:', error));
}

/**
 * Show notification toast
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
        color: white;
        border-radius: 0.5rem;
        z-index: 10000;
        box-shadow: var(--shadow-lg);
    `;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}
