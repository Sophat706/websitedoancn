/**
 * AUTH PAGES JAVASCRIPT
 * Shared logic for login, register, forgot-password, reset-password pages
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // =============================================
    // PASSWORD STRENGTH INDICATOR
    // =============================================
    const passwordInput = document.querySelector('input[name="password"]');
    const confirmPasswordInput = document.querySelector('input[name="confirm_password"]');
    const strengthBar = document.querySelector('.strength-bar-fill');
    const strengthText = document.querySelector('.strength-text');
    
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const strength = calculatePasswordStrength(this.value);
            updateStrengthIndicator(strength);
            
            // Update confirm password validation
            if (confirmPasswordInput && confirmPasswordInput.value) {
                validatePasswordMatch();
            }
        });
    }
    
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', validatePasswordMatch);
    }
    
    function calculatePasswordStrength(password) {
        let strength = 0;
        
        if (password.length >= 8) strength++;
        if (password.length >= 12) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[!@#$%^&*]/.test(password)) strength++;
        
        return strength;
    }
    
    function updateStrengthIndicator(strength) {
        if (!strengthBar || !strengthText) return;
        
        let strengthClass = '';
        let strengthLabel = '';
        
        if (strength <= 2) {
            strengthClass = 'weak';
            strengthLabel = 'Mật khẩu yếu';
        } else if (strength <= 4) {
            strengthClass = 'medium';
            strengthLabel = 'Mật khẩu trung bình';
        } else {
            strengthClass = 'strong';
            strengthLabel = 'Mật khẩu mạnh';
        }
        
        strengthBar.className = `strength-bar-fill ${strengthClass}`;
        strengthText.textContent = strengthLabel;
    }
    
    function validatePasswordMatch() {
        if (!passwordInput || !confirmPasswordInput) return;
        
        const match = passwordInput.value === confirmPasswordInput.value;
        
        if (confirmPasswordInput.value) {
            if (match) {
                confirmPasswordInput.classList.remove('error');
            } else {
                confirmPasswordInput.classList.add('error');
            }
        }
    }
    
    // =============================================
    // REMEMBER ME FUNCTIONALITY
    // =============================================
    const rememberCheckbox = document.querySelector('input[name="remember"]');
    const emailInput = document.querySelector('input[name="login"], input[name="email"]');
    
    if (rememberCheckbox && emailInput) {
        // Load saved email if exists
        const savedEmail = localStorage.getItem('remember_email');
        if (savedEmail) {
            emailInput.value = savedEmail;
            rememberCheckbox.checked = true;
        }
        
        // Save email when remember is checked
        rememberCheckbox.addEventListener('change', function() {
            if (this.checked && emailInput.value) {
                localStorage.setItem('remember_email', emailInput.value);
            } else {
                localStorage.removeItem('remember_email');
            }
        });
    }
    
    // =============================================
    // FORM VALIDATION ON SUBMIT
    // =============================================
    const authForm = document.querySelector('.auth-form');
    if (authForm) {
        authForm.addEventListener('submit', function(e) {
            const hasErrors = validateAuthForm(this);
            if (hasErrors) {
                e.preventDefault();
            }
        });
    }
    
    function validateAuthForm(form) {
        let hasErrors = false;
        
        // Validate email field
        const emailInput = form.querySelector('input[name="email"], input[name="login"]');
        if (emailInput && emailInput.value) {
            if (!isValidEmail(emailInput.value)) {
                addFieldError(emailInput, 'Email không hợp lệ');
                hasErrors = true;
            }
        }
        
        // Validate phone field
        const phoneInput = form.querySelector('input[name="phone"]');
        if (phoneInput && phoneInput.value) {
            if (!isValidPhone(phoneInput.value)) {
                addFieldError(phoneInput, 'Số điện thoại không hợp lệ');
                hasErrors = true;
            }
        }
        
        return hasErrors;
    }
    
    function addFieldError(field, message) {
        field.classList.add('error');
        let errorElement = field.nextElementSibling;
        
        if (!errorElement || !errorElement.classList.contains('error-message')) {
            errorElement = document.createElement('div');
            errorElement.className = 'error-message';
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
    // SHOW/HIDE PASSWORD TOGGLE
    // =============================================
    const passwordToggles = document.querySelectorAll('[data-toggle-password]');
    
    passwordToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            
            const fieldId = this.dataset.togglePassword;
            const field = document.getElementById(fieldId);
            
            if (field) {
                if (field.type === 'password') {
                    field.type = 'text';
                    this.classList.add('show');
                } else {
                    field.type = 'password';
                    this.classList.remove('show');
                }
            }
        });
    });
    
    // =============================================
    // RESEND VERIFICATION EMAIL
    // =============================================
    const resendButton = document.querySelector('[data-resend-email]');
    if (resendButton) {
        resendButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            const btn = this;
            const email = this.dataset.resendEmail;
            
            btn.disabled = true;
            btn.textContent = 'Đang gửi...';
            
            fetch('/auth/resend-verification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email: email })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Gửi email xác nhận thành công!', 'success');
                    
                    // Countdown
                    let countdown = 60;
                    btn.textContent = `Gửi lại (${countdown}s)`;
                    
                    const interval = setInterval(() => {
                        countdown--;
                        btn.textContent = `Gửi lại (${countdown}s)`;
                        
                        if (countdown === 0) {
                            clearInterval(interval);
                            btn.disabled = false;
                            btn.textContent = 'Gửi lại email xác nhận';
                        }
                    }, 1000);
                } else {
                    showNotification(data.message || 'Lỗi khi gửi email', 'error');
                    btn.disabled = false;
                    btn.textContent = 'Gửi lại email xác nhận';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Lỗi xảy ra', 'error');
                btn.disabled = false;
                btn.textContent = 'Gửi lại email xác nhận';
            });
        });
    }
    
    // =============================================
    // NOTIFICATION HELPER
    // =============================================
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `auth-success`;
        notification.innerHTML = `
            <i class="fas fa-check-circle"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
    
});
