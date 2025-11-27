// Delete Post Confirmation Page Script

document.addEventListener('DOMContentLoaded', function() {
    initializeDeletePost();
});

function initializeDeletePost() {
    // Setup delete button
    setupDeleteButton();

    // Setup cancel button
    setupCancelButton();

    // Setup confirmation
    setupConfirmation();
}

/**
 * Setup delete button
 */
function setupDeleteButton() {
    const btn = document.querySelector('.btn-danger');
    if (btn) {
        btn.addEventListener('click', function(e) {
            if (!this.form) return;
            
            e.preventDefault();
            
            // Show loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xóa...';
            this.disabled = true;

            // Submit form
            setTimeout(() => {
                this.closest('form').submit();
            }, 500);
        });
    }
}

/**
 * Setup cancel button
 */
function setupCancelButton() {
    const btn = document.querySelector('.btn-outline');
    if (btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            window.history.back();
        });
    }
}

/**
 * Setup confirmation
 */
function setupConfirmation() {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            // Form will be submitted naturally
        });
    }
}

/**
 * Handle deletion with AJAX (if needed)
 */
function deletePostViaAjax(postId) {
    const card = document.querySelector('.delete-card');
    
    fetch(`${SITE_URL}/api/delete-post.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `post_id=${postId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Xóa bài đăng thành công!', 'success');
            setTimeout(() => {
                window.location.href = `${SITE_URL}/user/my-posts.php`;
            }, 1500);
        } else {
            showNotification(data.message || 'Có lỗi xảy ra', 'error');
            card.classList.remove('loading');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Có lỗi xảy ra khi xóa bài đăng', 'error');
        card.classList.remove('loading');
    });
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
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
