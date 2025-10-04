<?php
require_once 'config.php';
require_once 'functions.php';

// Ensure only teachers can access
requireRole('teacher');

$gameId = intval($_GET['game_id'] ?? 0);
$teacherId = getUserId();
$db = getDB();

// Verify game belongs to teacher
$stmt = $db->prepare("SELECT * FROM games WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $gameId, $teacherId);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();

if (!$game) {
    $_SESSION['error'] = 'Game not found or access denied';
    header('Location: teacher_dashboard.php');
    exit;
}

// Get current game status
$stmt = $db->prepare("SELECT * FROM game_status WHERE game_id = ?");
$stmt->bind_param("i", $gameId);
$stmt->execute();
$gameStatus = $stmt->get_result()->fetch_assoc();

if (!$gameStatus) {
    // Initialize game status if it doesn't exist
    $stmt = $db->prepare("INSERT INTO game_status (game_id, round_status, total_rounds) VALUES (?, 'waiting', ?)");
    $stmt->bind_param("ii", $gameId, $game['total_rounds']);
    $stmt->execute();
    
    $gameStatus = [
        'round_status' => 'waiting',
        'current_round' => 0,
        'total_rounds' => $game['total_rounds'],
        'time_remaining' => 0
    ];
}

// Get team count
$stmt = $db->prepare("SELECT COUNT(*) as team_count FROM teams WHERE game_id = ?");
$stmt->bind_param("i", $gameId);
$stmt->execute();
$teamCount = $stmt->get_result()->fetch_assoc()['team_count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control Panel - <?php echo htmlspecialchars($game['server_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .status-waiting { @apply bg-gray-100 text-gray-700; }
        .status-started { @apply bg-green-100 text-green-700; }
        .status-paused { @apply bg-yellow-100 text-yellow-700; }
        .status-ended { @apply bg-red-100 text-red-700; }
        
        .btn-primary { @apply bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-300; }
        .btn-success { @apply bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-300; }
        .btn-warning { @apply bg-yellow-500 hover:bg-yellow-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-300; }
        .btn-danger { @apply bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-300; }
        
        .btn:disabled { @apply opacity-50 cursor-not-allowed; }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: bold;
            display: none;
        }
        .notification-success { @apply bg-green-500 text-white; }
        .notification-error { @apply bg-red-500 text-white; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    
    <!-- Notification Area -->
    <div id="notification" class="notification"></div>
    
    <!-- Header -->
    <header class="bg-yellow-400 px-6 py-4 shadow-lg">
        <div class="flex justify-between items-center">
            <div class="flex items-center">
                <span class="text-2xl mr-3">🎮</span>
                <h1 class="text-2xl font-bold text-gray-900">Teacher Control Panel</h1>
                <span class="ml-4 text-lg text-gray-700"><?php echo htmlspecialchars($game['server_name']); ?></span>
            </div>
            <div class="flex items-center gap-4">
                <span class="bg-green-500 text-white px-4 py-2 rounded-lg font-bold">TEACHER</span>
                <a href="teacher_dashboard.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-medium transition">← Dashboard</a>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition">Logout</a>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        
        <!-- Game Status Overview -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            
            <!-- Status Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Current Status</h3>
                <div id="status-display" class="px-3 py-2 rounded-lg font-bold text-sm <?php echo 'status-' . $gameStatus['round_status']; ?>">
                    <?php echo strtoupper($gameStatus['round_status']); ?>
                </div>
            </div>
            
            <!-- Timer Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Time Remaining</h3>
                <div id="timer-display" class="px-3 py-2 rounded-lg font-mono text-lg font-bold bg-gray-500 text-white">
                    <?php echo formatTime($gameStatus['time_remaining']); ?>
                </div>
            </div>
            
            <!-- Round Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Round</h3>
                <div id="round-display" class="text-2xl font-bold text-gray-800">
                    <?php echo $gameStatus['current_round']; ?>/<?php echo $gameStatus['total_rounds']; ?>
                </div>
            </div>
            
            <!-- Teams Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Active Teams</h3>
                <div id="teams-display" class="text-2xl font-bold text-gray-800"><?php echo $teamCount; ?></div>
            </div>
            
        </div>
        
        <!-- Control Panel -->
        <div class="bg-white rounded-xl shadow-lg p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Game Control Panel</h2>
            
            <!-- Action Buttons -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                
                <!-- Start Round Button -->
                <div>
                    <button id="start-round-btn" 
                            class="btn-success w-full"
                            onclick="performAction('start_round')"
                            <?php echo ($gameStatus['round_status'] === 'waiting' || $gameStatus['round_status'] === 'ended') ? '' : 'disabled'; ?>>
                        ▶️ Start Round
                    </button>
                    <div class="mt-2 text-center">
                        <input type="number" id="round-duration" 
                               class="w-20 px-2 py-1 border border-gray-300 rounded text-center"
                               value="<?php echo $game['round_duration_seconds']; ?>" 
                               placeholder="Duration">
                        <span class="text-sm text-gray-600 ml-1">seconds</span>
                    </div>
                </div>
                
                <!-- Pause Round Button -->
                <div>
                    <button id="pause-round-btn" 
                            class="btn-warning w-full"
                            onclick="performAction('pause_round')"
                            <?php echo $gameStatus['round_status'] === 'started' ? '' : 'disabled'; ?>>
                        ⏸️ Pause Round
                    </button>
                </div>
                
                <!-- Resume Round Button -->
                <div>
                    <button id="resume-round-btn" 
                            class="btn-success w-full"
                            onclick="performAction('resume_round')"
                            <?php echo $gameStatus['round_status'] === 'paused' ? '' : 'disabled'; ?>>
                        ▶️ Resume Round
                    </button>
                </div>
                
                <!-- End Round Button -->
                <div>
                    <button id="end-round-btn" 
                            class="btn-danger w-full"
                            onclick="performAction('end_round')"
                            <?php echo ($gameStatus['round_status'] === 'started' || $gameStatus['round_status'] === 'paused') ? '' : 'disabled'; ?>>
                        ⏹️ End Round
                    </button>
                </div>
                
            </div>
            
            <!-- Game Settings -->
            <div class="border-t pt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Settings</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Round Duration (seconds)</label>
                        <input type="number" id="setting-duration" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg"
                               value="<?php echo $game['round_duration_seconds']; ?>"
                               min="30" max="1800">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Next Round Number</label>
                        <input type="number" id="setting-round" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg"
                               value="<?php echo $gameStatus['current_round'] + 1; ?>"
                               min="1" max="<?php echo $game['total_rounds']; ?>">
                    </div>
                    
                    <div class="flex items-end">
                        <button onclick="updateSettings()" class="btn-primary w-full">
                            Update Settings
                        </button>
                    </div>
                    
                </div>
            </div>
            
        </div>
        
            <!-- Winner Display -->
            <div id="winner-section" class="bg-white rounded-xl shadow-lg p-6 mt-6" style="display: none;">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">🏆 Game Results</h3>
                <div id="winner-content">
                    <!-- Winner information will be displayed here -->
                </div>
            </div>
            
            <!-- Student View Link -->
            <div class="bg-white rounded-xl shadow-lg p-6 mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Student Access</h3>
                <div class="flex items-center gap-4">
                    <a href="student.php?game_id=<?php echo $gameId; ?>" 
                       class="btn-primary" target="_blank">
                        👀 View Student Interface
                    </a>
                    <div class="text-sm text-gray-600">
                        Share this link with students: 
                        <code class="bg-gray-100 px-2 py-1 rounded">
                            <?php echo $_SERVER['HTTP_HOST']; ?>/student.php?game_id=<?php echo $gameId; ?>
                        </code>
                    </div>
                </div>
            </div>
        
    </div>
    
    <!-- Hidden Game ID -->
    <span id="game-id" style="display: none;"><?php echo $gameId; ?></span>
    
    <script>
    // Global variables
    const gameId = <?php echo $gameId; ?>;
    let isActionInProgress = false;
    
    // Perform teacher actions
    async function performAction(action) {
        if (isActionInProgress) return;
        
        isActionInProgress = true;
        const button = event.target;
        const originalText = button.textContent;
        button.disabled = true;
        button.textContent = '⏳ Processing...';
        
        try {
            const formData = new FormData();
            formData.append('game_id', gameId);
            formData.append('action', action);
            
            if (action === 'start_round') {
                const duration = document.getElementById('round-duration').value || <?php echo $game['round_duration_seconds']; ?>;
                const roundNumber = document.getElementById('setting-round').value || (<?php echo $gameStatus['current_round']; ?> + 1);
                formData.append('duration', duration);
                formData.append('round_number', roundNumber);
            }
            
            const response = await fetch('teacher_action.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showNotification(result.message, 'success');
                updateButtonStates();
                // Refresh status after a short delay
                setTimeout(() => location.reload(), 1000);
            } else {
                showNotification(result.message, 'error');
            }
            
        } catch (error) {
            console.error('Action error:', error);
            showNotification('Error performing action: ' + error.message, 'error');
        } finally {
            button.disabled = false;
            button.textContent = originalText;
            isActionInProgress = false;
        }
    }
    
    // Update settings
    async function updateSettings() {
        const duration = document.getElementById('setting-duration').value;
        const roundNumber = document.getElementById('setting-round').value;
        
        // Update the start round duration input
        document.getElementById('round-duration').value = duration;
        
        showNotification('Settings updated locally', 'success');
    }
    
    // Update button states based on current status
    function updateButtonStates() {
        // This will be called after status updates
        // For now, we'll refresh the page to get updated states
        console.log('Button states updated');
    }
    
    // Show notifications
    function showNotification(message, type) {
        const notification = document.getElementById('notification');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        notification.style.display = 'block';
        
        setTimeout(() => {
            notification.style.display = 'none';
        }, 3000);
    }
    
    // Auto-refresh status every 5 seconds
    setInterval(async () => {
        try {
            const response = await fetch(`check_status.php?game_id=${gameId}`);
            const result = await response.json();
            
            if (result.success) {
                const data = result.data;
                
                // Update status display
                document.getElementById('status-display').textContent = data.round_status.toUpperCase();
                document.getElementById('status-display').className = `px-3 py-2 rounded-lg font-bold text-sm status-${data.round_status}`;
                
                // Update timer
                document.getElementById('timer-display').textContent = data.time_formatted;
                
                // Update round
                document.getElementById('round-display').textContent = `${data.current_round}/${data.total_rounds}`;
                
                // Update teams
                document.getElementById('teams-display').textContent = data.team_count;
                
                // Update button states
                updateButtonStatesFromStatus(data.round_status);
                
                // Update winner display
                updateWinnerDisplay(data);
            }
        } catch (error) {
            console.error('Status check error:', error);
        }
    }, 5000);
    
    // Update button states based on status
    function updateButtonStatesFromStatus(status) {
        const startBtn = document.getElementById('start-round-btn');
        const pauseBtn = document.getElementById('pause-round-btn');
        const resumeBtn = document.getElementById('resume-round-btn');
        const endBtn = document.getElementById('end-round-btn');
        
        // Reset all buttons
        [startBtn, pauseBtn, resumeBtn, endBtn].forEach(btn => {
            btn.disabled = true;
        });
        
        // Enable appropriate buttons based on status
        switch (status) {
            case 'waiting':
            case 'ended':
                startBtn.disabled = false;
                break;
            case 'started':
                pauseBtn.disabled = false;
                endBtn.disabled = false;
                break;
            case 'paused':
                resumeBtn.disabled = false;
                endBtn.disabled = false;
                break;
        }
    }
    
    // Initialize button states
    updateButtonStatesFromStatus('<?php echo $gameStatus['round_status']; ?>');
    
    // Function to update winner display
    function updateWinnerDisplay(data) {
        const winnerSection = document.getElementById('winner-section');
        const winnerContent = document.getElementById('winner-content');
        
        if (data.is_game_completed || data.has_winner) {
            if (data.leaderboard && data.leaderboard.length > 0) {
                winnerContent.innerHTML = `
                    <div class="bg-gradient-to-r from-yellow-100 to-yellow-200 rounded-lg p-6 mb-4">
                        <div class="text-center">
                            <div class="text-3xl mb-2">🏆</div>
                            <div class="text-2xl font-bold text-yellow-800 mb-2">${data.winner.team_name}</div>
                            <div class="text-lg text-yellow-700">Winner with ${formatCurrency(data.winner.cash_balance)}</div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <h4 class="font-semibold text-gray-700 mb-2">Final Leaderboard:</h4>
                        ${data.leaderboard.map((team, index) => `
                            <div class="flex justify-between items-center p-2 rounded ${index === 0 ? 'bg-yellow-100' : index === 1 ? 'bg-gray-100' : 'bg-gray-50'}">
                                <span class="font-medium">${index === 0 ? '🥇' : index === 1 ? '🥈' : '🥉'} ${team.team_name}</span>
                                <span class="font-bold">${formatCurrency(team.cash_balance)}</span>
                            </div>
                        `).join('')}
                    </div>
                `;
                winnerSection.style.display = 'block';
            }
        } else {
            winnerSection.style.display = 'none';
        }
    }
    
    // Helper function to format currency
    function formatCurrency(amount) {
        return '$' + parseFloat(amount).toFixed(2);
    }
    </script>
    
</body>
</html>
