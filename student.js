/**
 * Real-time Game Status Polling System
 * Handles AJAX polling every 2 seconds to get live game updates
 */

class GameStatusPoller {
    constructor(gameId, options = {}) {
        this.gameId = gameId;
        this.pollInterval = options.pollInterval || 2000; // 2 seconds
        this.maxRetries = options.maxRetries || 3;
        this.retryDelay = options.retryDelay || 5000;
        this.isPolling = false;
        this.retryCount = 0;
        this.lastStatus = null;
        
        // Callbacks
        this.onStatusUpdate = options.onStatusUpdate || this.defaultStatusUpdate;
        this.onError = options.onError || this.defaultError;
        this.onConnectionLost = options.onConnectionLost || this.defaultConnectionLost;
        
        // DOM elements
        this.statusElement = document.getElementById('game-status');
        this.timerElement = document.getElementById('game-timer');
        this.roundElement = document.getElementById('current-round');
        this.progressElement = document.getElementById('progress-bar');
        this.notificationElement = document.getElementById('notification');
        
        this.init();
    }
    
    init() {
        console.log('GameStatusPoller initialized for game:', this.gameId);
        this.startPolling();
        
        // Handle page visibility changes
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.pausePolling();
            } else {
                this.resumePolling();
            }
        });
    }
    
    startPolling() {
        if (this.isPolling) return;
        
        this.isPolling = true;
        this.retryCount = 0;
        console.log('Starting game status polling...');
        
        this.poll();
        this.pollTimer = setInterval(() => {
            this.poll();
        }, this.pollInterval);
    }
    
    pausePolling() {
        console.log('Pausing polling (tab hidden)');
        this.isPolling = false;
        if (this.pollTimer) {
            clearInterval(this.pollTimer);
        }
    }
    
    resumePolling() {
        if (!this.isPolling) {
            console.log('Resuming polling (tab visible)');
            this.startPolling();
        }
    }
    
    stopPolling() {
        console.log('Stopping game status polling');
        this.isPolling = false;
        if (this.pollTimer) {
            clearInterval(this.pollTimer);
            this.pollTimer = null;
        }
    }
    
    async poll() {
        if (!this.isPolling) return;
        
        try {
            const response = await fetch(`check_status.php?game_id=${this.gameId}`, {
                method: 'GET',
                headers: {
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                this.handleStatusUpdate(data.data);
                this.retryCount = 0; // Reset retry count on success
            } else {
                throw new Error(data.message || 'Unknown error');
            }
            
        } catch (error) {
            console.error('Polling error:', error);
            this.handleError(error);
        }
    }
    
    handleStatusUpdate(statusData) {
        // Check if status actually changed
        if (this.lastStatus && this.lastStatus.round_status === statusData.round_status && 
            this.lastStatus.time_remaining === statusData.time_remaining) {
            return; // No change, skip update
        }
        
        this.lastStatus = statusData;
        this.onStatusUpdate(statusData);
        this.updateUI(statusData);
    }
    
    updateUI(data) {
        // Update status display
        if (this.statusElement) {
            this.statusElement.textContent = data.round_status.toUpperCase();
            this.statusElement.className = `status-${data.round_status}`;
        }
        
        // Update timer
        if (this.timerElement) {
            this.timerElement.textContent = data.time_formatted;
            
            // Change color based on time remaining
            if (data.time_remaining < 60) {
                this.timerElement.className = 'timer-critical';
            } else if (data.time_remaining < 300) {
                this.timerElement.className = 'timer-warning';
            } else {
                this.timerElement.className = 'timer-normal';
            }
        }
        
        // Update round display
        if (this.roundElement) {
            this.roundElement.textContent = `${data.current_round}/${data.total_rounds}`;
        }
        
        // Update progress bar
        if (this.progressElement) {
            this.progressElement.style.width = `${data.progress_percent}%`;
            this.progressElement.setAttribute('aria-valuenow', data.progress_percent);
        }
        
        // Show notifications for status changes
        this.showStatusNotification(data);
    }
    
    showStatusNotification(data) {
        if (!this.notificationElement) return;
        
        let message = '';
        let type = 'info';
        
        switch (data.round_status) {
            case 'started':
                message = `Round ${data.current_round} has started! Time remaining: ${data.time_formatted}`;
                type = 'success';
                break;
            case 'paused':
                message = `Round ${data.current_round} has been paused by the teacher.`;
                type = 'warning';
                break;
            case 'ended':
                message = `Round ${data.current_round} has ended.`;
                type = 'info';
                break;
            case 'waiting':
                message = 'Waiting for the teacher to start the next round...';
                type = 'info';
                break;
        }
        
        this.showNotification(message, type);
    }
    
    showNotification(message, type = 'info') {
        if (!this.notificationElement) return;
        
        this.notificationElement.className = `notification notification-${type}`;
        this.notificationElement.textContent = message;
        this.notificationElement.style.display = 'block';
        
        // Auto-hide after 3 seconds
        setTimeout(() => {
            this.notificationElement.style.display = 'none';
        }, 3000);
    }
    
    handleError(error) {
        this.retryCount++;
        
        if (this.retryCount >= this.maxRetries) {
            this.onConnectionLost(error);
            this.stopPolling();
            
            // Try to reconnect after delay
            setTimeout(() => {
                console.log('Attempting to reconnect...');
                this.startPolling();
            }, this.retryDelay);
        } else {
            console.log(`Retry ${this.retryCount}/${this.maxRetries} after error:`, error.message);
        }
    }
    
    // Default callback implementations
    defaultStatusUpdate(data) {
        console.log('Status updated:', data);
    }
    
    defaultError(error) {
        console.error('Game polling error:', error);
        this.showNotification('Connection error. Retrying...', 'error');
    }
    
    defaultConnectionLost(error) {
        console.error('Connection lost:', error);
        this.showNotification('Connection lost. Attempting to reconnect...', 'error');
    }
}

// Utility function to format time
function formatTime(seconds) {
    const minutes = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${minutes}:${secs.toString().padStart(2, '0')}`;
}

// Auto-initialize if game ID is available
document.addEventListener('DOMContentLoaded', function() {
    const gameIdElement = document.getElementById('game-id');
    if (gameIdElement) {
        const gameId = parseInt(gameIdElement.textContent);
        if (gameId > 0) {
            window.gamePoller = new GameStatusPoller(gameId, {
                onStatusUpdate: function(data) {
                    // Custom status update handler
                    console.log('Game status:', data.round_status, 'Time:', data.time_formatted);
                },
                onError: function(error) {
                    console.error('Polling error:', error);
                },
                onConnectionLost: function(error) {
                    console.error('Connection lost:', error);
                    // Use custom alert if available, otherwise fallback to browser alert
                    if (typeof customAlert !== 'undefined') {
                        customAlert('Connection to game server lost. Please refresh the page.', null, 'Connection Lost', '⚠️');
                    } else {
                        alert('Connection to game server lost. Please refresh the page.');
                    }
                }
            });
        }
    }
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = GameStatusPoller;
}
