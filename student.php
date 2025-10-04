<?php
require_once 'config.php';
require_once 'functions.php';

// Get game ID from URL or session
$gameId = intval($_GET['game_id'] ?? $_SESSION['current_game_id'] ?? 0);

if ($gameId <= 0) {
    header('Location: student_dashboard.php');
    exit;
}

$db = getDB();

// Get game information
$stmt = $db->prepare("SELECT * FROM games WHERE id = ?");
$stmt->bind_param("i", $gameId);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();

if (!$game) {
    $_SESSION['error'] = 'Game not found';
    header('Location: student_dashboard.php');
    exit;
}

// Get student's team if they're logged in
$team = null;
if (isLoggedIn() && getUserRole() === 'student') {
    $studentId = getUserId();
    $stmt = $db->prepare("SELECT * FROM teams WHERE game_id = ? AND student_id = ?");
    $stmt->bind_param("ii", $gameId, $studentId);
    $stmt->execute();
    $team = $stmt->get_result()->fetch_assoc();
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
    <title><?php echo htmlspecialchars($game['server_name']); ?> - Student View</title>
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
        .notification-warning { @apply bg-yellow-500 text-white; }
        .notification-error { @apply bg-red-500 text-white; }
        .notification-info { @apply bg-blue-500 text-white; }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    
    <!-- Notification Area -->
    <div id="notification" class="notification"></div>
    
    <!-- Header -->
    <header class="bg-yellow-400 px-6 py-4 shadow-lg">
        <div class="flex justify-between items-center">
            <div class="flex items-center">
                <span class="text-2xl mr-3">🍋</span>
                <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($game['server_name']); ?></h1>
            </div>
            <div class="flex items-center gap-4">
                <span class="bg-blue-500 text-white px-4 py-2 rounded-lg font-bold">STUDENT</span>
                <?php if (isLoggedIn()): ?>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-bold transition">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        
        <!-- Game Status Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            
            <!-- Status Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Status</h3>
                <div id="game-status" class="px-3 py-2 rounded-lg font-bold text-sm <?php echo 'status-' . $gameStatus['round_status']; ?>">
                    <?php echo strtoupper($gameStatus['round_status']); ?>
                </div>
            </div>
            
            <!-- Timer Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Time Remaining</h3>
                <div id="game-timer" class="px-3 py-2 rounded-lg font-mono text-lg font-bold 
                    <?php 
                    $timeRemaining = $gameStatus['time_remaining'];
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
                    <?php echo $gameStatus['current_round']; ?>/<?php echo $gameStatus['total_rounds']; ?>
                </div>
            </div>
            
            <!-- Teams Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Teams</h3>
                <div class="text-2xl font-bold text-gray-800"><?php echo $teamCount; ?></div>
            </div>
            
        </div>
        
        <!-- Progress Bar -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <div class="flex justify-between items-center mb-2">
                <h3 class="text-lg font-semibold text-gray-800">Game Progress</h3>
                <span class="text-sm text-gray-600"><?php echo round(($gameStatus['current_round'] / $gameStatus['total_rounds']) * 100, 1); ?>%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-3">
                <div id="progress-bar" 
                     class="bg-blue-600 h-3 rounded-full transition-all duration-500" 
                     style="width: <?php echo round(($gameStatus['current_round'] / $gameStatus['total_rounds']) * 100, 1); ?>%"
                     role="progressbar" 
                     aria-valuenow="<?php echo round(($gameStatus['current_round'] / $gameStatus['total_rounds']) * 100, 1); ?>" 
                     aria-valuemin="0" 
                     aria-valuemax="100">
                </div>
            </div>
        </div>
        
        <!-- Game Content -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Column - Game Info -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">Game Information</h2>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-blue-50 rounded-lg p-4">
                            <h4 class="font-semibold text-gray-700 mb-2">Server Details</h4>
                            <p class="text-sm text-gray-600">Name: <?php echo htmlspecialchars($game['server_name']); ?></p>
                            <p class="text-sm text-gray-600">Code: <span class="font-mono bg-gray-200 px-2 py-1 rounded"><?php echo htmlspecialchars($game['coupon_code']); ?></span></p>
                        </div>
                        
                        <div class="bg-green-50 rounded-lg p-4">
                            <h4 class="font-semibold text-gray-700 mb-2">Game Settings</h4>
                            <p class="text-sm text-gray-600">Initial Cash: <?php echo formatCurrency($game['initial_cash']); ?></p>
                            <p class="text-sm text-gray-600">Total Rounds: <?php echo $game['total_rounds']; ?></p>
                        </div>
                    </div>
                    
                    <?php if ($team): ?>
                    <div class="mt-6 bg-yellow-50 rounded-lg p-4">
                        <h4 class="font-semibold text-gray-700 mb-2">Your Team</h4>
                        <p class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($team['team_name']); ?></p>
                        <p class="text-sm text-gray-600">Cash Balance: <?php echo formatCurrency($team['cash_balance']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right Column - Actions -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">Actions</h2>
                    
                    <?php if (!$team && isLoggedIn() && getUserRole() === 'student'): ?>
                        <div class="mb-4">
                            <a href="join_game.php?coupon=<?php echo urlencode($game['coupon_code']); ?>" 
                               class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300 block text-center">
                                Join This Game
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <div class="space-y-3">
                        <a href="play_game.php?game_id=<?php echo $gameId; ?>" 
                           class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300 block text-center">
                            Play Game
                        </a>
                        
                        <a href="student_dashboard.php" 
                           class="w-full bg-gray-500 hover:bg-gray-600 text-white px-4 py-3 rounded-lg font-medium transition-colors duration-300 block text-center">
                            Back to Dashboard
                        </a>
                    </div>
                </div>
                
                <!-- Connection Status -->
                <div class="bg-white rounded-xl shadow-lg p-6 mt-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Connection Status</h3>
                    <div class="flex items-center">
                        <div id="connection-indicator" class="w-3 h-3 bg-green-500 rounded-full pulse mr-2"></div>
                        <span class="text-sm text-gray-600">Connected - Live updates active</span>
                    </div>
                </div>
            </div>
            
        </div>
        
    </div>
    
    <!-- Hidden Game ID for JavaScript -->
    <span id="game-id" style="display: none;"><?php echo $gameId; ?></span>
    
    <!-- Load JavaScript -->
    <script src="student.js"></script>
    
    <script>
    // Additional initialization
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Student page loaded for game:', <?php echo $gameId; ?>);
        
        // Update connection indicator based on polling status
        if (window.gamePoller) {
            const originalOnStatusUpdate = window.gamePoller.onStatusUpdate;
            window.gamePoller.onStatusUpdate = function(data) {
                originalOnStatusUpdate.call(this, data);
                document.getElementById('connection-indicator').className = 'w-3 h-3 bg-green-500 rounded-full pulse mr-2';
            };
            
            const originalOnError = window.gamePoller.onError;
            window.gamePoller.onError = function(error) {
                originalOnError.call(this, error);
                document.getElementById('connection-indicator').className = 'w-3 h-3 bg-yellow-500 rounded-full pulse mr-2';
            };
            
            const originalOnConnectionLost = window.gamePoller.onConnectionLost;
            window.gamePoller.onConnectionLost = function(error) {
                originalOnConnectionLost.call(this, error);
                document.getElementById('connection-indicator').className = 'w-3 h-3 bg-red-500 rounded-full mr-2';
            };
        }
    });
    </script>
    
</body>
</html>
