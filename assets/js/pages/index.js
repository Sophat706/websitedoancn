// Home Page (Index) JavaScript

document.addEventListener('DOMContentLoaded', function() {
    setupFavoriteButtons();
});

/**
 * Setup favorite button functionality
 */
function setupFavoriteButtons() {
    document.querySelectorAll('.favorite-btn').forEach(btn => {
        const postId = btn.getAttribute('data-post-id');
        
        // Check if this post is already favorited
        checkFavoriteStatus(postId, btn);
        
        // Add click handler
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            toggleFavorite(postId, this);
        });
    });
}

/**
 * Check if a post is favorited
 */
function checkFavoriteStatus(postId, btn) {
    fetch(SITE_URL + '/api/toggle-favorite.php?action=check&post_id=' + postId)
        .then(response => response.json())
        .then(data => {
            if (data.is_favorite) {
                btn.classList.add('active');
                btn.innerHTML = '<i class="fas fa-heart"></i>';
            } else {
                btn.classList.remove('active');
                btn.innerHTML = '<i class="far fa-heart"></i>';
            }
        })
        .catch(err => console.log('Error checking favorite status:', err));
}

/**
 * Toggle favorite status for a post
 */
function toggleFavorite(postId, btn) {
    const isActive = btn.classList.contains('active');
    
    fetch(SITE_URL + '/api/toggle-favorite.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            post_id: postId,
            action: isActive ? 'remove' : 'add'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (isActive) {
                btn.classList.remove('active');
                btn.innerHTML = '<i class="far fa-heart"></i>';
            } else {
                btn.classList.add('active');
                btn.innerHTML = '<i class="fas fa-heart"></i>';
            }
        } else if (data.message === 'not_logged_in') {
            // Redirect to login if not authenticated
            window.location.href = SITE_URL + '/auth/login.php?redirect=' + encodeURIComponent(window.location.href);
        }
    })
    .catch(err => console.log('Error toggling favorite:', err));
}
