<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'game_engine.php';

// Check if student is in session (no database login required)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header('Location: join_game.php');
    exit;
}

$teamId = $_SESSION['team_id'];
$db = getDB();

// Get team and game data
$stmt = $db->prepare("
    SELECT t.*, g.* 
    FROM teams t
    JOIN games g ON t.game_id = g.id
    WHERE t.id = ?
");
$stmt->bind_param("i", $teamId);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if (!$result) {
    $_SESSION['error'] = 'Team not found';
    header('Location: student_dashboard.php');
    exit;
}

$team = [
    'id' => $result['id'],
    'team_name' => $result['team_name'],
    'cash_balance' => $result['cash_balance'],
    'game_id' => $result['game_id']
];

$game = [
    'id' => $result['game_id'],
    'server_name' => $result['server_name'],
    'status' => $result['status'],
    'current_round' => $result['current_round'],
    'total_rounds' => $result['total_rounds'],
    'lemon_price' => $result['lemon_price'],
    'sugar_price' => $result['sugar_price'],
    'barista_wage' => $result['barista_wage'],
    'barista_capacity' => $result['barista_capacity'],
    'fixed_monthly_cost' => $result['fixed_monthly_cost']
];

// Get inventory
$invStmt = $db->prepare("SELECT * FROM team_inventory WHERE team_id = ?");
$invStmt->bind_param("i", $teamId);
$invStmt->execute();
$inventory = $invStmt->get_result()->fetch_assoc();

// Check team status
$engine = new GameEngine();
$teamStatus = $engine->getTeamStatus($teamId);

// Get current round
$currentRound = null;
$currentBid = null;
if ($game['current_round'] > 0) {
    $roundStmt = $db->prepare("SELECT * FROM rounds WHERE game_id = ? AND round_number = ?");
    $roundStmt->bind_param("ii", $game['id'], $game['current_round']);
    $roundStmt->execute();
    $currentRound = $roundStmt->get_result()->fetch_assoc();
    
    // Get existing bid
    if ($currentRound) {
        $bidStmt = $db->prepare("SELECT * FROM team_bids WHERE team_id = ? AND round_id = ?");
        $bidStmt->bind_param("ii", $teamId, $currentRound['id']);
        $bidStmt->execute();
        $currentBid = $bidStmt->get_result()->fetch_assoc();
    }
}

// Handle bid submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_bid']) && $currentRound) {
    $engine = new GameEngine();
    
    $bidData = [
        'lemons_purchased' => intval($_POST['lemons'] ?? 0),
        'sugar_purchased' => intval($_POST['sugar'] ?? 0),
        'baristas_hired' => intval($_POST['baristas'] ?? 0),
        'production_quantity' => intval($_POST['produce'] ?? 0),
        'selling_price' => floatval($_POST['price'] ?? 0)
    ];
    
    try {
        $engine->submitBid($teamId, $currentRound['id'], $bidData);
        
        // Update team cash balance immediately
        $lemonCost = $bidData['lemons_purchased'] * $game['lemon_price'];
        $sugarCost = $bidData['sugar_purchased'] * $game['sugar_price'];
        $baristaCost = $bidData['baristas_hired'] * $game['barista_wage'];
        $fixedCost = $game['fixed_monthly_cost'];
        $totalCost = $lemonCost + $sugarCost + $baristaCost + $fixedCost;
        
        $updateCashStmt = $db->prepare("UPDATE teams SET cash_balance = cash_balance - ? WHERE id = ?");
        $updateCashStmt->bind_param("di", $totalCost, $teamId);
        $updateCashStmt->execute();
        
        $_SESSION['success'] = '✓ Bid submitted successfully! Cash deducted: ' . formatCurrency($totalCost);
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
    
    header('Location: play_game_pro.php?team_id=' . $teamId);
    exit;
}

// Get leaderboard
$leaderboardStmt = $db->prepare("SELECT team_name, cash_balance FROM teams WHERE game_id = ? ORDER BY cash_balance DESC LIMIT 5");
$leaderboardStmt->bind_param("i", $game['id']);
$leaderboardStmt->execute();
$leaderboard = $leaderboardStmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lemonade Lab - Premium UI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Winner Popup Modal -->
    <div id="winner-popup" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" style="display: none;">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0" id="winner-popup-content">
            <div class="bg-gradient-to-r from-yellow-100 to-yellow-200 rounded-t-2xl p-6 text-center">
                <div class="text-4xl mb-3">🏆</div>
                <h3 class="text-2xl font-bold text-yellow-800 mb-2" id="popup-winner-name">Team Alpha</h3>
                <p class="text-lg text-yellow-700" id="popup-winner-cash">Winner with $1,250.00</p>
            </div>
            
            <div class="p-6">
                <h4 class="font-semibold text-gray-700 mb-4">Final Leaderboard:</h4>
                <div id="popup-leaderboard" class="space-y-2">
                    <!-- Leaderboard will be populated here -->
                </div>
                
                <div class="mt-6 flex gap-3">
                    <button onclick="hideWinnerPopup()" 
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded-lg transition-colors">
                        Close
                    </button>
                    <a href="view_results.php?team_id=<?php echo $teamId; ?>" 
                       class="flex-1 bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg transition-colors text-center">
                        My Results
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Include custom modals and real-time polling -->
    <script src="custom_modals.js"></script>
    <script src="student.js"></script>
    <style>
        .header-bar {
            background-color: #FFD60A; /* Lemon Yellow */
        }
        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .alert-error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        .alert-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        .alert-info {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }
    </style>
</head>
<body class="bg-gradient-to-tr from-yellow-50 via-white to-green-50 min-h-screen flex flex-col items-center">

    <!-- Header -->
    <header class="w-full flex justify-between items-center header-bar px-6 py-4 shadow-lg">
        <h1 class="text-2xl font-extrabold text-gray-900 flex items-center">🍋 Lemonade Lab</h1>
        <div class="flex items-center gap-6">
            <div class="bg-white text-green-600 font-bold px-4 py-2 rounded-lg shadow">
                Cash: <?php echo formatCurrency($team['cash_balance']); ?>
            </div>
            <a href="student_dashboard.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition">← Dashboard</a>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition">Logout</a>
        </div>
    </header>

    <!-- Round & Timer -->
    <?php if ($currentRound && $currentRound['status'] === 'active'): ?>
    <section class="w-full max-w-6xl mt-6 bg-white rounded-2xl shadow-lg p-6 flex justify-between items-center">
        <div class="text-xl font-semibold text-gray-700">
            Round <span class="text-green-600"><?php echo $game['current_round']; ?>/<?php echo $game['total_rounds']; ?></span>
        </div>
        <div class="bg-black text-yellow-300 font-mono text-2xl px-6 py-2 rounded-lg shadow" id="timer">
            ⏱ <?php echo formatTime(getRemainingTime(strtotime($currentRound['ends_at']))); ?>
        </div>
    </section>
    <?php else: ?>
    <section class="w-full max-w-6xl mt-6 bg-white rounded-2xl shadow-lg p-6 flex justify-between items-center">
        <div class="text-xl font-semibold text-gray-700">
            Round <span class="text-green-600"><?php echo $game['current_round']; ?>/<?php echo $game['total_rounds']; ?></span>
        </div>
        <div class="text-gray-500 font-semibold">
            <?php if ($game['status'] === 'setup'): ?>
                Waiting for teacher to start
            <?php elseif ($game['status'] === 'paused'): ?>
                ⏸️ Game Paused
            <?php elseif ($game['status'] === 'completed'): ?>
                ✅ Game Completed
            <?php elseif ($currentRound && $currentRound['status'] === 'completed'): ?>
                ⏳ Round <?php echo $game['current_round']; ?> ended - Waiting for next round
            <?php else: ?>
                🎮 Game Status: <?php echo ucfirst($game['status']); ?>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Alerts -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="w-full max-w-6xl mt-4 alert-success text-white px-6 py-4 rounded-xl shadow-lg">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="w-full max-w-6xl mt-4 alert-error text-white px-6 py-4 rounded-xl shadow-lg">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['info'])): ?>
    <div class="w-full max-w-6xl mt-4 bg-blue-600 text-white px-6 py-4 rounded-xl shadow-lg">
        <?php echo $_SESSION['info']; unset($_SESSION['info']); ?>
            </div>
    <?php endif; ?>
    
    <!-- Status Alerts -->
    <?php if ($teamStatus['status'] === 'eliminated'): ?>
    <div class="w-full max-w-6xl mt-4 alert-error text-white px-6 py-4 rounded-xl shadow-lg">
        <h3 class="text-xl font-bold mb-2">🚫 Team Eliminated</h3>
        <p class="mb-2"><strong>Your team has been eliminated due to insufficient funds.</strong></p>
        <p class="mb-2">Final Cash Balance: <?php echo formatCurrency($teamStatus['cash_balance']); ?></p>
        <p>You can still view the leaderboard and watch other teams compete.</p>
            </div>
    <?php elseif ($teamStatus['status'] === 'warning'): ?>
    <div class="w-full max-w-6xl mt-4 alert-warning text-white px-6 py-4 rounded-xl shadow-lg">
        <h3 class="text-xl font-bold mb-2">⚠️ Low Cash Warning</h3>
        <p class="mb-2"><strong>Your cash balance is critically low!</strong></p>
        <p class="mb-2">Current Balance: <?php echo formatCurrency($teamStatus['cash_balance']); ?></p>
        <p class="mb-2">You need at least <?php echo formatCurrency(MINIMUM_CASH_THRESHOLD); ?> to continue playing.</p>
        <p><strong>Strategy Tip:</strong> Focus on profitable sales and reduce costs!</p>
            </div>
            <?php endif; ?>
            
    <!-- Main Game Area -->
    <main class="w-full max-w-6xl mt-6 grid gap-6 <?php echo $showLeaderboard ? 'grid-cols-3' : 'grid-cols-1'; ?>">

        <!-- Left: Resources -->
        <div class="<?php echo $showLeaderboard ? 'col-span-2' : 'col-span-1'; ?> space-y-6">

            <!-- Inventory Cards -->
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-yellow-100 rounded-2xl shadow p-4 text-center">
                    <div class="text-4xl">🍋</div>
                    <div class="text-lg font-bold"><?php echo $inventory['lemons']; ?> Lemons</div>
                </div>
                <div class="bg-blue-100 rounded-2xl shadow p-4 text-center">
                    <div class="text-4xl">🧂</div>
                    <div class="text-lg font-bold"><?php echo $inventory['sugar']; ?> Sugar</div>
                </div>
                <div class="bg-pink-100 rounded-2xl shadow p-4 text-center">
                    <div class="text-4xl">👩‍🍳</div>
                    <div class="text-lg font-bold"><?php echo $inventory['baristas']; ?> Baristas</div>
                    <div class="text-sm text-gray-600 mt-1">
                        Capacity: <?php echo $inventory['baristas'] * $game['barista_capacity']; ?> glasses
                    </div>
                </div>
            </div>
            
            <!-- Current Bid Status -->
            <?php if ($currentBid): ?>
            <div class="bg-yellow-50 border-2 border-yellow-200 rounded-2xl shadow p-6">
                <h2 class="text-xl font-bold mb-4 text-yellow-800">📋 Current Bid Submitted</h2>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div><strong>Production:</strong> <?php echo $currentBid['production_quantity']; ?> glasses</div>
                    <div><strong>Price:</strong> <?php echo formatCurrency($currentBid['selling_price']); ?> each</div>
                    <div><strong>Lemons:</strong> <?php echo $currentBid['lemons_purchased']; ?> purchased</div>
                    <div><strong>Sugar:</strong> <?php echo $currentBid['sugar_purchased']; ?> purchased</div>
                    <div><strong>Baristas:</strong> <?php echo $currentBid['baristas_hired']; ?> hired</div>
                    <div><strong>Total Cost:</strong> <?php echo formatCurrency($currentBid['total_cost']); ?></div>
                </div>
                <p class="text-yellow-700 mt-2 text-sm">You can update your bid before the timer ends</p>
                    </div>
            <?php endif; ?>

            <!-- Costs Summary -->
            <div class="bg-white rounded-2xl shadow p-6">
                <h2 class="text-xl font-bold mb-4">💰 Costs Summary</h2>
                <ul class="space-y-2 text-gray-600">
                    <li class="flex justify-between"><span>Lemons (<?php echo formatCurrency($game['lemon_price']); ?> each)</span><span id="lemonCost">$0.00</span></li>
                    <li class="flex justify-between"><span>Sugar (<?php echo formatCurrency($game['sugar_price']); ?> each)</span><span id="sugarCost">$0.00</span></li>
                    <li class="flex justify-between"><span>Baristas (<?php echo formatCurrency($game['barista_wage']); ?> each)</span><span id="baristaCost">$0.00</span></li>
                    <li class="flex justify-between"><span>Fixed Cost</span><span>$<?php echo number_format($game['fixed_monthly_cost'], 2); ?></span></li>
                </ul>
                <div class="flex justify-between mt-4 font-bold text-gray-800">
                    <span>Total</span><span id="totalCost">$<?php echo number_format($game['fixed_monthly_cost'], 2); ?></span>
                    </div>
                <div class="flex justify-between mt-2 font-bold" id="cashAfterContainer">
                    <span>Cash After</span><span id="cashAfter" class="<?php echo $team['cash_balance'] < $game['fixed_monthly_cost'] ? 'text-red-600' : 'text-green-600'; ?>">
                        $<?php echo number_format($team['cash_balance'] - $game['fixed_monthly_cost'], 2); ?>
                    </span>
                </div>
                    </div>
                    
            <!-- Input Actions -->
            <?php if ($currentRound && $currentRound['status'] === 'active' && $teamStatus['status'] !== 'eliminated'): ?>
            <div class="bg-white rounded-2xl shadow p-6">
                <h2 class="text-xl font-bold mb-4">⚡ Make Your Move</h2>
                <form method="POST" class="space-y-4">
                    <div class="grid grid-cols-5 gap-4 items-center">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Lemons</label>
                            <input type="number" name="lemons" placeholder="0" min="0" 
                                   class="w-full p-3 border rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-transparent"
                                   value="<?php echo $currentBid ? $currentBid['lemons_purchased'] : ''; ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Sugar</label>
                            <input type="number" name="sugar" placeholder="0" min="0"
                                   class="w-full p-3 border rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $currentBid ? $currentBid['sugar_purchased'] : ''; ?>">
                    </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Baristas</label>
                            <input type="number" name="baristas" placeholder="0" min="0"
                                   class="w-full p-3 border rounded-xl focus:ring-2 focus:ring-pink-500 focus:border-transparent"
                                   value="<?php echo $currentBid ? $currentBid['baristas_hired'] : ''; ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Produce</label>
                            <input type="number" name="produce" placeholder="0" min="0" required
                                   class="w-full p-3 border rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                   value="<?php echo $currentBid ? $currentBid['production_quantity'] : ''; ?>">
                    </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Price $</label>
                            <input type="number" name="price" placeholder="1.50" step="0.01" min="0" required
                                   class="w-full p-3 border rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                   value="<?php echo $currentBid ? $currentBid['selling_price'] : '1.50'; ?>">
                        </div>
                    </div>
                    <div class="mt-6 text-center">
                        <button type="submit" name="submit_bid" 
                                class="bg-gradient-to-r from-green-400 to-green-600 text-white font-bold py-4 px-12 rounded-2xl text-lg shadow-lg hover:scale-105 transition transform">
                            🚀 Submit Bid
                        </button>
                    </div>
                </form>
            </div>
            <?php elseif ($game['status'] === 'setup'): ?>
            <div class="bg-blue-50 border-2 border-blue-200 rounded-2xl shadow p-6 text-center">
                <h3 class="text-xl font-bold text-blue-800 mb-2">⏳ Waiting for Game to Start</h3>
                <p class="text-blue-700">The teacher hasn't started the game yet. Please wait for Round 1 to begin.</p>
                </div>
            <?php elseif ($game['status'] === 'completed'): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-2xl shadow p-6 text-center">
                <h3 class="text-xl font-bold text-green-800 mb-2">🎉 Game Completed!</h3>
                <p class="text-green-700 mb-4">View your final results and performance analysis.</p>
                
                <!-- Winner Information Card -->
                <?php 
                // Get winner information
                $winnerStmt = $db->prepare("SELECT team_name, cash_balance FROM teams WHERE game_id = ? ORDER BY cash_balance DESC LIMIT 1");
                $winnerStmt->bind_param("i", $game['id']);
                $winnerStmt->execute();
                $winner = $winnerStmt->get_result()->fetch_assoc();
                $isWinner = $winner && $winner['team_name'] === $team['team_name'];
                ?>
                
                <?php if ($winner): ?>
                <div class="bg-gradient-to-r from-yellow-100 to-yellow-200 rounded-xl p-4 mb-4 border-2 border-yellow-300">
                    <div class="flex items-center justify-center mb-2">
                        <span class="text-2xl mr-2"><?php echo $isWinner ? '🏆' : '🎉'; ?></span>
                        <span class="text-lg font-bold <?php echo $isWinner ? 'text-yellow-800' : 'text-green-800'; ?>">
                            <?php echo $isWinner ? 'YOU WON!' : 'Game Completed!'; ?>
                        </span>
                    </div>
                    <div class="text-sm text-gray-700">
                        <strong>Winner:</strong> <?php echo htmlspecialchars($winner['team_name']); ?> 
                        <span class="font-bold text-green-600">(<?php echo formatCurrency($winner['cash_balance']); ?>)</span>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="flex gap-4 justify-center">
                    <a href="view_results.php?team_id=<?php echo $teamId; ?>" 
                       class="bg-gradient-to-r from-green-400 to-green-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg hover:scale-105 transition transform inline-block">
                        📊 View My Results
                    </a>
                    <button onclick="showWinnerPopup()" 
                            class="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg hover:scale-105 transition transform inline-block">
                        🏆 View Winner
                    </button>
                </div>
            </div>
            <?php endif; ?>

        </div>
        
        <!-- Right: Leaderboard (only show when there's a winner) -->
        <?php 
        // Show leaderboard only when:
        // 1. Game is completed
        // 2. Or when there's a clear winner (top team has significantly more cash)
        $showLeaderboard = false;
        if ($game['status'] === 'completed') {
            $showLeaderboard = true;
        } elseif (count($leaderboard) > 1) {
            // Check if there's a clear winner (top team has at least 50% more cash than second place)
            $topTeam = $leaderboard[0];
            $secondTeam = $leaderboard[1] ?? null;
            if ($secondTeam && $topTeam['cash_balance'] > 0 && 
                ($topTeam['cash_balance'] - $secondTeam['cash_balance']) >= ($topTeam['cash_balance'] * 0.5)) {
                $showLeaderboard = true;
            }
        }
        ?>
        
        <?php if ($showLeaderboard): ?>
        <div class="bg-white rounded-2xl shadow p-6">
            <h2 class="text-xl font-bold mb-4">🏆 Winner Leaderboard</h2>
            <div class="space-y-3">
                <?php $rank = 1; foreach ($leaderboard as $entry): ?>
                <div class="rounded-xl p-3 flex justify-between items-center <?php 
                    echo $rank === 1 ? 'bg-yellow-100' : ($rank === 2 ? 'bg-gray-100' : 'bg-gray-50'); 
                ?> <?php echo $entry['team_name'] === $team['team_name'] ? 'ring-2 ring-blue-500' : ''; ?>">
                    <span class="font-bold">
                        <?php 
                        echo $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : '🥉');
                        echo ' ' . htmlspecialchars($entry['team_name']);
                        if ($entry['team_name'] === $team['team_name']) echo ' (You)';
                        ?>
                    </span>
                    <span class="text-green-700 font-bold"><?php echo formatCurrency($entry['cash_balance']); ?></span>
                </div>
                <?php $rank++; endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </main>
    
    <!-- JavaScript -->
    <script>
        // Cost calculation
        document.addEventListener('DOMContentLoaded', function() {
    const lemonPrice = <?php echo $game['lemon_price']; ?>;
    const sugarPrice = <?php echo $game['sugar_price']; ?>;
    const baristaWage = <?php echo $game['barista_wage']; ?>;
    const fixedCost = <?php echo $game['fixed_monthly_cost']; ?>;
    const currentCash = <?php echo $team['cash_balance']; ?>;
    
            const inputs = ['lemons', 'sugar', 'baristas'];
            const prices = [lemonPrice, sugarPrice, baristaWage];
            const costElements = ['lemonCost', 'sugarCost', 'baristaCost'];
    
    function calculateCosts() {
                let totalCost = fixedCost;
                
                inputs.forEach((input, index) => {
                    const value = parseInt(document.querySelector(`input[name="${input}"]`)?.value || 0);
                    const cost = value * prices[index];
                    document.getElementById(costElements[index]).textContent = '$' + cost.toFixed(2);
                    totalCost += cost;
                });
                
                document.getElementById('totalCost').textContent = '$' + totalCost.toFixed(2);
                
        const cashAfter = currentCash - totalCost;
                const cashAfterEl = document.getElementById('cashAfter');
                const cashAfterContainer = document.getElementById('cashAfterContainer');
                
                cashAfterEl.textContent = '$' + cashAfter.toFixed(2);
                
                if (cashAfter < 0) {
                    cashAfterEl.className = 'text-red-600 font-bold';
                    cashAfterContainer.className = 'flex justify-between mt-2 font-bold bg-red-50 p-2 rounded-lg';
                } else if (cashAfter < <?php echo ELIMINATION_WARNING_THRESHOLD; ?>) {
                    cashAfterEl.className = 'text-yellow-600 font-bold';
                    cashAfterContainer.className = 'flex justify-between mt-2 font-bold bg-yellow-50 p-2 rounded-lg';
                } else {
                    cashAfterEl.className = 'text-green-600 font-bold';
                    cashAfterContainer.className = 'flex justify-between mt-2 font-bold bg-green-50 p-2 rounded-lg';
                }
            }
            
            inputs.forEach(input => {
                const element = document.querySelector(`input[name="${input}"]`);
                if (element) element.addEventListener('input', calculateCosts);
            });
            
            // Initial calculation
    calculateCosts();
    
            // Timer countdown
    <?php if ($currentRound && $currentRound['status'] === 'active'): ?>
    const endTime = <?php echo strtotime($currentRound['ends_at']); ?> * 1000;
            let timerInterval = null;
            let gamePaused = false;
    
    function updateTimer() {
                // Don't update timer if game is paused
                if (gamePaused) {
                    return;
                }
                
        const now = Date.now();
        const remaining = Math.max(0, Math.floor((endTime - now) / 1000));
        
        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        const timerEl = document.getElementById('timer');
                
        if (timerEl) {
                    if (remaining > 0) {
                        timerEl.textContent = '⏱ ' + m + ':' + s.toString().padStart(2, '0');
                        timerEl.style.color = remaining < 60 ? '#ef4444' : '#fbbf24';
                    } else {
                        timerEl.textContent = '⏱ 0:00';
                        timerEl.style.color = '#ef4444';
                    }
                }
                
                // Don't auto-refresh - let the status check handle state changes
            }
            
    updateTimer();
            timerInterval = setInterval(updateTimer, 1000);
            
            // Real-time status check
            const gameId = <?php echo $game['id']; ?>;
            const teamId = <?php echo $teamId; ?>;
            
        let lastKnownRound = <?php echo $game['current_round']; ?>;
        let lastKnownGameStatus = '<?php echo $game['status']; ?>';
        let lastKnownRoundStatus = '<?php echo $currentRound ? $currentRound['status'] : 'none'; ?>';
        
        // Function to update game status UI dynamically
        function updateGameStatusUI() {
            // Fetch latest game status
            fetch(`check_game_status.php?game_id=${gameId}&team_id=${teamId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateGameDisplay(data);
                    }
                })
                .catch(error => {
                    console.log('UI update error:', error);
                });
        }
        
        // Function to update game display elements
        function updateGameDisplay(data) {
            // Update round display
            const roundDisplay = document.querySelector('.text-2xl.font-bold');
            if (roundDisplay) {
                roundDisplay.textContent = `Round ${data.current_round}/${data.total_rounds}`;
            }
            
            // Update status message
            const statusText = document.querySelector('.text-lg.font-semibold');
            if (statusText) {
                if (data.round_status === 'started' || data.round_status === 'active') {
                    statusText.textContent = 'Game Active';
                    statusText.className = 'text-lg font-semibold text-green-600';
                } else if (data.round_status === 'paused') {
                    statusText.textContent = 'Game Paused';
                    statusText.className = 'text-lg font-semibold text-yellow-600';
                } else if (data.round_status === 'ended' || data.round_status === 'completed') {
                    statusText.textContent = 'Round Ended';
                    statusText.className = 'text-lg font-semibold text-red-600';
                } else {
                    statusText.textContent = 'Waiting for teacher to start';
                    statusText.className = 'text-lg font-semibold text-blue-600';
                }
            }
            
            // Update timer display when round ends
            const timerEl = document.getElementById('timer');
            if (timerEl) {
                if (data.is_game_completed) {
                    // Game completed - show winner
                    const winnerText = data.winner ? data.winner.team_name : 'Unknown';
                    timerEl.textContent = `🏆 ${winnerText} WINS!`;
                    timerEl.className = 'bg-yellow-500 text-white font-mono text-lg px-3 py-2 rounded-lg font-bold';
                    gamePaused = true; // Stop the timer countdown
                    
                    // Clear the timer interval
                    if (typeof timerInterval !== 'undefined') {
                        clearInterval(timerInterval);
                    }
                } else if (data.round_status === 'ended' || data.round_status === 'completed') {
                    // Round has ended - stop timer and show ended status
                    timerEl.textContent = 'Round Ended';
                    timerEl.className = 'bg-red-500 text-white font-mono text-lg px-3 py-2 rounded-lg';
                    gamePaused = true; // Stop the timer countdown
                    
                    // Clear the timer interval
                    if (typeof timerInterval !== 'undefined') {
                        clearInterval(timerInterval);
                    }
                } else if (data.round_status === 'started' || data.round_status === 'active') {
                    // Round is active - ensure timer is running
                    gamePaused = false;
                    // Timer will resume automatically
                } else if (data.round_status === 'paused') {
                    // Round is paused
                    timerEl.textContent = '⏸️ PAUSED';
                    timerEl.className = 'bg-yellow-500 text-white font-mono text-lg px-3 py-2 rounded-lg';
                    gamePaused = true;
                }
            }
            
            // Update waiting message
            const waitingContainer = document.querySelector('.bg-gray-100.rounded-xl.p-6');
            if (waitingContainer) {
                if (data.is_game_completed || (data.has_winner && data.round_status === 'ended')) {
                    // Show game completed with winner
                    const winnerText = data.winner ? data.winner.team_name : 'Unknown';
                    const isCurrentPlayerWinner = data.winner && data.winner.team_name === '<?php echo $team['team_name']; ?>';
                    
                    waitingContainer.innerHTML = `
                        <div class="flex items-center justify-center text-center">
                            <span class="text-4xl mr-3">${isCurrentPlayerWinner ? '🏆' : '🎉'}</span>
                            <div>
                                <div class="text-xl font-bold ${isCurrentPlayerWinner ? 'text-yellow-600' : 'text-green-600'}">${isCurrentPlayerWinner ? 'YOU WON!' : 'Game Completed!'}</div>
                                <div class="text-lg font-semibold text-gray-700">Winner: ${winnerText}</div>
                                <div class="text-sm text-gray-600">Final cash: ${data.winner ? '$' + parseFloat(data.winner.cash_balance).toFixed(2) : 'N/A'}</div>
                            </div>
                        </div>
                    `;
                    waitingContainer.style.display = 'block';
                } else if (data.round_status === 'ended' || data.round_status === 'completed') {
                    // Show round ended message
                    waitingContainer.innerHTML = `
                        <div class="flex items-center justify-center text-center">
                            <span class="text-2xl mr-3">🏁</span>
                            <div>
                                <div class="text-lg font-semibold text-red-600">Round ${data.current_round} Ended</div>
                                <div class="text-sm text-gray-600">Waiting for the next round to begin...</div>
                            </div>
                        </div>
                    `;
                    waitingContainer.style.display = 'block';
                } else if (data.round_status === 'paused') {
                    // Show paused message
                    waitingContainer.innerHTML = `
                        <div class="flex items-center justify-center text-center">
                            <span class="text-2xl mr-3">⏸️</span>
                            <div>
                                <div class="text-lg font-semibold text-yellow-600">Game Paused</div>
                                <div class="text-sm text-gray-600">The teacher has paused the game. Please wait...</div>
                            </div>
                        </div>
                    `;
                    waitingContainer.style.display = 'block';
                } else if (data.round_status === 'started' || data.round_status === 'active') {
                    // Hide waiting message when game is active
                    waitingContainer.style.display = 'none';
                } else {
                    // Show waiting for start message
                    waitingContainer.innerHTML = `
                        <div class="flex items-center justify-center text-center">
                            <span class="text-2xl mr-3">⏳</span>
                            <div>
                                <div class="text-lg font-semibold text-blue-600">Waiting for Game to Start</div>
                                <div class="text-sm text-gray-600">The teacher hasn't started the game yet. Please wait for Round 1 to begin.</div>
                            </div>
                        </div>
                    `;
                    waitingContainer.style.display = 'block';
                }
            }
        }
        
        function checkGameStatus() {
            fetch(`check_game_status.php?game_id=${gameId}&team_id=${teamId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        console.log('Student status check:', data);
                        // Reset connection error count on successful response
                        if (typeof window.connectionErrorCount !== 'undefined') {
                            window.connectionErrorCount = 0;
                        }
                        // Check if round has changed
                        if (data.current_round > lastKnownRound) {
                            lastKnownRound = data.current_round;
                            showRoundChangeNotification(data.current_round);
                            // Update UI dynamically instead of reloading page
                            setTimeout(() => updateGameStatusUI(), 3000);
                        }
                        
                        // Check if game status changed (pause/resume/start/round ended)
                        if (data.game_status !== lastKnownGameStatus || data.round_status !== lastKnownRoundStatus) {
                            lastKnownGameStatus = data.game_status;
                            lastKnownRoundStatus = data.round_status;
                            
                            // Update UI dynamically instead of reloading page
                            console.log('Game status changed, updating UI...');
                            updateGameDisplay(data); // Use the new function for immediate updates
                            
                            // Show custom notifications for status changes
                            if (typeof customAlert !== 'undefined') {
                                if (data.is_game_completed) {
                                    const winnerText = data.winner ? data.winner.team_name : 'Unknown';
                                    const isCurrentPlayerWinner = data.winner && data.winner.team_name === '<?php echo $team['team_name']; ?>';
                                    
                                    // Show winner popup automatically when game completes
                                    setTimeout(() => {
                                        showWinnerPopup();
                                    }, 1000);
                                    
                                    customAlert(
                                        isCurrentPlayerWinner ? 
                                            `🎉 Congratulations! You won with $${parseFloat(data.winner.cash_balance).toFixed(2)}!` :
                                            `Game completed! Winner: ${winnerText} with $${parseFloat(data.winner.cash_balance).toFixed(2)}`,
                                        null, 
                                        isCurrentPlayerWinner ? 'YOU WON!' : 'Game Completed', 
                                        isCurrentPlayerWinner ? '🏆' : '🎉'
                                    );
                                } else if (data.round_status === 'ended' || data.round_status === 'completed') {
                                    customAlert(`Round ${data.current_round} has ended!`, null, 'Round Ended', '🏁');
                                } else if (data.round_status === 'paused') {
                                    customAlert('Game has been paused by the teacher.', null, 'Game Paused', '⏸️');
                                }
                            }
                        }
                            const timerEl = document.getElementById('timer');
                            
                            // Handle round end status immediately
                            if (data.round_status === 'ended' || data.round_status === 'completed') {
                                // Round has ended - stop timer immediately
                                gamePaused = true;
                                
                                if (timerEl) {
                                    timerEl.textContent = 'Round Ended';
                                    timerEl.className = 'bg-red-500 text-white font-mono text-lg px-3 py-2 rounded-lg';
                                }
                                
                                // Disable form inputs
                                const formInputs = document.querySelectorAll('input, button');
                                formInputs.forEach(input => {
                                    if (input.type !== 'hidden') {
                                        input.disabled = true;
                                    }
                                });
                                
                                // Clear timer interval
                                if (typeof timerInterval !== 'undefined') {
                                    clearInterval(timerInterval);
                                }
                            } else if (data.is_paused) {
                                // Set game as paused - this stops the timer countdown
                                gamePaused = true;
                                
                                if (timerEl) {
                                    timerEl.textContent = '⏸️ PAUSED';
                                    timerEl.style.color = '#ff6b35';
                                }
                                
                                // Disable form inputs
                                const formInputs = document.querySelectorAll('input, button');
                                formInputs.forEach(input => {
                                    if (input.type !== 'hidden') {
                                        input.disabled = true;
                                    }
                                });
                                
                                // Show pause alert
                                showPauseAlert();
                            } else if (data.game_status === 'completed') {
                                // Game completed - show completion message
                                gamePaused = true; // Stop timer
                                
                                if (timerEl) {
                                    timerEl.textContent = '✅ COMPLETED';
                                    timerEl.style.color = '#10b981';
                                }
                                
                                // Disable all inputs
                                const formInputs = document.querySelectorAll('input, button');
                                formInputs.forEach(input => {
                                    if (input.type !== 'hidden') {
                                        input.disabled = true;
                                    }
                                });
                                
                                showCompletionAlert();
                            } else {
                                // Game is active - resume timer countdown
                                gamePaused = false;
                                
                                // Enable form inputs
                                const formInputs = document.querySelectorAll('input, button');
                                formInputs.forEach(input => {
                                    input.disabled = false;
                                });
                                
                                // Hide any pause/completion alerts
                                hideAlerts();
                                
                                // Resume timer countdown if it was paused
                                if (timerEl && timerEl.textContent.includes('PAUSED')) {
                                    // Timer will resume automatically since gamePaused is now false
                                    // and updateTimer() will start working again
                                }
                            }
                        }
                    })
                .catch(error => {
                    console.error('Status check error:', error);
                    // Don't show connection lost modal for every error
                    // Only show it after multiple consecutive failures
                    if (typeof window.connectionErrorCount === 'undefined') {
                        window.connectionErrorCount = 0;
                    }
                    window.connectionErrorCount++;
                    
                    if (window.connectionErrorCount >= 3 && typeof customAlert !== 'undefined') {
                        customAlert('Connection lost. Attempting to reconnect...', null, 'Connection Issue', '⚠️');
                        window.connectionErrorCount = 0; // Reset counter
                    }
                });
            }
            
            function showPauseAlert() {
                let alert = document.getElementById('pause-alert');
                if (!alert) {
                    alert = document.createElement('div');
                    alert.id = 'pause-alert';
                    alert.className = 'w-full max-w-6xl mt-4 bg-orange-500 text-white px-6 py-4 rounded-xl shadow-lg fixed top-20 left-1/2 transform -translate-x-1/2 z-50';
                    alert.innerHTML = '<div class="flex items-center justify-center"><span class="text-xl font-bold">⏸️ Game Paused</span></div>';
                    document.body.appendChild(alert);
                }
            }
            
            function showCompletionAlert() {
                let alert = document.getElementById('completion-alert');
                if (!alert) {
                    alert = document.createElement('div');
                    alert.id = 'completion-alert';
                    alert.className = 'w-full max-w-6xl mt-4 bg-green-500 text-white px-6 py-4 rounded-xl shadow-lg fixed top-20 left-1/2 transform -translate-x-1/2 z-50';
                    alert.innerHTML = '<div class="flex items-center justify-center"><span class="text-xl font-bold">🎉 Game Completed!</span></div>';
                    document.body.appendChild(alert);
                }
            }
            
            function hideAlerts() {
                const pauseAlert = document.getElementById('pause-alert');
                const completionAlert = document.getElementById('completion-alert');
                if (pauseAlert) pauseAlert.remove();
                if (completionAlert) completionAlert.remove();
            }
            
            function showRoundChangeNotification(newRound) {
                let alert = document.getElementById('round-change-alert');
                if (!alert) {
                    alert = document.createElement('div');
                    alert.id = 'round-change-alert';
                    alert.className = 'w-full max-w-6xl mt-4 bg-blue-500 text-white px-6 py-4 rounded-xl shadow-lg fixed top-20 left-1/2 transform -translate-x-1/2 z-50';
                    alert.innerHTML = `
                        <div class="flex items-center justify-center">
                            <div class="text-center">
                                <div class="text-xl font-bold">🎉 New Round Started!</div>
                                <div class="text-sm">Round ${newRound} is now active. Submit your bid!</div>
                            </div>
                        </div>
                    `;
                    document.body.appendChild(alert);
                    
                    // Auto-remove after 5 seconds
                    setTimeout(() => {
                        if (alert) alert.remove();
                    }, 5000);
                    
                    // Update UI dynamically instead of reloading page
                    setTimeout(() => {
                        updateGameStatusUI();
                    }, 3000);
                }
            }
            
            setInterval(checkGameStatus, 1000);
            checkGameStatus();
            
        // Initialize real-time polling system (temporarily disabled to fix connection issues)
        // if (typeof GameStatusPoller !== 'undefined') {
        //     window.gamePoller = new GameStatusPoller(gameId, {
        //         pollInterval: 2000, // Poll every 2 seconds
        //         onStatusUpdate: function(data) {
        //             console.log('Real-time status update:', data);
        //             updateGameDisplay(data);
        //             
        //             // Show custom notifications for status changes
        //             if (data.round_status === 'started') {
        //                 customAlert(`Round ${data.current_round} has started! 🎮`, null, 'Round Started', '▶️');
        //             } else if (data.round_status === 'paused') {
        //                 customAlert('Game has been paused by the teacher.', null, 'Game Paused', '⏸️');
        //             } else if (data.round_status === 'ended') {
        //                 customAlert(`Round ${data.current_round} has ended!`, null, 'Round Ended', '🏁');
        //             }
        //         },
        //         onError: function(error) {
        //             console.error('Real-time polling error:', error);
        //         },
        //         onConnectionLost: function(error) {
        //             console.error('Real-time connection lost:', error);
        //             customAlert('Connection lost. Attempting to reconnect...', null, 'Connection Issue', '⚠️');
        //         }
        //     });
        // }
        
        // Winner popup functions
        function showWinnerPopup() {
            const popup = document.getElementById('winner-popup');
            const content = document.getElementById('winner-popup-content');
            
            // Fetch current winner data
            fetch(`check_game_status.php?game_id=${gameId}&team_id=${teamId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.winner) {
                        // Update popup content
                        document.getElementById('popup-winner-name').textContent = data.winner.team_name;
                        document.getElementById('popup-winner-cash').textContent = `Winner with $${parseFloat(data.winner.cash_balance).toFixed(2)}`;
                        
                        // Update leaderboard
                        const leaderboardContainer = document.getElementById('popup-leaderboard');
                        if (data.leaderboard && data.leaderboard.length > 0) {
                            leaderboardContainer.innerHTML = data.leaderboard.map((team, index) => `
                                <div class="flex justify-between items-center p-2 rounded ${index === 0 ? 'bg-yellow-100' : index === 1 ? 'bg-gray-100' : 'bg-gray-50'}">
                                    <span class="font-medium">${index === 0 ? '🥇' : index === 1 ? '🥈' : '🥉'} ${team.team_name}</span>
                                    <span class="font-bold">$${parseFloat(team.cash_balance).toFixed(2)}</span>
                                </div>
                            `).join('');
                        }
                        
                        // Show popup with animation
                        popup.style.display = 'flex';
                        setTimeout(() => {
                            content.style.transform = 'scale(1)';
                            content.style.opacity = '1';
                        }, 10);
                    }
                })
                .catch(error => {
                    console.error('Error fetching winner data:', error);
                    customAlert('Error loading winner information', null, 'Error', '❌');
                });
        }
        
        function hideWinnerPopup() {
            const popup = document.getElementById('winner-popup');
            const content = document.getElementById('winner-popup-content');
            
            content.style.transform = 'scale(0.95)';
            content.style.opacity = '0';
            
            setTimeout(() => {
                popup.style.display = 'none';
            }, 300);
        }
        
        // Close popup when clicking outside
        document.getElementById('winner-popup').addEventListener('click', function(e) {
            if (e.target === this) {
                hideWinnerPopup();
            }
        });
    <?php endif; ?>
        });
    </script>

</body>
</html>