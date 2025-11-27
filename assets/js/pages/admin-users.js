// Admin Users Management Page Script

document.addEventListener('DOMContentLoaded', function() {
    initializeAdminUsers();
});

function initializeAdminUsers() {
    // Setup search filters
    setupUserSearchFilters();

    // Setup action buttons
    setupUserActionButtons();

    // Setup bulk actions
    setupUserBulkActions();
}

/**
 * Setup user search and filters
 */
function setupUserSearchFilters() {
    const searchForm = document.querySelector('.filter-form');
    if (!searchForm) return;

    const searchInput = searchForm.querySelector('input[name="search"]');
    const roleSelect = searchForm.querySelector('select[name="role"]');
    const statusSelect = searchForm.querySelector('select[name="status"]');

    if (searchInput) {
        searchInput.addEventListener('input', debounce(function() {
            applyUserFilters();
        }, 500));
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', function() {
            applyUserFilters();
        });
    }

    if (statusSelect) {
        statusSelect.addEventListener('change', function() {
            applyUserFilters();
        });
    }
}

/**
 * Apply user filters
 */
function applyUserFilters() {
    const form = document.querySelector('.filter-form');
    if (!form) return;

    const formData = new FormData(form);
    const params = new URLSearchParams(formData);
    
    window.location.href = `?${params.toString()}`;
}

/**
 * Setup user action buttons
 */
function setupUserActionButtons() {
    const buttons = document.querySelectorAll('.action-btn');
    
    buttons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const action = this.dataset.action;
            const userId = this.dataset.userId;
            
            if (action === 'view') {
                window.location.href = `${SITE_URL}/user/profile.php?id=${userId}`;
            } else if (action === 'edit') {
                editUser(userId);
            } else if (action === 'ban') {
                confirmBanUser(userId);
            } else if (action === 'unban') {
                unbanUser(userId);
            } else if (action === 'delete') {
                confirmDeleteUser(userId);
            }
        });
    });
}

/**
 * Edit user
 */
function editUser(userId) {
    // Open modal or redirect to edit page
    const modal = createUserEditModal(userId);
    document.body.appendChild(modal);
}

/**
 * Create user edit modal
 */
function createUserEditModal(userId) {
    const modal = document.createElement('div');
    modal.className = 'user-edit-modal';
    modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
    `;

    modal.innerHTML = `
        <div class="modal-content" style="background: white; border-radius: 1rem; padding: 2rem; max-width: 500px; width: 90%;">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h2 style="margin: 0;">Chỉnh sửa người dùng</h2>
                <button class="modal-close" onclick="this.closest('.user-edit-modal').remove()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>
            <div class="modal-body">
                <p>Đang tải...</p>
            </div>
        </div>
    `;

    // Load user data
    fetch(`${SITE_URL}/api/get-user.php?id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateUserModal(modal, data.user);
            }
        })
        .catch(error => console.error('Error:', error));

    return modal;
}

/**
 * Update user modal with data
 */
function updateUserModal(modal, user) {
    const modalBody = modal.querySelector('.modal-body');
    modalBody.innerHTML = `
        <form class="user-edit-form">
            <div style="margin-bottom: 1rem;">
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Vai trò</label>
                <select name="role" style="width: 100%; padding: 0.75rem; border: 1px solid #e5e7eb; border-radius: 0.5rem;">
                    <option value="user" ${user.role === 'user' ? 'selected' : ''}>Người dùng</option>
                    <option value="moderator" ${user.role === 'moderator' ? 'selected' : ''}>Moderator</option>
                    <option value="admin" ${user.role === 'admin' ? 'selected' : ''}>Admin</option>
                </select>
            </div>
            <div style="margin-bottom: 1rem;">
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Trạng thái</label>
                <select name="status" style="width: 100%; padding: 0.75rem; border: 1px solid #e5e7eb; border-radius: 0.5rem;">
                    <option value="active" ${user.status === 'active' ? 'selected' : ''}>Hoạt động</option>
                    <option value="inactive" ${user.status === 'inactive' ? 'selected' : ''}>Không hoạt động</option>
                    <option value="banned" ${user.status === 'banned' ? 'selected' : ''}>Bị cấm</option>
                </select>
            </div>
            <div style="display: flex; gap: 1rem;">
                <button type="button" class="btn-save" onclick="saveUserChanges(${user.id}, this.closest('form'))" style="flex: 1; padding: 0.75rem; background: #10b981; color: white; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 500;">Lưu</button>
                <button type="button" onclick="this.closest('.user-edit-modal').remove()" style="flex: 1; padding: 0.75rem; background: #e5e7eb; border: none; border-radius: 0.5rem; cursor: pointer; font-weight: 500;">Hủy</button>
            </div>
        </form>
    `;
}

/**
 * Save user changes
 */
function saveUserChanges(userId, form) {
    const formData = new FormData(form);
    formData.append('user_id', userId);

    fetch(`${SITE_URL}/api/update-user.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Cập nhật người dùng thành công', 'success');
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
 * Confirm ban user
 */
function confirmBanUser(userId) {
    if (confirm('Bạn có chắc chắn muốn cấm người dùng này?')) {
        banUser(userId);
    }
}

/**
 * Ban user
 */
function banUser(userId) {
    fetch(`${SITE_URL}/api/ban-user.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `user_id=${userId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Cấm người dùng thành công', 'success');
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
 * Unban user
 */
function unbanUser(userId) {
    fetch(`${SITE_URL}/api/unban-user.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `user_id=${userId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Mở cấm người dùng thành công', 'success');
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
 * Confirm delete user
 */
function confirmDeleteUser(userId) {
    if (confirm('Bạn có chắc chắn muốn xóa người dùng này? Hành động này không thể hoàn tác!')) {
        deleteUser(userId);
    }
}

/**
 * Delete user
 */
function deleteUser(userId) {
    fetch(`${SITE_URL}/api/delete-user.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `user_id=${userId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Xóa người dùng thành công', 'success');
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
function setupUserBulkActions() {
    const selectAllCheckbox = document.querySelector('input[name="select_all"]');
    const itemCheckboxes = document.querySelectorAll('input[name="user_ids[]"]');
    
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
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    `;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}
