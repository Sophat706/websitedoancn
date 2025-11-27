// User Transactions/Requests Page Script

document.addEventListener('DOMContentLoaded', function() {
    initializeTransactions();
});

function initializeTransactions() {
    // Setup tab switching
    setupTabs();

    // Setup action buttons
    setupActionButtons();

    // Setup request handling
    setupRequestHandling();
}

/**
 * Setup tab switching
 */
function setupTabs() {
    const tabs = document.querySelectorAll('.tab-btn');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const tabName = this.dataset.tab;
            switchTab(tabName);
        });
    });
}

/**
 * Switch tab
 */
function switchTab(tabName) {
    // Update URL
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tabName);
    window.location.href = url.toString();
}

/**
 * Setup action buttons
 */
function setupActionButtons() {
    const buttons = document.querySelectorAll('.action-btn');
    
    buttons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const action = this.dataset.action;
            const requestId = this.closest('.transaction-item').dataset.requestId;
            
            if (action === 'accept') {
                acceptRequest(requestId);
            } else if (action === 'reject') {
                rejectRequest(requestId);
            } else if (action === 'complete') {
                completeRequest(requestId);
            } else if (action === 'view') {
                viewRequestDetails(requestId);
            } else if (action === 'contact') {
                contactSeller(requestId);
            }
        });
    });
}

/**
 * Setup request handling
 */
function setupRequestHandling() {
    const modals = document.querySelectorAll('.request-modal');
    
    modals.forEach(modal => {
        const closeBtn = modal.querySelector('.modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                modal.classList.remove('active');
            });
        }

        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                modal.classList.remove('active');
            }
        });
    });
}

/**
 * Accept request
 */
function acceptRequest(requestId) {
    if (confirm('Bạn có chắc chắn muốn chấp nhận yêu cầu này?')) {
        performAction(requestId, 'accept');
    }
}

/**
 * Reject request
 */
function rejectRequest(requestId) {
    if (confirm('Bạn có chắc chắn muốn từ chối yêu cầu này?')) {
        performAction(requestId, 'reject');
    }
}

/**
 * Complete request
 */
function completeRequest(requestId) {
    if (confirm('Bạn có chắc chắn muốn đánh dấu giao dịch này là hoàn thành?')) {
        performAction(requestId, 'complete');
    }
}

/**
 * Perform action on request
 */
function performAction(requestId, action) {
    fetch(`${SITE_URL}/user/transactions.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `request_id=${requestId}&action=${action}`
    })
    .then(response => response.text())
    .then(() => {
        showNotification(
            action === 'accept' ? 'Đã chấp nhận yêu cầu' :
            action === 'reject' ? 'Đã từ chối yêu cầu' :
            'Đã đánh dấu hoàn thành',
            'success'
        );
        setTimeout(() => {
            location.reload();
        }, 1000);
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Có lỗi xảy ra', 'error');
    });
}

/**
 * View request details
 */
function viewRequestDetails(requestId) {
    fetch(`${SITE_URL}/api/get-request-details.php?id=${requestId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const modal = document.querySelector('.request-modal');
                if (modal) {
                    updateModal(modal, data.request);
                    modal.classList.add('active');
                }
            }
        })
        .catch(error => console.error('Error:', error));
}

/**
 * Update modal with request details
 */
function updateModal(modal, request) {
    const modalBody = modal.querySelector('.modal-body');
    modalBody.innerHTML = `
        <div style="margin-bottom: 1rem;">
            <h3>${request.title}</h3>
            <p style="color: var(--text-secondary); margin-top: 0.5rem;">${request.message}</p>
        </div>
        <div style="background: var(--bg-light); padding: 1rem; border-radius: 0.5rem;">
            <div style="margin-bottom: 0.75rem;">
                <span style="color: var(--text-secondary); font-size: 0.875rem;">Trạng thái:</span>
                <span class="transaction-status status-${request.status}">${getStatusText(request.status)}</span>
            </div>
            <div style="margin-bottom: 0.75rem;">
                <span style="color: var(--text-secondary); font-size: 0.875rem;">Từ:</span>
                <span style="font-weight: 500;">${request.sender_name}</span>
            </div>
            <div>
                <span style="color: var(--text-secondary); font-size: 0.875rem;">Ngày yêu cầu:</span>
                <span style="font-weight: 500;">${formatDate(request.created_at)}</span>
            </div>
        </div>
    `;
}

/**
 * Get status text
 */
function getStatusText(status) {
    const texts = {
        'pending': 'Chờ duyệt',
        'accepted': 'Đã chấp nhận',
        'rejected': 'Đã từ chối',
        'completed': 'Hoàn thành'
    };
    return texts[status] || status;
}

/**
 * Format date
 */
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString('vi-VN', options);
}

/**
 * Contact seller
 */
function contactSeller(requestId) {
    // Redirect to messaging or contact page
    window.location.href = `${SITE_URL}/user/contact.php?request_id=${requestId}`;
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.style.cssText = `
        position: fixed;
        bottom: 20px;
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
