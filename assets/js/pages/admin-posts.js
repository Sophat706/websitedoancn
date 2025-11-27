// Admin Posts Management Page Script

document.addEventListener('DOMContentLoaded', function() {
    initializeAdminPosts();
});

function initializeAdminPosts() {
    // Search functionality
    const searchForm = document.querySelector('.filter-form');
    if (searchForm) {
        setupSearchFilters(searchForm);
    }

    // Action buttons
    setupActionButtons();

    // Bulk actions
    setupBulkActions();
}

/**
 * Setup search and filter functionality
 */
function setupSearchFilters(form) {
    const searchInput = form.querySelector('input[name="search"]');
    const statusSelect = form.querySelector('select[name="status"]');
    const categorySelect = form.querySelector('select[name="category"]');

    if (searchInput) {
        searchInput.addEventListener('input', debounce(function() {
            applyFilters();
        }, 500));
    }

    if (statusSelect) {
        statusSelect.addEventListener('change', function() {
            applyFilters();
        });
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            applyFilters();
        });
    }
}

/**
 * Apply filters and reload table
 */
function applyFilters() {
    const form = document.querySelector('.filter-form');
    if (!form) return;

    const formData = new FormData(form);
    const params = new URLSearchParams(formData);
    
    window.location.href = `?${params.toString()}`;
}

/**
 * Setup action buttons (view, edit, delete)
 */
function setupActionButtons() {
    const buttons = document.querySelectorAll('.action-btn');
    
    buttons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const action = this.dataset.action;
            const postId = this.dataset.postId;
            
            if (action === 'view') {
                window.location.href = `${SITE_URL}/posts/detail.php?id=${postId}`;
            } else if (action === 'edit') {
                window.location.href = `${SITE_URL}/posts/edit.php?id=${postId}`;
            } else if (action === 'delete') {
                confirmDeletePost(postId);
            } else if (action === 'approve') {
                approvePost(postId);
            }
        });
    });
}

/**
 * Confirm and delete post
 */
function confirmDeletePost(postId) {
    if (confirm('Bạn có chắc chắn muốn xóa bài đăng này?')) {
        deletePost(postId);
    }
}

/**
 * Delete post via AJAX
 */
function deletePost(postId) {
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
            showNotification('Xóa bài đăng thành công', 'success');
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Có lỗi xảy ra', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Có lỗi xảy ra', 'error');
    });
}

/**
 * Approve post
 */
function approvePost(postId) {
    fetch(`${SITE_URL}/api/approve-post.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `post_id=${postId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Duyệt bài đăng thành công', 'success');
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Có lỗi xảy ra', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Có lỗi xảy ra', 'error');
    });
}

/**
 * Setup bulk actions
 */
function setupBulkActions() {
    const selectAllCheckbox = document.querySelector('input[name="select_all"]');
    const itemCheckboxes = document.querySelectorAll('input[name="post_ids[]"]');
    
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            itemCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }

    itemCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const allChecked = Array.from(itemCheckboxes).every(cb => cb.checked);
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = allChecked;
            }
        });
    });
}

/**
 * Debounce function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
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
