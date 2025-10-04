<?php
require_once 'config.php';
require_once 'functions.php';

// Check if student is in session (no database login required)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header('Location: join_game.php');
    exit;
}

$db = getDB();
$studentId = $_SESSION['student_id'];
$teamId = $_SESSION['team_id'];
$gameId = $_SESSION['game_id'];
$teamName = $_SESSION['team_name'];
$gameName = $_SESSION['game_name'];

// Fetch student's team data
$stmt = $db->prepare("
    SELECT t.*, g.server_name, g.status as game_status, g.current_round, g.total_rounds, g.coupon_code
    FROM teams t
    JOIN games g ON t.game_id = g.id
    WHERE t.id = ?
");
$stmt->bind_param("i", $teamId);
$stmt->execute();
$team = $stmt->get_result()->fetch_assoc();

if (!$team) {
    // Team not found, redirect to join game
    unset($_SESSION['student_id'], $_SESSION['team_id'], $_SESSION['game_id'], $_SESSION['team_name'], $_SESSION['game_name'], $_SESSION['role']);
    header('Location: join_game.php');
    exit;
}

// Get current round status
$currentRound = null;
if ($team['current_round'] > 0) {
    $roundStmt = $db->prepare("SELECT status FROM rounds WHERE game_id = ? AND round_number = ?");
    $roundStmt->bind_param("ii", $team['game_id'], $team['current_round']);
    $roundStmt->execute();
    $currentRound = $roundStmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Lemonade Cashflow Game</title>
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
                <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($teamName); ?></h1>
            </div>
            <div class="flex items-center gap-4">
                <span class="bg-green-500 text-white px-4 py-2 rounded-lg font-bold">STUDENT</span>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-bold transition">Logout</a>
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
        
        <!-- Current Game Card -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Current Game</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <!-- Game Info -->
                <div class="bg-blue-50 rounded-lg p-4">
                    <h3 class="font-bold text-blue-800 mb-2">Game Server</h3>
                    <p class="text-blue-700"><?php echo htmlspecialchars($team['server_name']); ?></p>
                    <p class="text-sm text-blue-600">Code: <?php echo htmlspecialchars($team['coupon_code']); ?></p>
                </div>
                
                <!-- Team Info -->
                <div class="bg-green-50 rounded-lg p-4">
                    <h3 class="font-bold text-green-800 mb-2">Your Team</h3>
                    <p class="text-green-700"><?php echo htmlspecialchars($team['team_name']); ?></p>
                    <p class="text-sm text-green-600">Cash: <?php echo formatCurrency($team['cash_balance']); ?></p>
                </div>
                
                <!-- Round Info -->
                <div class="bg-orange-50 rounded-lg p-4">
                    <h3 class="font-bold text-orange-800 mb-2">Round Progress</h3>
                    <p class="text-orange-700"><?php echo $team['current_round']; ?> / <?php echo $team['total_rounds']; ?></p>
                    <?php 
                    $statusColors = [
                        'setup' => 'bg-orange-100 text-orange-700',
                        'active' => 'bg-green-100 text-green-700',
                        'paused' => 'bg-yellow-100 text-yellow-700',
                        'completed' => 'bg-red-100 text-red-700'
                    ];
                    $statusClass = $statusColors[$team['game_status']] ?? 'bg-gray-100 text-gray-700';
                    ?>
                    <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $statusClass; ?>">
                        <?php echo strtoupper($team['game_status']); ?>
                    </span>
                </div>
            </div>
            
            <!-- Action Button -->
            <div class="text-center">
                <?php if ($team['game_status'] === 'setup'): ?>
                    <div class="bg-gray-100 rounded-lg p-6">
                        <h3 class="text-lg font-bold text-gray-700 mb-2">⏳ Waiting for Game to Start</h3>
                        <p class="text-gray-600">The teacher hasn't started the game yet. Please wait for Round 1 to begin.</p>
                    </div>
                <?php elseif ($team['game_status'] === 'completed'): ?>
                    <a href="view_results.php?team_id=<?php echo $team['id']; ?>" 
                       class="bg-gray-500 hover:bg-gray-600 text-white px-8 py-3 rounded-lg font-bold text-lg transition-colors duration-300">
                        📊 View Final Results
                    </a>
                <?php elseif ($currentRound && $currentRound['status'] === 'completed'): ?>
                    <div class="bg-yellow-100 rounded-lg p-6">
                        <h3 class="text-lg font-bold text-yellow-700 mb-2">⏳ Round <?php echo $team['current_round']; ?> Ended</h3>
                        <p class="text-yellow-600">Waiting for teacher to start the next round. Check back soon!</p>
                    </div>
                <?php else: ?>
                    <a href="play_game_pro.php?team_id=<?php echo $team['id']; ?>" 
                       class="bg-teal-500 hover:bg-teal-600 text-white px-8 py-3 rounded-lg font-bold text-lg transition-colors duration-300">
                        🎮 Play Game
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Join New Game Card -->
        <div class="bg-white rounded-xl shadow-lg p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Join Another Game</h2>
            <p class="text-gray-600 mb-6">Want to join a different game? You can join multiple games with different coupon codes.</p>
            
            <div class="text-center">
                <a href="join_game.php" 
                   class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-3 rounded-lg font-bold transition-colors duration-300">
                    🎮 Join New Game
                </a>
            </div>
        </div>
        
    </div>

    <script>
    // Real-time status checking for student dashboard
    const gameId = <?php echo $game['id']; ?>;
    const teamId = <?php echo $team['id']; ?>;
    
    let lastKnownGameStatus = '<?php echo $team['game_status']; ?>';
    let lastKnownRound = <?php echo $team['current_round']; ?>;
    
    function checkDashboardStatus() {
        fetch(`check_game_status.php?game_id=${gameId}&team_id=${teamId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Check if game status or round changed
                    if (data.game_status !== lastKnownGameStatus || data.current_round !== lastKnownRound) {
                        lastKnownGameStatus = data.game_status;
                        lastKnownRound = data.current_round;
                        
                        console.log('Game status changed in dashboard, reloading...');
                        setTimeout(() => window.location.reload(), 500);
                    }
                }
            })
            .catch(error => {
                console.log('Dashboard status check error:', error);
            });
    }
    
    // Check status every 2 seconds for dashboard updates
    setInterval(checkDashboardStatus, 2000);
    checkDashboardStatus(); // Initial check
    </script>

</body>
</html>