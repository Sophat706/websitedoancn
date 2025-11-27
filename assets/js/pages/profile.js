/**
 * PROFILE PAGE JAVASCRIPT
 * Handles profile avatar upload, editing, and interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // =============================================
    // AVATAR UPLOAD
    // =============================================
    const avatarUploadBtn = document.querySelector('.profile-avatar-upload');
    const avatarInput = document.querySelector('input[name="avatar"]');
    const profileAvatar = document.querySelector('.profile-avatar img');
    
    if (avatarUploadBtn && avatarInput) {
        avatarUploadBtn.addEventListener('click', function(e) {
            e.preventDefault();
            avatarInput.click();
        });
        
        avatarInput.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    profileAvatar.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // =============================================
    // PROFILE MENU NAVIGATION
    // =============================================
    const profileMenuItems = document.querySelectorAll('.profile-menu-item');
    
    profileMenuItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // If it's a link, let it navigate normally
            if (this.tagName === 'A') return;
            
            e.preventDefault();
            
            // Remove active from all items
            profileMenuItems.forEach(i => i.classList.remove('active'));
            
            // Add active to clicked item
            this.classList.add('active');
            
            // You can add section switching logic here
        });
    });
    
    // Mark current page as active
    const currentPath = window.location.pathname;
    profileMenuItems.forEach(item => {
        if (item.href && currentPath.includes(item.href.split('/').pop())) {
            item.classList.add('active');
        }
    });
    
    // =============================================
    // EDIT PROFILE FORM VALIDATION
    // =============================================
    const editProfileForm = document.querySelector('.edit-profile-card form');
    if (editProfileForm) {
        editProfileForm.addEventListener('submit', function(e) {
            const hasErrors = validateEditProfileForm(this);
            if (hasErrors) {
                e.preventDefault();
            }
        });
    }
    
    function validateEditProfileForm(form) {
        let hasErrors = false;
        
        // Validate email
        const emailInput = form.querySelector('input[name="email"]');
        if (emailInput && emailInput.value) {
            if (!isValidEmail(emailInput.value)) {
                addFieldError(emailInput, 'Email không hợp lệ');
                hasErrors = true;
            }
        }
        
        // Validate phone
        const phoneInput = form.querySelector('input[name="phone"]');
        if (phoneInput && phoneInput.value) {
            if (!isValidPhone(phoneInput.value)) {
                addFieldError(phoneInput, 'Số điện thoại không hợp lệ');
                hasErrors = true;
            }
        }
        
        // Validate password if changing
        const passwordInput = form.querySelector('input[name="new_password"]');
        const confirmPasswordInput = form.querySelector('input[name="confirm_password"]');
        
        if (passwordInput && passwordInput.value) {
            if (passwordInput.value.length < 6) {
                addFieldError(passwordInput, 'Mật khẩu phải ít nhất 6 ký tự');
                hasErrors = true;
            }
            
            if (confirmPasswordInput && passwordInput.value !== confirmPasswordInput.value) {
                addFieldError(confirmPasswordInput, 'Mật khẩu không khớp');
                hasErrors = true;
            }
        }
        
        return hasErrors;
    }
    
    function addFieldError(field, message) {
        field.classList.add('error');
        
        let errorElement = field.nextElementSibling;
        if (!errorElement || !errorElement.classList.contains('form-error')) {
            errorElement = document.createElement('div');
            errorElement.className = 'form-error';
            field.parentNode.insertBefore(errorElement, field.nextSibling);
        }
        
        errorElement.textContent = message;
    }
    
    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
    
    function isValidPhone(phone) {
        return /^[0-9]{10,11}$/.test(phone);
    }
    
    // =============================================
    // DELETE PROFILE ACTION
    // =============================================
    const deleteProfileBtn = document.querySelector('[data-delete-profile]');
    if (deleteProfileBtn) {
        deleteProfileBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const confirmed = confirm('Bạn có chắc chắn muốn xoá tài khoản này? Hành động này không thể hoàn tác.');
            if (confirmed) {
                const confirmAgain = prompt('Nhập "XÁC NHẬN" để xác nhận xóa tài khoản:');
                if (confirmAgain === 'XÁC NHẬN') {
                    // Submit the delete form or make request
                    if (this.form) {
                        this.form.submit();
                    }
                }
            }
        });
    }
    
    // =============================================
    // POST ACTIONS (DELETE, EDIT)
    // =============================================
    const deletePostBtns = document.querySelectorAll('[data-delete-post]');
    
    deletePostBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const postId = this.dataset.deletePost;
            
            if (confirm('Bạn có chắc chắn muốn xoá bài viết này?')) {
                fetch(`/posts/delete.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ post_id: postId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove the post card from DOM
                        const postCard = this.closest('.post-card');
                        if (postCard) {
                            postCard.style.animation = 'fadeOut 0.3s ease-out';
                            setTimeout(() => postCard.remove(), 300);
                        }
                        showNotification('Bài viết đã được xóa', 'success');
                    } else {
                        showNotification(data.message || 'Lỗi khi xóa bài viết', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Lỗi xảy ra', 'error');
                });
            }
        });
    });
    
    // =============================================
    // STATISTICS ANIMATION
    // =============================================
    const statValues = document.querySelectorAll('.profile-stat-value');
    
    statValues.forEach(statValue => {
        const finalValue = parseInt(statValue.textContent);
        if (!isNaN(finalValue)) {
            animateCounter(statValue, finalValue);
        }
    });
    
    function animateCounter(element, finalValue) {
        let currentValue = 0;
        const increment = Math.ceil(finalValue / 30);
        
        const interval = setInterval(() => {
            currentValue += increment;
            if (currentValue >= finalValue) {
                currentValue = finalValue;
                clearInterval(interval);
            }
            element.textContent = currentValue;
        }, 30);
    }
    
    // =============================================
    // FAVORITE BUTTON TOGGLE
    // =============================================
    const favoriteButtons = document.querySelectorAll('.post-favorite');
    
    favoriteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const postId = this.closest('.post-card').dataset.postId;
            
            fetch('/api/toggle-favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ post_id: postId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.classList.toggle('active');
                }
            })
            .catch(error => console.error('Error:', error));
        });
    });
    
    // =============================================
    // NOTIFICATION HELPER
    // =============================================
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = 'alert alert-' + type;
        notification.innerHTML = `
            <div class="container">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
    
    // =============================================
    // ANIMATION KEYFRAME
    // =============================================
    if (!document.querySelector('style[data-profile]')) {
        const style = document.createElement('style');
        style.setAttribute('data-profile', '1');
        style.textContent = `
            @keyframes fadeOut {
                to {
                    opacity: 0;
                    transform: translateY(10px);
                }
            }
        `;
        document.head.appendChild(style);
    }
    
});
