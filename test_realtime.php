<?php
require_once 'config.php';
require_once 'functions.php';

// This is a test page to demonstrate the real-time functionality
// It doesn't require authentication for testing purposes

$gameId = intval($_GET['game_id'] ?? 1); // Default to game 1 for testing

$db = getDB();

// Get game information
$stmt = $db->prepare("SELECT * FROM games WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $gameId);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();

if (!$game) {
    // Create a test game if none exists
    $stmt = $db->prepare("INSERT INTO games (teacher_id, server_name, coupon_code, password, status, total_rounds) VALUES (1, 'Test Game', 'TEST123', '$2y$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'setup', 12)");
    $stmt->execute();
    $gameId = $db->lastInsertId();
    
    // Create game status
    $stmt = $db->prepare("INSERT INTO game_status (game_id, round_status, total_rounds) VALUES (?, 'waiting', 12)");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    $game = [
        'id' => $gameId,
        'server_name' => 'Test Game',
        'coupon_code' => 'TEST123',
        'total_rounds' => 12,
        'round_duration_seconds' => 180
    ];
}

// Get current status
$stmt = $db->prepare("SELECT * FROM game_status WHERE game_id = ?");
$stmt->bind_param("i", $gameId);
$stmt->execute();
$status = $stmt->get_result()->fetch_assoc();

if (!$status) {
    $status = [
        'round_status' => 'waiting',
        'current_round' => 0,
        'time_remaining' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-time Game Test - <?php echo htmlspecialchars($game['server_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .status-waiting { @apply bg-gray-100 text-gray-700; }
        .status-started { @apply bg-green-100 text-green-700; }
        .status-paused { @apply bg-yellow-100 text-yellow-700; }
        .status-ended { @apply bg-red-100 text-red-700; }
        
        .timer-normal { @apply bg-green-500 text-white; }
        .timer-warning { @apply bg-yellow-500 text-white; }
        .timer-critical { @apply bg-red-500 text-white; }
        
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
        .notification-info { @apply bg-blue-500 text-white; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    
    <!-- Notification Area -->
    <div id="notification" class="notification"></div>
    
    <!-- Header -->
    <header class="bg-blue-600 px-6 py-4 shadow-lg">
        <div class="flex justify-between items-center">
            <div class="flex items-center">
                <span class="text-2xl mr-3">🧪</span>
                <h1 class="text-2xl font-bold text-white">Real-time Game Test</h1>
                <span class="ml-4 text-lg text-blue-100"><?php echo htmlspecialchars($game['server_name']); ?></span>
            </div>
            <div class="flex items-center gap-4">
                <span class="bg-white text-blue-600 px-4 py-2 rounded-lg font-bold">TEST MODE</span>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        
        <!-- Test Instructions -->
        <div class="bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded mb-6">
            <h3 class="font-bold">Test Instructions:</h3>
            <p>1. Open this page in multiple browser tabs/windows to simulate teacher and student views</p>
            <p>2. Use the teacher controls to start/pause/end rounds</p>
            <p>3. Watch the student views update in real-time without page refresh</p>
            <p>4. The polling happens every 2 seconds automatically</p>
        </div>
        
        <!-- Status Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            
            <!-- Status Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Current Status</h3>
                <div id="game-status" class="px-3 py-2 rounded-lg font-bold text-sm <?php echo 'status-' . $status['round_status']; ?>">
                    <?php echo strtoupper($status['round_status']); ?>
                </div>
            </div>
            
            <!-- Timer Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Time Remaining</h3>
                <div id="game-timer" class="px-3 py-2 rounded-lg font-mono text-lg font-bold 
                    <?php 
                    $timeRemaining = $status['time_remaining'];
                    if ($timeRemaining < 60) echo 'timer-critical';
                    elseif ($timeRemaining < 300) echo 'timer-warning';
                    else echo 'timer-normal';
                    ?>">
                    <?php echo formatTime($timeRemaining); ?>
                </div>
            </div>
            
            <!-- Round Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Round</h3>
                <div id="current-round" class="text-2xl font-bold text-gray-800">
                    <?php echo $status['current_round']; ?>/<?php echo $game['total_rounds']; ?>
                </div>
            </div>
            
            <!-- Connection Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Connection</h3>
                <div id="connection-status" class="px-3 py-2 rounded-lg font-bold text-sm bg-green-100 text-green-700">
                    CONNECTED
                </div>
            </div>
            
        </div>
        
        <!-- Test Controls -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- Teacher Controls -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Teacher Controls (Test)</h2>
                <div class="space-y-3">
                    <button onclick="testAction('start_round')" 
                            class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300">
                        ▶️ Start Round (180s)
                    </button>
                    <button onclick="testAction('pause_round')" 
                            class="w-full bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300">
                        ⏸️ Pause Round
                    </button>
                    <button onclick="testAction('resume_round')" 
                            class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300">
                        ▶️ Resume Round
                    </button>
                    <button onclick="testAction('end_round')" 
                            class="w-full bg-red-500 hover:bg-red-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300">
                        ⏹️ End Round
                    </button>
                </div>
            </div>
            
            <!-- Student View Simulation -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Student View (Live Updates)</h2>
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h4 class="font-semibold text-gray-700 mb-2">Game Status</h4>
                        <p id="student-status" class="text-sm text-gray-600">Waiting for updates...</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h4 class="font-semibold text-gray-700 mb-2">Time Remaining</h4>
                        <p id="student-timer" class="text-sm text-gray-600">--:--</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h4 class="font-semibold text-gray-700 mb-2">Last Update</h4>
                        <p id="last-update" class="text-sm text-gray-600">Never</p>
                    </div>
                </div>
            </div>
            
        </div>
        
        <!-- Links -->
        <div class="bg-white rounded-xl shadow-lg p-6 mt-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Real Application Links</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="teacher_control.php?game_id=<?php echo $gameId; ?>" 
                   class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300 text-center">
                    🎮 Teacher Control Panel
                </a>
                <a href="student.php?game_id=<?php echo $gameId; ?>" 
                   class="bg-green-500 hover:bg-green-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300 text-center">
                    👥 Student Interface
                </a>
                <a href="teacher_dashboard.php" 
                   class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300 text-center">
                    📊 Teacher Dashboard
                </a>
            </div>
        </div>
        
    </div>
    
    <!-- Hidden Game ID -->
    <span id="game-id" style="display: none;"><?php echo $gameId; ?></span>
    
    <!-- Load JavaScript -->
    <script src="student.js"></script>
    
    <script>
    // Test action function
    async function testAction(action) {
        try {
            const formData = new FormData();
            formData.append('game_id', <?php echo $gameId; ?>);
            formData.append('action', action);
            
            if (action === 'start_round') {
                formData.append('duration', 180);
                formData.append('round_number', 1);
            }
            
            const response = await fetch('teacher_action.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showNotification(result.message, 'success');
            } else {
                showNotification(result.message, 'error');
            }
            
        } catch (error) {
            console.error('Test action error:', error);
            showNotification('Error: ' + error.message, 'error');
        }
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
    
    // Custom status update handler for test page
    if (window.gamePoller) {
        window.gamePoller.onStatusUpdate = function(data) {
            console.log('Test page - Status updated:', data);
            
            // Update student view simulation
            document.getElementById('student-status').textContent = 
                `Round ${data.current_round}: ${data.round_status.toUpperCase()}`;
            document.getElementById('student-timer').textContent = data.time_formatted;
            document.getElementById('last-update').textContent = new Date().toLocaleTimeString();
            
            // Update connection status
            document.getElementById('connection-status').className = 'px-3 py-2 rounded-lg font-bold text-sm bg-green-100 text-green-700';
            document.getElementById('connection-status').textContent = 'CONNECTED';
        };
        
        window.gamePoller.onError = function(error) {
            console.error('Test page - Polling error:', error);
            document.getElementById('connection-status').className = 'px-3 py-2 rounded-lg font-bold text-sm bg-yellow-100 text-yellow-700';
            document.getElementById('connection-status').textContent = 'ERROR';
        };
        
        window.gamePoller.onConnectionLost = function(error) {
            console.error('Test page - Connection lost:', error);
            document.getElementById('connection-status').className = 'px-3 py-2 rounded-lg font-bold text-sm bg-red-100 text-red-700';
            document.getElementById('connection-status').textContent = 'DISCONNECTED';
        };
    }
    </script>
    
</body>
</html>
