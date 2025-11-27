/**
 * CREATE POST PAGE JAVASCRIPT
 * Handles image upload, preview, and form submission for post creation
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // =============================================
    // IMAGE UPLOAD & PREVIEW
    // =============================================
    const fileInput = document.querySelector('input[name="images"]');
    const uploadArea = document.querySelector('.image-upload-area');
    const previewContainer = document.querySelector('.image-preview-container');
    
    let selectedFiles = [];
    
    if (uploadArea && fileInput) {
        // Click to upload
        uploadArea.addEventListener('click', function() {
            fileInput.click();
        });
        
        // Drag and drop
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.style.borderColor = 'var(--primary-dark)';
            this.style.backgroundColor = 'rgba(220, 38, 38, 0.2)';
        });
        
        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.style.borderColor = 'var(--primary-color)';
            this.style.backgroundColor = 'var(--primary-light)';
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderColor = 'var(--primary-color)';
            this.style.backgroundColor = 'var(--primary-light)';
            
            const files = e.dataTransfer.files;
            handleFileSelect(files);
        });
        
        // File input change
        fileInput.addEventListener('change', function(e) {
            handleFileSelect(this.files);
        });
    }
    
    function handleFileSelect(files) {
        selectedFiles = [];
        
        Array.from(files).forEach((file, index) => {
            if (file.type.startsWith('image/') && file.size < 10 * 1024 * 1024) {
                selectedFiles.push(file);
            }
        });
        
        displayPreviews();
        updateFileInput();
    }
    
    function displayPreviews() {
        if (!previewContainer) return;
        
        previewContainer.innerHTML = '';
        
        selectedFiles.forEach((file, index) => {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                const div = document.createElement('div');
                div.className = 'image-preview-item';
                div.innerHTML = `
                    <img src="${e.target.result}" alt="Preview ${index + 1}">
                    ${index === 0 ? '<span class="primary-badge"><i class="fas fa-star"></i> Ảnh chính</span>' : ''}
                    <button type="button" class="remove-image" data-index="${index}">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                previewContainer.appendChild(div);
            };
            
            reader.readAsDataURL(file);
        });
    }
    
    function updateFileInput() {
        if (!fileInput) return;
        
        // Create a new DataTransfer object to hold the files
        const dataTransfer = new DataTransfer();
        
        selectedFiles.forEach(file => {
            dataTransfer.items.add(file);
        });
        
        fileInput.files = dataTransfer.files;
    }
    
    // Remove image preview
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-image')) {
            e.preventDefault();
            
            const             <?php
            define('GOOGLE_CLIENT_ID', 'YOUR_ACTUAL_CLIENT_ID');
            define('GOOGLE_CLIENT_SECRET', 'YOUR_ACTUAL_CLIENT_SECRET');btn = e.target.closest('.remove-image');
            const index = parseInt(btn.dataset.index);
            
            selectedFiles.splice(index, 1);
            displayPreviews();
            updateFileInput();
        }
    });
    
    // =============================================
    // FORM VALIDATION
    // ============================================= 
    const createPostForm = document.querySelector('.create-post-form');
    if (createPostForm) {
        createPostForm.addEventListener('submit', function(e) {
            const hasErrors = validateCreatePostForm(this);
            if (hasErrors) {
                e.preventDefault();
            }
        });
    }
    
    function validateCreatePostForm(form) {
        let hasErrors = false;
        
        // Validate title
        const titleInput = form.querySelector('input[name="title"]');
        if (!titleInput.value.trim()) {
            addFormError(titleInput, 'Tiêu đề không được để trống');
            hasErrors = true;
        }
        
        // Validate description
        const descInput = form.querySelector('textarea[name="description"]');
        if (!descInput.value.trim()) {
            addFormError(descInput, 'Mô tả không được để trống');
            hasErrors = true;
        }
        
        // Validate category
        const categoryInput = form.querySelector('select[name="category_id"]');
        if (!categoryInput.value) {
            addFormError(categoryInput, 'Vui lòng chọn danh mục');
            hasErrors = true;
        }
        
        // Validate price if sale type
        const shareType = form.querySelector('input[name="share_type"]:checked');
        if (shareType && shareType.value === 'cheap_sale') {
            const priceInput = form.querySelector('input[name="price"]');
            if (!priceInput.value || parseFloat(priceInput.value) <= 0) {
                addFormError(priceInput, 'Vui lòng nhập giá bán');
                hasErrors = true;
            }
        }
        
        // Validate at least one image
        if (selectedFiles.length === 0) {
            showFormError('Vui lòng tải lên ít nhất một hình ảnh');
            hasErrors = true;
        }
        
        return hasErrors;
    }
    
    function addFormError(field, message) {
        field.classList.add('error');
        
        let errorElement = field.nextElementSibling;
        if (!errorElement || !errorElement.classList.contains('form-error')) {
            errorElement = document.createElement('div');
            errorElement.className = 'form-error';
            field.parentNode.insertBefore(errorElement, field.nextSibling);
        }
        
        errorElement.textContent = message;
    }
    
    function showFormError(message) {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'error-list';
        alertDiv.innerHTML = `<ul><li>${message}</li></ul>`;
        
        const formSection = document.querySelector('.create-post-form');
        if (formSection) {
            formSection.insertBefore(alertDiv, formSection.firstChild);
        }
    }
    
    // =============================================
    // DYNAMIC SHARE TYPE OPTIONS
    // =============================================
    const shareTypeInputs = document.querySelectorAll('input[name="share_type"]');
    const priceGroup = document.querySelector('.form-group[data-field="price"]');
    
    if (shareTypeInputs.length > 0 && priceGroup) {
        shareTypeInputs.forEach(input => {
            input.addEventListener('change', function() {
                if (this.value === 'cheap_sale') {
                    priceGroup.style.display = 'block';
                    priceGroup.querySelector('input').required = true;
                } else {
                    priceGroup.style.display = 'none';
                    priceGroup.querySelector('input').required = false;
                }
            });
        });
        
        // Check initial state
        const checkedType = document.querySelector('input[name="share_type"]:checked');
        if (checkedType && checkedType.value === 'cheap_sale') {
            priceGroup.style.display = 'block';
        } else {
            priceGroup.style.display = 'none';
        }
    }
    
    // =============================================
    // LIVE CHARACTER COUNT
    // =============================================
    const descriptionInput = document.querySelector('textarea[name="description"]');
    const maxChars = 5000;
    
    if (descriptionInput) {
        const charCountDisplay = document.createElement('small');
        charCountDisplay.className = 'char-count';
        charCountDisplay.style.display = 'block';
        charCountDisplay.style.marginTop = 'var(--spacing-xs)';
        charCountDisplay.style.color = 'var(--text-secondary)';
        descriptionInput.parentNode.appendChild(charCountDisplay);
        
        descriptionInput.addEventListener('input', function() {
            const remaining = maxChars - this.value.length;
            charCountDisplay.textContent = `${this.value.length}/${maxChars} ký tự`;
            
            if (remaining < 100) {
                charCountDisplay.style.color = 'var(--warning-color)';
            } else {
                charCountDisplay.style.color = 'var(--text-secondary)';
            }
        });
        
        // Initial count
        charCountDisplay.textContent = `0/${maxChars} ký tự`;
    }
    
    // =============================================
    // SUBMIT BUTTON STATE
    // =============================================
    const submitBtn = document.querySelector('[type="submit"]');
    if (submitBtn) {
        createPostForm.addEventListener('submit', function() {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang đăng bài...';
        });
    }
    
    // =============================================
    // CURRENT IMAGES DELETE TOGGLE (EDIT PAGE)
    // =============================================
    setupDeleteCheckboxes();
    setupShareTypeToggle();
});

/**
 * Setup delete checkbox toggle for current images
 */
function setupDeleteCheckboxes() {
    document.querySelectorAll('.delete-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const item = this.closest('.current-image-item');
            if (item) {
                if (this.checked) {
                    item.classList.add('marked-delete');
                } else {
                    item.classList.remove('marked-delete');
                }
            }
        });
    });
}

/**
 * Setup share type toggle for price field
 */
function setupShareTypeToggle() {
    const shareTypeSelect = document.getElementById('shareType');
    if (shareTypeSelect) {
        shareTypeSelect.addEventListener('change', function() {
            const priceGroup = document.getElementById('priceGroup');
            if (priceGroup) {
                priceGroup.style.display = this.value === 'cheap_sale' ? 'block' : 'none';
            }
        });
    }
}

/**
 * Legacy function for backward compatibility
 */
function toggleDeleteMark(checkbox) {
    const item = checkbox.closest('.current-image-item');
    if (item) {
        if (checkbox.checked) {
            item.classList.add('marked-delete');
        } else {
            item.classList.remove('marked-delete');
        }
    }
}
