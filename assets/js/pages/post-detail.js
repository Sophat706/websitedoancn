/**
 * POST DETAIL PAGE JAVASCRIPT
 * Handles image gallery, contact actions, and interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // =============================================
    // IMAGE GALLERY
    // =============================================
    const mainImage = document.querySelector('.main-image img');
    const thumbnails = document.querySelectorAll('.thumbnail');
    
    thumbnails.forEach((thumb, index) => {
        thumb.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Update main image
            const src = this.querySelector('img').src;
            mainImage.src = src;
            
            // Update active thumbnail
            thumbnails.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Set first thumbnail as active
    if (thumbnails.length > 0) {
        thumbnails[0].classList.add('active');
    }
    
    // =============================================
    // IMAGE ZOOM ON HOVER
    // =============================================
    const mainImageContainer = document.querySelector('.main-image');
    if (mainImageContainer) {
        mainImageContainer.addEventListener('mousemove', function(e) {
            const rect = this.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width * 100;
            const y = (e.clientY - rect.top) / rect.height * 100;
            
            mainImage.style.transformOrigin = `${x}% ${y}%`;
        });
    }
    
    // =============================================
    // FAVORITE BUTTON
    // =============================================
    const favoriteBtn = document.querySelector('.favorite-btn');
    if (favoriteBtn) {
        favoriteBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const postId = new URLSearchParams(window.location.search).get('id') || 
                          this.dataset.postId;
            
            if (!postId) return;
            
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
                    const icon = this.querySelector('i');
                    
                    if (this.classList.contains('active')) {
                        icon.classList.remove('far');
                        icon.classList.add('fas');
                        showNotification('Đã thêm vào danh sách yêu thích', 'success');
                    } else {
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                        showNotification('Đã xóa khỏi danh sách yêu thích', 'success');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Lỗi xảy ra', 'error');
            });
        });
    }
    
    // =============================================
    // CONTACT SELLER
    // =============================================
    const contactBtn = document.querySelector('[data-contact-seller]');
    if (contactBtn) {
        contactBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const postId = this.dataset.contactSeller;
            const sellerId = this.dataset.sellerId;
            
            // Open contact modal or redirect to messages
            window.location.href = `/messages/inbox.php?seller_id=${sellerId}&post_id=${postId}`;
        });
    }
    
    // =============================================
    // SHARE POST
    // =============================================
    const shareBtn = document.querySelector('[data-share-post]');
    if (shareBtn) {
        shareBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (navigator.share) {
                navigator.share({
                    title: document.querySelector('.post-detail-title')?.textContent || 'Bài viết',
                    url: window.location.href
                });
            } else {
                // Fallback: copy to clipboard
                const url = window.location.href;
                navigator.clipboard.writeText(url).then(() => {
                    showNotification('Liên kết đã được sao chép', 'success');
                });
            }
        });
    }
    
    // =============================================
    // REPORT POST
    // =============================================
    const reportBtn = document.querySelector('[data-report-post]');
    if (reportBtn) {
        reportBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const reason = prompt('Vui lòng nhập lý do báo cáo:');
            if (reason) {
                const postId = this.dataset.reportPost;
                
                fetch('/api/report-post.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ post_id: postId, reason: reason })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Báo cáo đã được gửi', 'success');
                    } else {
                        showNotification(data.message || 'Lỗi khi gửi báo cáo', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Lỗi xảy ra', 'error');
                });
            }
        });
    }
    
    // =============================================
    // EDIT POST
    // =============================================
    const editBtn = document.querySelector('[data-edit-post]');
    if (editBtn) {
        editBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const postId = this.dataset.editPost;
            window.location.href = `/posts/edit.php?id=${postId}`;
        });
    }
    
    // =============================================
    // DELETE POST
    // =============================================
    const deleteBtn = document.querySelector('[data-delete-post]');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (confirm('Bạn có chắc chắn muốn xóa bài viết này?')) {
                const postId = this.dataset.deletePost;
                
                fetch('/posts/delete.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ post_id: postId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Bài viết đã được xóa', 'success');
                        setTimeout(() => {
                            window.location.href = '/';
                        }, 1500);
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
    }
    
    // =============================================
    // BREADCRUMB NAVIGATION
    // =============================================
    const breadcrumbs = document.querySelectorAll('.breadcrumb a');
    breadcrumbs.forEach(link => {
        link.addEventListener('click', function(e) {
            // Allow normal link behavior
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
    // RELATED POSTS INTERSECTION OBSERVER
    // =============================================
    if ('IntersectionObserver' in window) {
        const relatedPosts = document.querySelectorAll('.related-posts-grid .post-card');
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animation = 'fadeIn 0.5s ease-out';
                    observer.unobserve(entry.target);
                }
            });
        });
        
        relatedPosts.forEach(post => observer.observe(post));
    }
    
});
