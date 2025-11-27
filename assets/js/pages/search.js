/**
 * SEARCH & LISTING PAGE JAVASCRIPT
 * Handles filtering, sorting, and view toggle
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // =============================================
    // FILTER HANDLING
    // =============================================
    const filterForm = document.querySelector('.search-filters');
    const filterSections = document.querySelectorAll('.filter-section');
    
    // Collapse/Expand filter sections
    filterSections.forEach(section => {
        const title = section.querySelector('.filter-title');
        if (title) {
            title.addEventListener('click', function() {
                const group = this.nextElementSibling;
                if (group) {
                    group.style.display = group.style.display === 'none' ? 'flex' : 'none';
                    
                    const toggle = this.querySelector('.filter-toggle');
                    if (toggle) {
                        toggle.classList.toggle('rotated');
                    }
                }
            });
        }
    });
    
    // Apply filters on change
    const filterInputs = document.querySelectorAll('.filter-option input, .filter-range input, .sort-group select');
    filterInputs.forEach(input => {
        input.addEventListener('change', applyFilters);
    });
    
    // =============================================
    // APPLY FILTERS
    // =============================================
    function applyFilters() {
        const params = new URLSearchParams();
        
        // Category filters
        const categoryCheckboxes = document.querySelectorAll('input[name="category"]:checked');
        categoryCheckboxes.forEach(cb => {
            params.append('category', cb.value);
        });
        
        // Condition filters
        const conditionCheckboxes = document.querySelectorAll('input[name="condition"]:checked');
        conditionCheckboxes.forEach(cb => {
            params.append('condition', cb.value);
        });
        
        // Share type filters
        const shareTypeCheckboxes = document.querySelectorAll('input[name="share_type"]:checked');
        shareTypeCheckboxes.forEach(cb => {
            params.append('share_type', cb.value);
        });
        
        // Price range
        const minPrice = document.querySelector('input[name="min_price"]');
        const maxPrice = document.querySelector('input[name="max_price"]');
        
        if (minPrice && minPrice.value) {
            params.append('min_price', minPrice.value);
        }
        if (maxPrice && maxPrice.value) {
            params.append('max_price', maxPrice.value);
        }
        
        // Search query
        const searchQuery = document.querySelector('input[name="q"]');
        if (searchQuery && searchQuery.value) {
            params.append('q', searchQuery.value);
        }
        
        // Sort
        const sortSelect = document.querySelector('select[name="sort"]');
        if (sortSelect && sortSelect.value) {
            params.append('sort', sortSelect.value);
        }
        
        // Update URL and reload
        const newUrl = window.location.pathname + '?' + params.toString();
        window.history.replaceState({ path: newUrl }, '', newUrl);
        
        // Update results (you can use fetch to load without full page reload)
        loadResults(params);
    }
    
    // =============================================
    // LOAD RESULTS WITH AJAX
    // =============================================
    function loadResults(params) {
        const resultsContainer = document.querySelector('.search-results');
        if (!resultsContainer) return;
        
        // Show loading state
        resultsContainer.style.opacity = '0.5';
        
        // In a real application, you would make an AJAX request here
        // For now, we'll just reload the page
        // fetch(`/api/search.php?${params}`)
        //     .then(response => response.json())
        //     .then(data => {
        //         updateResults(data);
        //         resultsContainer.style.opacity = '1';
        //     });
    }
    
    // =============================================
    // CLEAR FILTERS
    // =============================================
    const clearFiltersBtn = document.querySelector('[data-clear-filters]');
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Clear all checkboxes and inputs
            document.querySelectorAll('.filter-option input').forEach(input => {
                input.checked = false;
            });
            
            document.querySelectorAll('.filter-range input').forEach(input => {
                input.value = '';
            });
            
            // Go to clean search page
            window.location.href = window.location.pathname;
        });
    }
    
    // =============================================
    // VIEW TOGGLE (GRID/LIST)
    // =============================================
    const viewToggleBtns = document.querySelectorAll('.view-toggle button');
    const searchResults = document.querySelector('.search-results');
    
    viewToggleBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Update active state
            viewToggleBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Toggle view
            const view = this.dataset.view;
            if (view === 'list' && searchResults) {
                searchResults.classList.add('list-view');
            } else if (searchResults) {
                searchResults.classList.remove('list-view');
            }
            
            // Save preference
            localStorage.setItem('search_view', view);
        });
    });
    
    // Load saved view preference
    const savedView = localStorage.getItem('search_view') || 'grid';
    const savedViewBtn = document.querySelector(`.view-toggle button[data-view="${savedView}"]`);
    if (savedViewBtn) {
        savedViewBtn.click();
    }
    
    // =============================================
    // SORT DROPDOWN
    // =============================================
    const sortSelect = document.querySelector('select[name="sort"]');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            applyFilters();
        });
    }
    
    // =============================================
    // FAVORITE TOGGLE
    // =============================================
    const favoriteButtons = document.querySelectorAll('.post-favorite');
    
    favoriteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const card = this.closest('.post-card');
            const postId = card.dataset.postId || this.dataset.postId;
            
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
    // POST CARD CLICK
    // =============================================
    const postCards = document.querySelectorAll('.post-card');
    
    postCards.forEach(card => {
        // Don't navigate if clicking on favorite button
        card.addEventListener('click', function(e) {
            if (e.target.closest('.post-favorite')) {
                return;
            }
            
            const postId = card.dataset.postId;
            const link = card.querySelector('a[href*="detail"]');
            
            if (link) {
                window.location.href = link.href;
            } else if (postId) {
                window.location.href = `/posts/detail.php?id=${postId}`;
            }
        });
    });
    
    // =============================================
    // PRICE RANGE VALIDATION
    // =============================================
    const minPriceInput = document.querySelector('input[name="min_price"]');
    const maxPriceInput = document.querySelector('input[name="max_price"]');
    
    if (minPriceInput && maxPriceInput) {
        const validatePriceRange = function() {
            const min = parseFloat(minPriceInput.value) || 0;
            const max = parseFloat(maxPriceInput.value) || 0;
            
            if (max > 0 && min > max) {
                minPriceInput.value = max;
            }
        };
        
        minPriceInput.addEventListener('change', validatePriceRange);
        maxPriceInput.addEventListener('change', validatePriceRange);
    }
    
    // =============================================
    // FILTER TAGS DISPLAY
    // =============================================
    function updateFilterTags() {
        const tagsContainer = document.querySelector('.filter-tags');
        if (!tagsContainer) return;
        
        tagsContainer.innerHTML = '';
        
        const activeFilters = [];
        
        // Collect active filters
        document.querySelectorAll('.filter-option input:checked').forEach(input => {
            activeFilters.push(input.value);
        });
        
        // Display tags
        activeFilters.forEach(filter => {
            const tag = document.createElement('div');
            tag.className = 'filter-tag';
            tag.innerHTML = `
                ${filter}
                <button type="button" data-remove-filter="${filter}">×</button>
            `;
            tagsContainer.appendChild(tag);
        });
        
        // Remove filter on tag close
        document.querySelectorAll('[data-remove-filter]').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                
                const filterValue = this.dataset.removeFilter;
                const checkbox = document.querySelector(`input[value="${filterValue}"]:checked`);
                
                if (checkbox) {
                    checkbox.checked = false;
                    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    }
    
    // Update tags when filters change
    document.querySelectorAll('.filter-option input').forEach(input => {
        input.addEventListener('change', updateFilterTags);
    });
    
    // =============================================
    // INTERSECTION OBSERVER FOR LAZY IMAGES
    // =============================================
    if ('IntersectionObserver' in window) {
        const images = document.querySelectorAll('.post-image-wrapper img');
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.style.opacity = '1';
                    observer.unobserve(img);
                }
            });
        });
        
        images.forEach(img => observer.observe(img));
    }
    
});
