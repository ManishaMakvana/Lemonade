/**
 * Custom Modal System for Lemonade Cashflow Game
 * Replaces browser alert(), confirm(), and prompt() with styled modals
 * 
 * Usage:
 * - customAlert(message, callback, title, icon)
 * - customConfirm(message, callbackYes, callbackNo, title, icon)
 * - customPrompt(message, placeholder, callback, title, icon)
 * - customDeleteConfirm(message, callbackYes, callbackNo, title, icon)
 */

// CSS Styles (will be injected into the page)
const modalCSS = `
<style id="custom-modal-styles">
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.modal-overlay.active {
    opacity: 1;
    visibility: visible;
}

.modal-container {
    background: white;
    border-radius: 16px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    max-width: 90vw;
    max-height: 90vh;
    width: 500px;
    transform: scale(0.7) translateY(-50px);
    transition: all 0.3s ease;
    overflow: hidden;
}

.modal-overlay.active .modal-container {
    transform: scale(1) translateY(0);
}

.modal-header {
    background: linear-gradient(135deg, #FFD60A 0%, #FFC107 100%);
    padding: 20px 24px;
    border-bottom: 1px solid #e5e7eb;
    position: relative;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 700;
    color: #1f2937;
    display: flex;
    align-items: center;
}

.modal-header .modal-icon {
    font-size: 1.5rem;
    margin-right: 12px;
}

.modal-close {
    position: absolute;
    top: 16px;
    right: 20px;
    background: none;
    border: none;
    font-size: 1.5rem;
    color: #6b7280;
    cursor: pointer;
    padding: 4px;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.modal-close:hover {
    background: rgba(0, 0, 0, 0.1);
    color: #374151;
}

.modal-body {
    padding: 24px;
    color: #374151;
    line-height: 1.6;
}

.modal-input {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    font-size: 1rem;
    margin-top: 12px;
    transition: border-color 0.2s ease;
    box-sizing: border-box;
}

.modal-input:focus {
    outline: none;
    border-color: #FFD60A;
    box-shadow: 0 0 0 3px rgba(255, 214, 10, 0.1);
}

.modal-footer {
    padding: 20px 24px;
    background: #f9fafb;
    border-top: 1px solid #e5e7eb;
    display: flex;
    gap: 12px;
    justify-content: flex-end;
}

.modal-btn {
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
    min-width: 80px;
}

.modal-btn-primary {
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    color: white;
}

.modal-btn-primary:hover {
    background: linear-gradient(135deg, #047857 0%, #065f46 100%);
    transform: translateY(-1px);
}

.modal-btn-secondary {
    background: #6b7280;
    color: white;
}

.modal-btn-secondary:hover {
    background: #4b5563;
    transform: translateY(-1px);
}

.modal-btn-danger {
    background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
    color: white;
}

.modal-btn-danger:hover {
    background: linear-gradient(135deg, #b91c1c 0%, #991b1b 100%);
    transform: translateY(-1px);
}

.modal-btn:active {
    transform: translateY(0);
}

.modal-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none !important;
}

@media (max-width: 640px) {
    .modal-container {
        width: 95vw;
        margin: 20px;
    }
    
    .modal-header, .modal-body, .modal-footer {
        padding: 16px;
    }
    
    .modal-footer {
        flex-direction: column;
    }
    
    .modal-btn {
        width: 100%;
    }
}
</style>
`;

// HTML Structure (will be injected into the page)
const modalHTML = `
<div id="customModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">
                    <span id="modalIcon" class="modal-icon">ℹ️</span>
                    <span id="modalTitleText">Information</span>
                </h3>
                <button class="modal-close" onclick="CustomModal.close()">&times;</button>
            </div>
            <div class="modal-body">
                <p id="modalMessage">This is a modal message.</p>
                <input type="text" id="modalInput" class="modal-input" placeholder="Enter text here..." style="display: none;">
            </div>
            <div class="modal-footer" id="modalFooter">
                <!-- Buttons will be dynamically inserted here -->
            </div>
        </div>
    </div>
</div>
`;

class CustomModal {
    constructor() {
        this.modal = null;
        this.title = null;
        this.icon = null;
        this.message = null;
        this.input = null;
        this.footer = null;
        this.isOpen = false;
        this.init();
    }
    
    init() {
        // Inject CSS if not already present
        if (!document.getElementById('custom-modal-styles')) {
            document.head.insertAdjacentHTML('beforeend', modalCSS);
        }
        
        // Inject HTML if not already present
        if (!document.getElementById('customModal')) {
            document.body.insertAdjacentHTML('beforeend', modalHTML);
        }
        
        // Get references to elements
        this.modal = document.getElementById('customModal');
        this.title = document.getElementById('modalTitleText');
        this.icon = document.getElementById('modalIcon');
        this.message = document.getElementById('modalMessage');
        this.input = document.getElementById('modalInput');
        this.footer = document.getElementById('modalFooter');
        
        // Set up event listeners
        this.setupEventListeners();
    }
    
    setupEventListeners() {
        // Close modal when clicking overlay
        this.modal.addEventListener('click', (e) => {
            if (e.target === this.modal) {
                this.close();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
            }
        });
        
        // Handle Enter key in prompt input
        this.input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const okBtn = this.footer.querySelector('.modal-btn-primary');
                if (okBtn) okBtn.click();
            }
        });
    }
    
    show(config) {
        // Set modal content
        this.title.textContent = config.title || 'Information';
        this.icon.textContent = config.icon || 'ℹ️';
        this.message.textContent = config.message || '';
        
        // Show/hide input field
        if (config.showInput) {
            this.input.style.display = 'block';
            this.input.value = config.inputValue || '';
            this.input.placeholder = config.inputPlaceholder || 'Enter text here...';
            this.input.focus();
        } else {
            this.input.style.display = 'none';
        }
        
        // Create buttons
        this.footer.innerHTML = '';
        config.buttons.forEach(button => {
            const btn = document.createElement('button');
            btn.className = `modal-btn ${button.class}`;
            btn.textContent = button.text;
            btn.onclick = button.onclick;
            if (button.disabled) btn.disabled = true;
            this.footer.appendChild(btn);
        });
        
        // Show modal
        this.modal.classList.add('active');
        this.isOpen = true;
        
        // Focus first button or input
        if (config.showInput) {
            setTimeout(() => this.input.focus(), 100);
        } else {
            const firstBtn = this.footer.querySelector('.modal-btn');
            if (firstBtn) {
                setTimeout(() => firstBtn.focus(), 100);
            }
        }
    }
    
    close() {
        this.modal.classList.remove('active');
        this.isOpen = false;
    }
    
    static close() {
        if (window.customModalInstance) {
            window.customModalInstance.close();
        }
    }
}

// Initialize modal system when DOM is ready
let customModalInstance;

function initCustomModals() {
    if (!customModalInstance) {
        customModalInstance = new CustomModal();
        window.customModalInstance = customModalInstance;
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCustomModals);
} else {
    initCustomModals();
}

// Global functions to replace browser popups
window.customAlert = function(message, callback = null, title = 'Information', icon = 'ℹ️') {
    if (!customModalInstance) initCustomModals();
    
    customModalInstance.show({
        title: title,
        icon: icon,
        message: message,
        showInput: false,
        buttons: [{
            text: 'OK',
            class: 'modal-btn-primary',
            onclick: () => {
                customModalInstance.close();
                if (callback) callback();
            }
        }]
    });
};

window.customConfirm = function(message, callbackYes = null, callbackNo = null, title = 'Confirmation', icon = '❓') {
    if (!customModalInstance) initCustomModals();
    
    customModalInstance.show({
        title: title,
        icon: icon,
        message: message,
        showInput: false,
        buttons: [{
            text: 'Cancel',
            class: 'modal-btn-secondary',
            onclick: () => {
                customModalInstance.close();
                if (callbackNo) callbackNo();
            }
        }, {
            text: 'Confirm',
            class: 'modal-btn-primary',
            onclick: () => {
                customModalInstance.close();
                if (callbackYes) callbackYes();
            }
        }]
    });
};

window.customPrompt = function(message, placeholder = 'Enter text here...', callback = null, title = 'Input Required', icon = '✏️') {
    if (!customModalInstance) initCustomModals();
    
    customModalInstance.show({
        title: title,
        icon: icon,
        message: message,
        showInput: true,
        inputPlaceholder: placeholder,
        buttons: [{
            text: 'Cancel',
            class: 'modal-btn-secondary',
            onclick: () => {
                customModalInstance.close();
                if (callback) callback(null);
            }
        }, {
            text: 'OK',
            class: 'modal-btn-primary',
            onclick: () => {
                const value = document.getElementById('modalInput').value;
                customModalInstance.close();
                if (callback) callback(value);
            }
        }]
    });
};

// Special function for delete confirmations with red styling
window.customDeleteConfirm = function(message, callbackYes = null, callbackNo = null, title = 'Delete Confirmation', icon = '🗑️') {
    if (!customModalInstance) initCustomModals();
    
    customModalInstance.show({
        title: title,
        icon: icon,
        message: message,
        showInput: false,
        buttons: [{
            text: 'Cancel',
            class: 'modal-btn-secondary',
            onclick: () => {
                customModalInstance.close();
                if (callbackNo) callbackNo();
            }
        }, {
            text: 'Delete',
            class: 'modal-btn-danger',
            onclick: () => {
                customModalInstance.close();
                if (callbackYes) callbackYes();
            }
        }]
    });
};

// Close modal function (global access)
window.closeModal = function() {
    if (customModalInstance) {
        customModalInstance.close();
    }
};

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        customAlert: window.customAlert,
        customConfirm: window.customConfirm,
        customPrompt: window.customPrompt,
        customDeleteConfirm: window.customDeleteConfirm,
        closeModal: window.closeModal
    };
}
