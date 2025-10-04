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
        'lemons_purchased' => intval($_POST['lemons_purchased'] ?? 0),
        'sugar_purchased' => intval($_POST['sugar_purchased'] ?? 0),
        'baristas_hired' => intval($_POST['baristas_hired'] ?? 0),
        'production_quantity' => intval($_POST['production_quantity'] ?? 0),
        'selling_price' => floatval($_POST['selling_price'] ?? 0)
    ];
    
    try {
        $engine->submitBid($teamId, $currentRound['id'], $bidData);
        $_SESSION['success'] = 'Bid submitted successfully!';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
    
    header('Location: play_game.php?team_id=' . $teamId);
    exit;
}

// Get leaderboard
$leaderboardStmt = $db->prepare("SELECT team_name, cash_balance FROM teams WHERE game_id = ? ORDER BY cash_balance DESC LIMIT 10");
$leaderboardStmt->bind_param("i", $game['id']);
$leaderboardStmt->execute();
$leaderboard = $leaderboardStmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Play - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="dashboard-container">
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['info'])): ?>
        <div class="alert alert-info">
            <?php echo htmlspecialchars($_SESSION['info']); unset($_SESSION['info']); ?>
        </div>
        <?php endif; ?>
        
        <div class="dashboard-header">
            <h1>🍋 <?php echo htmlspecialchars($team['team_name']); ?></h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($game['server_name']); ?></span>
                <a href="student_dashboard.php" class="btn btn-secondary btn-small">← Dashboard</a>
                <a href="logout.php" class="btn btn-danger btn-small">Logout</a>
            </div>
        </div>
        
        <?php if ($currentRound && $currentRound['status'] === 'active'): 
            $remaining = getRemainingTime(strtotime($currentRound['ends_at']));
        ?>
        <div class="timer-bar">
            <span>Round <?php echo $game['current_round']; ?> of <?php echo $game['total_rounds']; ?></span>
            <span>|</span>
            <span class="timer" style="color: <?php echo $remaining < 60 ? '#ef4444' : '#f59e0b'; ?>">
                ⏱️ <?php echo formatTime($remaining); ?>
            </span>
            <span>|</span>
            <span>Your Cash: <strong><?php echo formatCurrency($team['cash_balance']); ?></strong></span>
        </div>
        <?php elseif ($currentRound && $currentRound['status'] === 'completed'): ?>
        <div class="timer-bar" style="background-color: #fef3c7; color: #92400e;">
            <span>Round <?php echo $game['current_round']; ?> of <?php echo $game['total_rounds']; ?> - ENDED</span>
            <span>|</span>
            <span>⏳ Waiting for teacher to start next round</span>
            <span>|</span>
            <span>Your Cash: <strong><?php echo formatCurrency($team['cash_balance']); ?></strong></span>
        </div>
        <?php endif; ?>
        
        <div class="dashboard-content">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($game['status'] === 'setup'): ?>
                <div class="alert alert-info">
                    <h3>Waiting for Teacher to Start</h3>
                    <p>The game hasn't started yet. Please wait for your teacher to begin Round 1.</p>
                </div>
            <?php elseif ($game['status'] === 'completed'): ?>
                <div class="alert alert-success">
                    <h3>Game Completed!</h3>
                    <p>View your final results and performance analysis.</p>
                    <a href="view_results.php?team_id=<?php echo $teamId; ?>" class="btn btn-primary">View Results</a>
                </div>
            <?php elseif ($teamStatus['status'] === 'eliminated'): ?>
                <div class="alert alert-error">
                    <h3>🚫 Team Eliminated</h3>
                    <p><strong>Your team has been eliminated due to insufficient funds.</strong></p>
                    <p>Final Cash Balance: <?php echo formatCurrency($teamStatus['cash_balance']); ?></p>
                    <p>You can still view the leaderboard and watch other teams compete.</p>
                </div>
            <?php elseif ($teamStatus['status'] === 'warning'): ?>
                <div class="alert alert-warning">
                    <h3>⚠️ Low Cash Warning</h3>
                    <p><strong>Your cash balance is critically low!</strong></p>
                    <p>Current Balance: <?php echo formatCurrency($teamStatus['cash_balance']); ?></p>
                    <p>You need at least <?php echo formatCurrency(MINIMUM_CASH_THRESHOLD); ?> to continue playing.</p>
                    <p><strong>Strategy Tip:</strong> Focus on profitable sales and reduce costs!</p>
                </div>
            <?php endif; ?>
            
            <div class="card-grid">
                <div class="stat-box green">
                    <div class="stat-label">Cash Balance</div>
                    <div class="stat-value"><?php echo formatCurrency($team['cash_balance']); ?></div>
                </div>
                <div class="stat-box orange">
                    <div class="stat-label">Lemons</div>
                    <div class="stat-value"><?php echo $inventory['lemons']; ?></div>
                </div>
                <div class="stat-box orange">
                    <div class="stat-label">Sugar</div>
                    <div class="stat-value"><?php echo $inventory['sugar']; ?></div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Baristas</div>
                    <div class="stat-value"><?php echo $inventory['baristas']; ?></div>
                    <div style="font-size: 0.8em; margin-top: 5px;">
                        Capacity: <?php echo $inventory['baristas'] * $game['barista_capacity']; ?> glasses
                    </div>
                </div>
            </div>
            
            <?php if ($currentRound && $currentRound['status'] === 'active' && $teamStatus['status'] !== 'eliminated'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Round <?php echo $game['current_round']; ?> - Place Your Bid</h2>
                </div>
                
                <?php if ($currentBid): ?>
                <div class="alert alert-info">
                    <strong>✅ Bid Already Submitted for This Round!</strong><br>
                    Production: <?php echo $currentBid['production_quantity']; ?> glasses @ 
                    <?php echo formatCurrency($currentBid['selling_price']); ?> each<br>
                    <small><strong>Note:</strong> You can update your bid by submitting again before the timer ends</small>
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <h3 style="margin-top: 20px; margin-bottom: 15px;">1. Purchase Ingredients & Hire Baristas</h3>
                    <div class="form-group-inline">
                        <div class="form-group">
                            <label for="lemons_purchased">Buy Lemons (<?php echo formatCurrency($game['lemon_price']); ?> each)</label>
                            <input type="number" id="lemons_purchased" name="lemons_purchased" min="0" value="0">
                        </div>
                        <div class="form-group">
                            <label for="sugar_purchased">Buy Sugar (<?php echo formatCurrency($game['sugar_price']); ?> each)</label>
                            <input type="number" id="sugar_purchased" name="sugar_purchased" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="baristas_hired">Hire Baristas (<?php echo formatCurrency($game['barista_wage']); ?> each, capacity: <?php echo $game['barista_capacity']; ?> glasses)</label>
                        <input type="number" id="baristas_hired" name="baristas_hired" min="0" value="0">
                    </div>
                    
                    <h3 style="margin-top: 30px; margin-bottom: 15px;">2. Production & Pricing</h3>
                    <div class="form-group-inline">
                        <div class="form-group">
                            <label for="production_quantity">Glasses to Produce</label>
                            <input type="number" id="production_quantity" name="production_quantity" min="0" value="0" required>
                            <small>Available: <?php echo min($inventory['lemons'], $inventory['sugar']); ?> from current stock</small>
                        </div>
                        <div class="form-group">
                            <label for="selling_price">Selling Price per Glass ($)</label>
                            <input type="number" id="selling_price" name="selling_price" step="0.01" min="0" value="1.50" required>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <strong>Costs Summary:</strong><br>
                        Fixed Cost: <?php echo formatCurrency($game['fixed_monthly_cost']); ?><br>
                        <small>Variable costs depend on your purchases above</small>
                    </div>
                    
                    <button type="submit" name="submit_bid" class="btn btn-primary btn-block btn-large">
                        <?php echo $currentBid ? 'Update Bid' : 'Submit Bid'; ?>
                    </button>
                </form>
            </div>
            <?php endif; ?>
            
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
            
            <div style="display: grid; grid-template-columns: <?php echo $showLeaderboard ? '1fr 1fr' : '1fr'; ?>; gap: 25px;">
                <?php if ($showLeaderboard): ?>
                <div class="card">
                    <div class="card-header">
                        <h2>🏆 Winner Leaderboard</h2>
                    </div>
                    <ul class="leaderboard">
                        <?php $rank = 1; foreach ($leaderboard as $entry): ?>
                        <li class="leaderboard-item <?php echo $entry['team_name'] === $team['team_name'] ? 'style="background: #fef3c7; border-left-color: #f59e0b;"' : ''; ?>">
                            <span class="leaderboard-rank">#<?php echo $rank++; ?></span>
                            <span class="leaderboard-team"><?php echo htmlspecialchars($entry['team_name']); ?></span>
                            <span class="leaderboard-cash"><?php echo formatCurrency($entry['cash_balance']); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h2>Current Prices</h2>
                    </div>
                    <div style="padding: 10px 0;">
                        <div style="padding: 12px; background: var(--light-bg); margin-bottom: 10px; border-radius: 8px;">
                            <strong>🍋 Lemon:</strong> <?php echo formatCurrency($game['lemon_price']); ?> each
                        </div>
                        <div style="padding: 12px; background: var(--light-bg); margin-bottom: 10px; border-radius: 8px;">
                            <strong>🧂 Sugar:</strong> <?php echo formatCurrency($game['sugar_price']); ?> each
                        </div>
                        <div style="padding: 12px; background: var(--light-bg); margin-bottom: 10px; border-radius: 8px;">
                            <strong>👨‍🍳 Barista:</strong> <?php echo formatCurrency($game['barista_wage']); ?> / month
                        </div>
                        <div style="padding: 12px; background: var(--light-bg); border-radius: 8px;">
                            <strong>🏢 Fixed Cost:</strong> <?php echo formatCurrency($game['fixed_monthly_cost']); ?> / month
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Dynamic cost calculation and live timer
    document.addEventListener('DOMContentLoaded', function() {
        const lemonPrice = <?php echo $game['lemon_price']; ?>;
        const sugarPrice = <?php echo $game['sugar_price']; ?>;
        const baristaWage = <?php echo $game['barista_wage']; ?>;
        const fixedCost = <?php echo $game['fixed_monthly_cost']; ?>;
        const currentCash = <?php echo $team['cash_balance']; ?>;
        
        const lemonsInput = document.getElementById('lemons_purchased');
        const sugarInput = document.getElementById('sugar_purchased');
        const baristasInput = document.getElementById('baristas_hired');
        const productionInput = document.getElementById('production_quantity');
        
        function calculateCosts() {
            const lemons = parseInt(lemonsInput.value) || 0;
            const sugar = parseInt(sugarInput.value) || 0;
            const baristas = parseInt(baristasInput.value) || 0;
            
            const lemonCost = lemons * lemonPrice;
            const sugarCost = sugar * sugarPrice;
            const baristaCost = baristas * baristaWage;
            const totalCost = lemonCost + sugarCost + baristaCost + fixedCost;
            const remainingCash = currentCash - totalCost;
            
            // Update costs display
            const costsDiv = document.querySelector('.alert-info, .alert-error');
            if (costsDiv) {
                costsDiv.innerHTML = `
                    <strong>💰 Costs Summary:</strong><br>
                    Lemons: $${lemonCost.toFixed(2)} (${lemons} × $${lemonPrice.toFixed(2)})<br>
                    Sugar: $${sugarCost.toFixed(2)} (${sugar} × $${sugarPrice.toFixed(2)})<br>
                    Baristas: $${baristaCost.toFixed(2)} (${baristas} × $${baristaWage.toFixed(2)})<br>
                    Fixed Cost: $${fixedCost.toFixed(2)}<br>
                    <strong style="color: #f59e0b;">Total Cost: $${totalCost.toFixed(2)}</strong><br>
                    <strong style="color: ${remainingCash >= 0 ? '#10b981' : '#ef4444'};">
                        Cash After Purchase: $${remainingCash.toFixed(2)}
                    </strong>
                `;
                
                // Warning if overspending or low cash
                if (remainingCash < 0) {
                    costsDiv.style.borderLeftColor = '#ef4444';
                    costsDiv.classList.remove('alert-info');
                    costsDiv.classList.add('alert-error');
                } else if (remainingCash < <?php echo ELIMINATION_WARNING_THRESHOLD; ?>) {
                    costsDiv.style.borderLeftColor = '#f59e0b';
                    costsDiv.classList.remove('alert-info', 'alert-error');
                    costsDiv.classList.add('alert-warning');
                } else {
                    costsDiv.style.borderLeftColor = '#3b82f6';
                    costsDiv.classList.remove('alert-error', 'alert-warning');
                    costsDiv.classList.add('alert-info');
                }
            }
        }
        
        // Add event listeners
        if (lemonsInput) lemonsInput.addEventListener('input', calculateCosts);
        if (sugarInput) sugarInput.addEventListener('input', calculateCosts);
        if (baristasInput) baristasInput.addEventListener('input', calculateCosts);
        
        // Initial calculation
        calculateCosts();
        
        // Live timer countdown (no page refresh)
        <?php if ($currentRound && $currentRound['status'] === 'active'): ?>
        const endTime = <?php echo strtotime($currentRound['ends_at']); ?> * 1000; // Convert to milliseconds
        let timerInterval = null;
        let gamePaused = false;
        
        function updateTimer() {
            // Don't update timer if game is paused
            if (gamePaused) {
                return;
            }
            
            const now = Date.now();
            const remaining = Math.max(0, Math.floor((endTime - now) / 1000));
            
            const minutes = Math.floor(remaining / 60);
            const seconds = remaining % 60;
            const timerElement = document.querySelector('.timer');
            
            if (timerElement) {
                timerElement.innerHTML = '⏱️ ' + minutes + ':' + seconds.toString().padStart(2, '0');
                timerElement.style.color = remaining < 60 ? '#ef4444' : '#f59e0b';
            }
            
            // Don't auto-refresh - let the status check handle state changes
            if (remaining === 0) {
                // Timer reached 0, but don't refresh automatically
            }
        }
        
        // Update every second
        updateTimer();
        timerInterval = setInterval(updateTimer, 1000);
        
        // Check game status every 3 seconds for pause/resume
        const gameId = <?php echo $game['id']; ?>;
        const teamId = <?php echo $teamId; ?>;
        
        let lastKnownRound = <?php echo $game['current_round']; ?>;
        let lastKnownGameStatus = '<?php echo $game['status']; ?>';
        let lastKnownRoundStatus = '<?php echo $currentRound ? $currentRound['status'] : 'none'; ?>';
        
        function checkGameStatus() {
            fetch(`check_game_status.php?game_id=${gameId}&team_id=${teamId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Check if round has changed
                        if (data.current_round > lastKnownRound) {
                            lastKnownRound = data.current_round;
                            showRoundChangeNotification(data.current_round);
                            // Reload page after notification
                            setTimeout(() => window.location.reload(), 3000);
                        }
                        
                        // Check if game status changed (pause/resume/start)
                        if (data.game_status !== lastKnownGameStatus || data.round_status !== lastKnownRoundStatus) {
                            lastKnownGameStatus = data.game_status;
                            lastKnownRoundStatus = data.round_status;
                            
                            // Reload page to reflect status changes
                            console.log('Game status changed, reloading page...');
                            setTimeout(() => window.location.reload(), 500);
                        }
                        const timerElement = document.querySelector('.timer');
                        
                        if (data.is_paused) {
                            // Set game as paused - this stops the timer countdown
                            gamePaused = true;
                            
                            if (timerElement) {
                                timerElement.innerHTML = '⏸️ PAUSED';
                                timerElement.style.color = '#ff6b35';
                            }
                            
                            // Show pause message
                            let pauseAlert = document.getElementById('pauseAlert');
                            if (!pauseAlert) {
                                pauseAlert = document.createElement('div');
                                pauseAlert.id = 'pauseAlert';
                                pauseAlert.className = 'alert alert-warning';
                                pauseAlert.style.position = 'fixed';
                                pauseAlert.style.top = '20px';
                                pauseAlert.style.left = '50%';
                                pauseAlert.style.transform = 'translateX(-50%)';
                                pauseAlert.style.zIndex = '1000';
                                pauseAlert.style.maxWidth = '400px';
                                pauseAlert.innerHTML = '<strong>⏸️ Game Paused</strong><br>Teacher has paused the game. Timer will resume when teacher starts again.';
                                document.body.appendChild(pauseAlert);
                            }
                            
                            // Disable form inputs
                            const formInputs = document.querySelectorAll('input, button');
                            formInputs.forEach(input => {
                                if (input.type !== 'hidden') {
                                    input.disabled = true;
                                }
                            });
                            
                        } else {
                            // Game is active - resume timer countdown
                            gamePaused = false;
                            
                            if (timerElement && data.remaining_time > 0) {
                                const minutes = Math.floor(data.remaining_time / 60);
                                const seconds = data.remaining_time % 60;
                                timerElement.innerHTML = '⏱️ ' + minutes + ':' + seconds.toString().padStart(2, '0');
                                timerElement.style.color = data.remaining_time < 60 ? '#ef4444' : '#f59e0b';
                            }
                            
                            // Remove pause message
                            const pauseAlert = document.getElementById('pauseAlert');
                            if (pauseAlert) {
                                pauseAlert.remove();
                            }
                            
                            // Enable form inputs
                            const formInputs = document.querySelectorAll('input, button');
                            formInputs.forEach(input => {
                                input.disabled = false;
                            });
                        }
                    }
                })
                .catch(error => {
                    console.log('Status check error:', error);
                });
        }
        
        function showRoundChangeNotification(newRound) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = 'alert alert-info';
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.left = '50%';
            notification.style.transform = 'translateX(-50%)';
            notification.style.zIndex = '9999';
            notification.style.opacity = '0';
            notification.style.transition = 'opacity 0.3s ease';
            notification.style.maxWidth = '400px';
            notification.style.textAlign = 'center';
            notification.innerHTML = `
                <h3 style="margin: 0; font-size: 18px;">🎉 New Round Started!</h3>
                <p style="margin: 5px 0 0 0;">Round ${newRound} is now active. Submit your bid!</p>
            `;
            
            // Add to page
            document.body.appendChild(notification);
            
            // Animate in
            setTimeout(() => {
                notification.style.opacity = '1';
            }, 100);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 300);
            }, 5000);
            
            // Refresh page after 3 seconds to show new round
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        }
        
        // Check status every 1 second for more responsive updates
        setInterval(checkGameStatus, 1000);
        checkGameStatus(); // Initial check
        <?php endif; ?>
    });
    </script>
</body>
</html>

