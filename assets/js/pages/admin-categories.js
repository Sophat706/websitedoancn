// Admin Categories Management Page Script

document.addEventListener('DOMContentLoaded', function() {
    initializeAdminCategories();
});

function initializeAdminCategories() {
    // Setup add category button
    setupAddCategoryButton();

    // Setup edit buttons
    setupEditButtons();

    // Setup delete buttons
    setupDeleteButtons();

    // Setup modal
    setupCategoryModal();
}

/**
 * Setup add category button
 */
function setupAddCategoryButton() {
    const btn = document.querySelector('.btn-add-category');
    if (btn) {
        btn.addEventListener('click', function() {
            openCategoryModal();
        });
    }
}

/**
 * Setup edit buttons
 */
function setupEditButtons() {
    const buttons = document.querySelectorAll('.action-btn.edit');
    buttons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const categoryId = this.dataset.categoryId;
            editCategory(categoryId);
        });
    });
}

/**
 * Setup delete buttons
 */
function setupDeleteButtons() {
    const buttons = document.querySelectorAll('.action-btn.delete');
    buttons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const categoryId = this.dataset.categoryId;
            confirmDeleteCategory(categoryId);
        });
    });
}

/**
 * Setup category modal
 */
function setupCategoryModal() {
    const modal = document.querySelector('.category-modal');
    if (!modal) return;

    const closeBtn = modal.querySelector('.modal-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            closeCategoryModal();
        });
    }

    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeCategoryModal();
        }
    });
}

/**
 * Open category modal (add or edit)
 */
function openCategoryModal(categoryId = null) {
    const modal = document.querySelector('.category-modal');
    if (!modal) return;

    const form = modal.querySelector('form');
    if (!form) return;

    // Reset form
    form.reset();

    if (categoryId) {
        // Load category data for editing
        loadCategoryData(categoryId, form);
    } else {
        // Clear form for new category
        const header = modal.querySelector('.modal-header h2');
        if (header) header.textContent = 'Thêm danh mục mới';
    }

    modal.classList.add('active');
}

/**
 * Load category data for editing
 */
function loadCategoryData(categoryId, form) {
    fetch(`${SITE_URL}/api/get-category.php?id=${categoryId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const category = data.category;
                form.querySelector('input[name="name"]').value = category.name;
                form.querySelector('textarea[name="description"]').value = category.description;
                form.querySelector('input[name="icon"]').value = category.icon;
                form.querySelector('input[name="category_id"]').value = categoryId;

                const header = document.querySelector('.category-modal .modal-header h2');
                if (header) header.textContent = 'Chỉnh sửa danh mục';
            }
        })
        .catch(error => console.error('Error:', error));
}

/**
 * Close category modal
 */
function closeCategoryModal() {
    const modal = document.querySelector('.category-modal');
    if (modal) {
        modal.classList.remove('active');
    }
}

/**
 * Save category (add or update)
 */
function saveCategory() {
    const form = document.querySelector('.category-modal form');
    if (!form) return;

    const formData = new FormData(form);

    fetch(`${SITE_URL}/api/save-category.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(
                formData.get('category_id') ? 'Cập nhật danh mục thành công' : 'Thêm danh mục thành công',
                'success'
            );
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
 * Edit category
 */
function editCategory(categoryId) {
    openCategoryModal(categoryId);
}

/**
 * Confirm delete category
 */
function confirmDeleteCategory(categoryId) {
    if (confirm('Bạn có chắc chắn muốn xóa danh mục này?')) {
        deleteCategory(categoryId);
    }
}

/**
 * Delete category
 */
function deleteCategory(categoryId) {
    fetch(`${SITE_URL}/api/delete-category.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `category_id=${categoryId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Xóa danh mục thành công', 'success');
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
