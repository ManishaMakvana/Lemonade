<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'game_engine.php';

requireRole('teacher');

$gameId = intval($_GET['id'] ?? 0);
$db = getDB();
$teacherId = getUserId();

// Verify game belongs to teacher
$stmt = $db->prepare("SELECT * FROM games WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $gameId, $teacherId);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();

if (!$game) {
    $_SESSION['error'] = 'Game not found';
    header('Location: teacher_dashboard.php');
    exit;
}

// Get teams
$teamsStmt = $db->prepare("SELECT * FROM teams WHERE game_id = ? ORDER BY is_eliminated ASC, cash_balance DESC");
$teamsStmt->bind_param("i", $gameId);
$teamsStmt->execute();
$teams = $teamsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get current round if active (refresh after actions)
$currentRound = null;
if ($game['current_round'] > 0) {
    $roundStmt = $db->prepare("SELECT * FROM rounds WHERE game_id = ? AND round_number = ?");
    $roundStmt->bind_param("ii", $gameId, $game['current_round']);
    $roundStmt->execute();
    $currentRound = $roundStmt->get_result()->fetch_assoc();
}


// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $engine = new GameEngine();
    
    try {
        switch ($_POST['action']) {
            case 'start_round':
                $engine->startRound($gameId);
                $_SESSION['success'] = 'Round started successfully!';
                break;
                
            case 'end_round':
                if ($currentRound) {
                    $result = $engine->processRoundEnd($currentRound['id']);
                    if (is_array($result)) {
                        $_SESSION['success'] = $result['message'];
                        if ($result['status'] === 'round_ended') {
                            $_SESSION['info'] = "Ready to start the next round when you're ready!";
                        }
                    } else {
                        $_SESSION['success'] = 'Round ended and results calculated!';
                    }
                }
                break;
                
            case 'pause_game':
                $engine->pauseRound($gameId);
                $_SESSION['success'] = 'Game paused';
                break;
                
            case 'resume_game':
                $engine->resumeRound($gameId);
                $_SESSION['success'] = 'Game resumed';
                break;
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
    
    header('Location: manage_game.php?id=' . $gameId);
    exit;
}

// Refresh game data after actions (in case it was modified)
$stmt = $db->prepare("SELECT * FROM games WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $gameId, $teacherId);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();

// Refresh current round data after actions
$currentRound = null;
if ($game['current_round'] > 0) {
    $roundStmt = $db->prepare("SELECT * FROM rounds WHERE game_id = ? AND round_number = ?");
    $roundStmt->bind_param("ii", $gameId, $game['current_round']);
    $roundStmt->execute();
    $currentRound = $roundStmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Game - Lemonade Cashflow Game</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .header-bar {
            background-color: #FFD60A; /* Lemon Yellow */
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

    <!-- Header -->
    <header class="header-bar px-6 py-4 shadow-lg">
        <div class="flex justify-between items-center">
            <div class="flex items-center">
                <span class="text-2xl mr-3">🍋</span>
                <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($game['server_name']); ?></h1>
            </div>
            <div class="flex items-center gap-4">
            <?php if ($currentRound && $currentRound['status'] === 'active'): ?>
                <div id="teacherTimer" class="bg-black text-yellow-300 font-mono text-lg px-3 py-2 rounded-lg">
                    ⏱ Loading...
                </div>
            <?php elseif ($game['status'] === 'paused'): ?>
                <div id="teacherTimer" class="bg-orange-500 text-white font-mono text-lg px-3 py-2 rounded-lg">
                    ⏸️ PAUSED
                </div>
            <?php elseif ($game['status'] === 'setup'): ?>
                <div id="teacherTimer" class="bg-gray-500 text-white font-mono text-lg px-3 py-2 rounded-lg">
                    ⏳ SETUP
                </div>
            <?php elseif ($game['status'] === 'completed'): ?>
                <div id="teacherTimer" class="bg-green-500 text-white font-mono text-lg px-3 py-2 rounded-lg">
                    ✅ COMPLETED
                </div>
            <?php else: ?>
                <div id="teacherTimer" class="bg-gray-500 text-white font-mono text-lg px-3 py-2 rounded-lg">
                    ⏸️ <?php echo strtoupper($game['status']); ?>
                </div>
            <?php endif; ?>
                <a href="teacher_dashboard.php" class="bg-white border-2 border-yellow-400 text-yellow-600 px-4 py-2 rounded-lg font-medium hover:bg-yellow-50 transition">← Dashboard</a>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition">Logout</a>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['info'])): ?>
        <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_SESSION['info']); unset($_SESSION['info']); ?>
        </div>
        <?php endif; ?>
        
        <!-- Top Stats Cards -->
        <div class="grid grid-cols-4 gap-4 mb-6">
            <!-- Coupon Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Coupon</h3>
                <div class="bg-yellow-100 text-gray-800 px-3 py-2 rounded-lg font-mono text-sm">
                    <?php echo htmlspecialchars($game['coupon_code']); ?>
            </div>
        </div>
        
            <!-- Teams Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Teams</h3>
                <div class="text-3xl font-bold text-gray-800"><?php echo count($teams); ?></div>
        </div>
            
            <!-- Round Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Round</h3>
                <div class="text-2xl font-bold text-gray-800">
                    <span class="text-red-500"><?php echo $game['current_round']; ?></span> / <?php echo $game['total_rounds']; ?>
        </div>
        </div>
            
            <!-- Status Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h3 class="text-sm font-semibold text-gray-600 mb-2">Status</h3>
                <div class="bg-green-100 text-green-700 px-3 py-1 rounded-lg font-bold text-sm">
                    <?php echo strtoupper($game['status']); ?>
                    </div>
                    </div>
                </div>
        
        <!-- Winner Display (only show when game is completed) -->
        <?php if ($game['status'] === 'completed'): ?>
        <?php 
        // Get leaderboard for completed game
        $leaderboardStmt = $db->prepare("SELECT team_name, cash_balance FROM teams WHERE game_id = ? ORDER BY cash_balance DESC");
        $leaderboardStmt->bind_param("i", $gameId);
        $leaderboardStmt->execute();
        $leaderboard = $leaderboardStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $winner = $leaderboard[0] ?? null;
        ?>
        
        <?php if ($winner): ?>
        <div class="bg-gradient-to-r from-yellow-100 to-yellow-200 rounded-xl p-6 mb-6">
            <div class="text-center">
                <div class="text-4xl mb-3">🏆</div>
                <div class="text-2xl font-bold text-yellow-800 mb-2"><?php echo htmlspecialchars($winner['team_name']); ?></div>
                <div class="text-lg text-yellow-700">Winner with <?php echo formatCurrency($winner['cash_balance']); ?></div>
            </div>
            
            <div class="mt-6">
                <h4 class="font-semibold text-gray-700 mb-3">Final Leaderboard:</h4>
                <div class="space-y-2">
                    <?php foreach ($leaderboard as $index => $team): ?>
                    <div class="flex justify-between items-center p-3 rounded-lg <?php 
                        echo $index === 0 ? 'bg-yellow-100' : ($index === 1 ? 'bg-gray-100' : 'bg-gray-50'); 
                    ?>">
                        <span class="font-medium">
                            <?php 
                            echo $index === 0 ? '🥇' : ($index === 1 ? '🥈' : '🥉');
                            echo ' ' . htmlspecialchars($team['team_name']);
                            ?>
                        </span>
                        <span class="font-bold"><?php echo formatCurrency($team['cash_balance']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Column (2/3) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Game Controls -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center mb-4">
                        <span class="text-xl mr-2">🎮</span>
                        <h2 class="text-xl font-bold text-gray-800">Game Controls</h2>
                    </div>
                    <div class="flex gap-4 flex-wrap">
                        <?php if ($game['status'] === 'setup' || ($currentRound && $currentRound['status'] === 'completed')): ?>
                            <?php if ($game['current_round'] < $game['total_rounds']): ?>
                            <form method="POST" class="inline-block">
                                <input type="hidden" name="action" value="start_round">
                                <button type="submit" class="bg-teal-500 hover:bg-teal-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-300">
                                    ▶️ Start Round <?php echo $game['current_round'] + 1; ?>
                                </button>
                            </form>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if ($currentRound && $currentRound['status'] === 'active'): ?>
                            <form method="POST" class="inline-block">
                                <input type="hidden" name="action" value="end_round">
                                <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-300">⏹️ End Round Now</button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if ($game['status'] === 'active'): ?>
                            <form method="POST" class="inline-block">
                                <input type="hidden" name="action" value="pause_game">
                                <button type="submit" class="bg-gray-400 hover:bg-gray-500 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-300">⏸️ Pause Game</button>
                            </form>
                        <?php elseif ($game['status'] === 'paused'): ?>
                            <form method="POST" class="inline-block">
                                <input type="hidden" name="action" value="resume_game">
                                <button type="submit" class="bg-teal-500 hover:bg-teal-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-300">▶️ Resume Game</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Game Parameters -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center mb-4">
                        <span class="text-xl mr-2">⚙️</span>
                        <h2 class="text-xl font-bold text-gray-800">Game Parameters</h2>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <!-- Row 1 -->
                        <div class="bg-yellow-100 rounded-lg p-4 flex justify-between items-center">
                            <div class="flex items-center">
                                <span class="text-orange-500 text-lg mr-2">🔥</span>
                                <span class="text-gray-700 font-medium">Cash:</span>
                            </div>
                            <span class="font-bold text-gray-800"><?php echo formatCurrency($game['initial_cash']); ?></span>
                        </div>
                        <div class="bg-yellow-100 rounded-lg p-4 flex justify-between items-center">
                            <div class="flex items-center">
                                <span class="text-yellow-500 text-lg mr-2">🍋</span>
                                <span class="text-gray-700 font-medium">Lemon:</span>
                            </div>
                            <span class="font-bold text-gray-800"><?php echo formatCurrency($game['lemon_price']); ?></span>
                        </div>
                        
                        <!-- Row 2 -->
                        <div class="bg-blue-100 rounded-lg p-4 flex justify-between items-center">
                            <div class="flex items-center">
                                <span class="text-white text-lg mr-2">🧂</span>
                                <span class="text-gray-700 font-medium">Sugar:</span>
                            </div>
                            <span class="font-bold text-gray-800"><?php echo formatCurrency($game['sugar_price']); ?></span>
                        </div>
                        <div class="bg-pink-100 rounded-lg p-4 flex justify-between items-center">
                            <div class="flex items-center">
                                <span class="text-purple-500 text-lg mr-2">👨‍🍳</span>
                                <span class="text-gray-700 font-medium">Barista:</span>
                            </div>
                            <span class="font-bold text-gray-800"><?php echo formatCurrency($game['barista_wage']); ?></span>
                        </div>
                        
                        <!-- Row 3 -->
                        <div class="bg-green-100 rounded-lg p-4 flex justify-between items-center">
                            <div class="flex items-center">
                                <span class="text-red-500 text-lg mr-2">🥤</span>
                                <span class="text-gray-700 font-medium">Capacity:</span>
                            </div>
                            <span class="font-bold text-gray-800"><?php echo $game['barista_capacity']; ?> glasses</span>
                        </div>
                        <div class="bg-amber-100 rounded-lg p-4 flex justify-between items-center">
                            <div class="flex items-center">
                                <span class="text-brown-500 text-lg mr-2">📦</span>
                                <span class="text-gray-700 font-medium">Fixed:</span>
                            </div>
                            <span class="font-bold text-gray-800"><?php echo formatCurrency($game['fixed_monthly_cost']); ?></span>
                    </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column (1/3) -->
            <div class="lg:col-span-1">
                <!-- Leaderboard -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center mb-4">
                        <span class="text-xl mr-2">🏆</span>
                        <h2 class="text-xl font-bold text-gray-800">Leaderboard</h2>
                    </div>
                    <?php if (count($teams) > 0): ?>
                    <div class="space-y-3">
                        <?php $rank = 1; foreach ($teams as $team): ?>
                        <div class="bg-yellow-100 rounded-lg p-4 flex justify-between items-center">
                            <div class="flex items-center">
                                <span class="text-blue-500 text-lg mr-2">🥇</span>
                                <span class="font-medium text-gray-800"><?php echo htmlspecialchars($team['team_name']); ?></span>
                            </div>
                            <span class="font-bold text-gray-800"><?php echo formatCurrency($team['cash_balance']); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-8">
                        <div class="text-4xl mb-4">👥</div>
                        <div class="text-gray-600 mb-2">No teams joined yet</div>
                        <div class="text-sm text-gray-500">Share: <strong><?php echo $game['coupon_code']; ?></strong></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
        
    </div>
    
    <script>
    <?php if ($currentRound && $currentRound['status'] === 'active'): ?>
    const endTime = <?php echo strtotime($currentRound['ends_at']); ?> * 1000;
    const startTime = <?php echo strtotime($currentRound['started_at']); ?> * 1000;
    const roundDuration = <?php echo $game['round_duration_seconds'] ?? 180; ?>;
    
    console.log('Teacher Timer Debug:', {
        endTime: new Date(endTime),
        startTime: new Date(startTime),
        roundDuration: roundDuration,
        currentTime: new Date(),
        remainingSeconds: Math.floor((endTime - Date.now()) / 1000)
    });
    
    let teacherGamePaused = false;
    
    function updateTeacherTimer() {
        // Don't update timer if game is paused
        if (teacherGamePaused) {
            return;
        }
        
        const now = Date.now();
        const remaining = Math.max(0, Math.floor((endTime - now) / 1000));
        
        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        const timerEl = document.getElementById('teacherTimer');
        
        if (timerEl) {
            timerEl.textContent = '⏱ ' + m + ':' + s.toString().padStart(2, '0');
            // Change color when under 1 minute
            timerEl.style.color = remaining < 60 ? '#ff4444' : '#ffc107';
            timerEl.style.backgroundColor = remaining < 60 ? '#dc2626' : '#000000';
        }
        
        // When timer reaches 0, refresh page to show updated status
        if (remaining === 0) {
            setTimeout(() => location.reload(), 1000);
        }
    }
    
    // Initialize timer immediately
    updateTeacherTimer();
    setInterval(updateTeacherTimer, 1000);
    
    // Real-time status updates for teacher
    const gameId = <?php echo $gameId; ?>;
    
    let lastKnownTeamCount = <?php echo count($teams); ?>;
    let lastKnownGameStatus = '<?php echo $game['status']; ?>';
    let lastKnownRound = <?php echo $game['current_round']; ?>;
    
    function updateTeacherStatus() {
        fetch(`check_game_status.php?game_id=${gameId}&team_id=0`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Teacher status check:', data);
                    // Check if team count changed (new team joined)
                    if (data.team_count > lastKnownTeamCount) {
                        lastKnownTeamCount = data.team_count;
                        console.log('New team joined, reloading page...');
                        setTimeout(() => location.reload(), 500);
                        return;
                    }
                    
                    // Check if game status or round changed
                    if (data.game_status !== lastKnownGameStatus || data.current_round !== lastKnownRound) {
                        lastKnownGameStatus = data.game_status;
                        lastKnownRound = data.current_round;
                        console.log('Game status or round changed, reloading page...');
                        setTimeout(() => location.reload(), 500);
                        return;
                    }
                    
                    const timerEl = document.getElementById('teacherTimer');
                    const statusCard = document.querySelector('.teacher-stat-card:last-child .teacher-stat-value');
                    
                    if (data.is_paused) {
                        // Set game as paused - this stops the timer countdown
                        teacherGamePaused = true;
                        
                        if (timerEl) {
                            timerEl.textContent = '⏸️ PAUSED';
                            timerEl.style.color = '#ff6b35';
                        }
                        if (statusCard) {
                            statusCard.textContent = 'PAUSED';
                            statusCard.parentElement.parentElement.style.background = 'linear-gradient(135deg, #E74C3C 0%, #C0392B 100%)';
                        }
                    } else {
                        // Game is active - resume timer countdown
                        teacherGamePaused = false;
                        
                        if (statusCard) {
                            statusCard.textContent = 'ACTIVE';
                            statusCard.parentElement.parentElement.style.background = 'linear-gradient(135deg, #2ECC71 0%, #27AE60 100%)';
                        }
                    }
                        
                    if (timerEl && data.remaining_time > 0) {
                        const m = Math.floor(data.remaining_time / 60);
                        const s = data.remaining_time % 60;
                        timerEl.textContent = '⏱ ' + m + ':' + s.toString().padStart(2, '0');
                        timerEl.style.color = data.remaining_time < 60 ? '#ff4444' : '#ffc107';
                    }
                }
            })
            .catch(error => {
                console.log('Status check error:', error);
            });
    }
    
    // Update status every 1 second for more responsive updates
    setInterval(updateTeacherStatus, 1000);
    updateTeacherStatus(); // Initial check
    <?php endif; ?>
    </script>
</body>
</html>

