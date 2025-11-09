// OSAS-UI JavaScript Utilities
class OsasUI {
    // Modal functions
    static showModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    static hideModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    static hideAllModals() {
        document.querySelectorAll('.osas-modal-overlay').forEach(modal => {
            modal.classList.remove('active');
        });
        document.body.style.overflow = '';
    }

    // Toast notification system
    static toast(message, type = 'info', duration = 5000) {
        const toast = document.createElement('div');
        toast.className = `osas-toast osas-toast-${type}`;
        toast.innerHTML = `
            <div class="osas-toast-content">
                <i class="osas-toast-icon ${this.getToastIcon(type)}"></i>
                <span>${message}</span>
            </div>
            <button class="osas-toast-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        `;

        // Add styles if not already added
        if (!document.querySelector('#osas-toast-styles')) {
            const styles = document.createElement('style');
            styles.id = 'osas-toast-styles';
            styles.textContent = `
                .osas-toast-container {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 9999;
                    max-width: 400px;
                }
                .osas-toast {
                    background: var(--osas-white);
                    border-radius: var(--osas-border-radius);
                    box-shadow: var(--osas-shadow-xl);
                    padding: var(--osas-space-4);
                    margin-bottom: var(--osas-space-3);
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    animation: osas-slideInRight 0.3s ease;
                    border-left: 4px solid var(--osas-primary);
                }
                .osas-toast-success { border-left-color: var(--osas-success); }
                .osas-toast-warning { border-left-color: var(--osas-warning); }
                .osas-toast-danger { border-left-color: var(--osas-danger); }
                .osas-toast-content {
                    display: flex;
                    align-items: center;
                    gap: var(--osas-space-3);
                    flex: 1;
                }
                .osas-toast-close {
                    background: none;
                    border: none;
                    color: var(--osas-gray-500);
                    cursor: pointer;
                    padding: var(--osas-space-1);
                }
            `;
            document.head.appendChild(styles);
        }

        // Create container if not exists
        let container = document.querySelector('.osas-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'osas-toast-container';
            document.body.appendChild(container);
        }

        container.appendChild(toast);

        // Auto remove after duration
        setTimeout(() => {
            if (toast.parentElement) {
                toast.remove();
            }
        }, duration);
    }

    static getToastIcon(type) {
        const icons = {
            success: 'fas fa-check-circle',
            warning: 'fas fa-exclamation-triangle',
            danger: 'fas fa-times-circle',
            info: 'fas fa-info-circle'
        };
        return icons[type] || icons.info;
    }

    // Form validation
    static validateForm(form) {
        const inputs = form.querySelectorAll('[required]');
        let isValid = true;

        inputs.forEach(input => {
            if (!input.value.trim()) {
                input.classList.add('is-invalid');
                isValid = false;
            } else {
                input.classList.remove('is-invalid');
            }
        });

        return isValid;
    }

    // Loading states
    static setLoading(element, isLoading = true) {
        if (isLoading) {
            element.setAttribute('data-original-text', element.innerHTML);
            element.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            element.disabled = true;
        } else {
            const originalText = element.getAttribute('data-original-text');
            if (originalText) {
                element.innerHTML = originalText;
            }
            element.disabled = false;
        }
    }

    // Confirmation dialog
    static confirm(message, callback) {
        const modal = document.createElement('div');
        modal.className = 'osas-modal-overlay active';
        modal.innerHTML = `
            <div class="osas-modal-content">
                <div class="osas-modal-header">
                    <h3 class="osas-modal-title">Confirm Action</h3>
                </div>
                <div class="osas-modal-body">
                    <p>${message}</p>
                    <div class="osas-d-flex osas-gap-3 osas-mt-4">
                        <button class="osas-btn osas-btn-primary osas-btn-block" onclick="OsasUI.confirmCallback(true)">
                            Confirm
                        </button>
                        <button class="osas-btn osas-btn-secondary osas-btn-block" onclick="OsasUI.confirmCallback(false)">
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        OsasUI.confirmCallback = (result) => {
            modal.remove();
            if (callback) callback(result);
        };
    }

    // Auto-initialize components
    static init() {
        // Close modals on outside click
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('osas-modal-overlay')) {
                OsasUI.hideAllModals();
            }
        });

        // Close modals on ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                OsasUI.hideAllModals();
            }
        });

        // Auto-validate forms
        document.addEventListener('submit', (e) => {
            if (e.target.classList.contains('osas-validate')) {
                if (!OsasUI.validateForm(e.target)) {
                    e.preventDefault();
                    OsasUI.toast('Please fill in all required fields', 'warning');
                }
            }
        });

        console.log('OSAS-UI initialized');
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    OsasUI.init();
});

// Export for module use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = OsasUI;
}