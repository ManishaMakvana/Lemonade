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
        $_SESSION['success'] = '✓ Bid submitted successfully!';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
    
    header('Location: play_game_compact.php?team_id=' . $teamId);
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
    <title>Lemonade Lab - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="styles_game.css">
</head>
<body class="game-mode">
    
    <?php if (isset($_SESSION['success'])): ?>
    <div class="game-alert" id="successAlert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['info'])): ?>
    <div class="game-alert" id="infoAlert" style="background: #3b82f6; color: white;">
        <?php echo $_SESSION['info']; unset($_SESSION['info']); ?>
    </div>
    <?php endif; ?>
    
    <div class="game-container">
        <!-- HEADER -->
        <div class="game-header">
            <div class="game-logo">
                <span class="game-logo-icon">🍋</span>
                <span>Lemonade Lab</span>
            </div>
            
            <?php if ($currentRound && $currentRound['status'] === 'active'): ?>
            <div class="game-timer-chip">
                <span>⏱️</span>
                <span>Round <?php echo $game['current_round']; ?> of <?php echo $game['total_rounds']; ?></span>
                <span class="game-timer-value" id="gameTimer">--:--</span>
            </div>
            <?php else: ?>
            <div class="game-timer-chip">
                <span>🎮</span>
                <span>Round <?php echo $game['current_round']; ?> of <?php echo $game['total_rounds']; ?></span>
            </div>
            <?php endif; ?>
            
            <div class="game-cash-chip">
                <span>💰</span>
                <span id="cashDisplay"><?php echo formatCurrency($team['cash_balance']); ?></span>
            </div>
        </div>
        
        <!-- MAIN AREA -->
        <div class="game-main">
            <!-- LEFT SIDE: Controls & Costs -->
            <div class="game-left">
                <!-- Inventory Display -->
                <div class="game-card">
                    <div class="game-card-title">📦 Your Shop</div>
                    <div class="inventory-grid">
                        <div class="inventory-item">
                            <div class="inventory-icon">🍋</div>
                            <div class="inventory-value"><?php echo $inventory['lemons']; ?></div>
                            <div class="inventory-label">Lemons</div>
                        </div>
                        <div class="inventory-item">
                            <div class="inventory-icon">🧂</div>
                            <div class="inventory-value"><?php echo $inventory['sugar']; ?></div>
                            <div class="inventory-label">Sugar</div>
                        </div>
                        <div class="inventory-item">
                            <div class="inventory-icon">👨‍🍳</div>
                            <div class="inventory-value"><?php echo $inventory['baristas']; ?></div>
                            <div class="inventory-label">Baristas</div>
                        </div>
                        <div class="inventory-item" style="background: var(--game-teal); color: white;">
                            <div class="inventory-icon">💵</div>
                            <div class="inventory-value" style="color: white;"><?php echo formatCurrency($team['cash_balance']); ?></div>
                            <div class="inventory-label" style="color: rgba(255,255,255,0.9);">Cash</div>
                        </div>
                    </div>
                </div>
                
                <!-- Costs Summary -->
                <div class="game-card" style="flex: 1;">
                    <div class="game-card-title">💵 Costs Summary</div>
                    
                    <?php if ($currentBid && !$currentBid['processed']): ?>
                    <div class="bid-submitted-badge">
                        ⚠️ <strong>Current Bid:</strong> <?php echo $currentBid['production_quantity']; ?> glasses @ <?php echo formatCurrency($currentBid['selling_price']); ?> each
                    </div>
                    <?php endif; ?>
                    
                    <ul class="costs-list" id="costsList">
                        <li class="cost-item">
                            <span class="cost-label">🍋 Lemons</span>
                            <span class="cost-value" id="lemonCost">$0.00</span>
                        </li>
                        <li class="cost-item">
                            <span class="cost-label">🧂 Sugar</span>
                            <span class="cost-value" id="sugarCost">$0.00</span>
                        </li>
                        <li class="cost-item">
                            <span class="cost-label">👨‍🍳 Baristas</span>
                            <span class="cost-value" id="baristaCost">$0.00</span>
                        </li>
                        <li class="cost-item">
                            <span class="cost-label">🏢 Fixed Cost</span>
                            <span class="cost-value"><?php echo formatCurrency($game['fixed_monthly_cost']); ?></span>
                        </li>
                        <li class="cost-item">
                            <span class="cost-label">💰 TOTAL COST</span>
                            <span class="cost-value" id="totalCost">$20.00</span>
                        </li>
                        <li class="cost-item">
                            <span class="cost-label">💵 Cash After</span>
                            <span class="cost-value positive" id="cashAfter"><?php echo formatCurrency($team['cash_balance'] - $game['fixed_monthly_cost']); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
            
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
            
            <!-- RIGHT SIDE: Leaderboard + Prices -->
            <div class="game-right">
                <?php if ($showLeaderboard): ?>
                <!-- Winner Leaderboard -->
                <div class="game-card leaderboard-compact">
                    <div class="game-card-title">🏆 Winner Leaderboard</div>
                    <?php foreach ($leaderboard as $index => $entry): ?>
                    <div class="leaderboard-item-compact" style="<?php echo $entry['team_name'] === $team['team_name'] ? 'background: linear-gradient(135deg, #00BFA6 0%, #00D9B5 100%);' : ''; ?>">
                        <div class="leaderboard-rank-big">#<?php echo $index + 1; ?></div>
                        <div class="leaderboard-team-name" style="<?php echo $entry['team_name'] === $team['team_name'] ? 'color: white;' : ''; ?>">
                            <?php echo htmlspecialchars($entry['team_name']); ?>
                        </div>
                        <div class="leaderboard-cash-badge"><?php echo formatCurrency($entry['cash_balance']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Current Prices -->
                <div class="game-card">
                    <div class="game-card-title">💲 Current Prices</div>
                    <ul class="prices-list">
                        <li class="price-item">
                            <span class="price-icon">🍋</span>
                            <span class="price-label">Lemon:</span>
                            <span class="price-value"><?php echo formatCurrency($game['lemon_price']); ?></span>
                        </li>
                        <li class="price-item">
                            <span class="price-icon">🧂</span>
                            <span class="price-label">Sugar:</span>
                            <span class="price-value"><?php echo formatCurrency($game['sugar_price']); ?></span>
                        </li>
                        <li class="price-item">
                            <span class="price-icon">👨‍🍳</span>
                            <span class="price-label">Barista:</span>
                            <span class="price-value"><?php echo formatCurrency($game['barista_wage']); ?>/month</span>
                        </li>
                        <li class="price-item">
                            <span class="price-icon">🏢</span>
                            <span class="price-label">Fixed Cost:</span>
                            <span class="price-value"><?php echo formatCurrency($game['fixed_monthly_cost']); ?>/month</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- FOOTER ACTION ROW -->
        <?php if ($currentRound && $currentRound['status'] === 'active'): ?>
        <form method="POST" id="bidForm">
            <div class="game-footer">
                <!-- Lemons Input -->
                <div class="input-group-compact">
                    <div>
                        <input type="number" class="input-compact" id="lemonsInput" name="lemons_purchased" 
                               min="0" max="999" value="0" placeholder="0" aria-label="Buy Lemons">
                        <div class="input-label-compact">🍋 Lemons</div>
                    </div>
                </div>
                
                <!-- Sugar Input -->
                <div class="input-group-compact">
                    <div>
                        <input type="number" class="input-compact" id="sugarInput" name="sugar_purchased" 
                               min="0" max="999" value="0" placeholder="0" aria-label="Buy Sugar">
                        <div class="input-label-compact">🧂 Sugar</div>
                    </div>
                </div>
                
                <!-- Baristas Input -->
                <div class="input-group-compact">
                    <div>
                        <input type="number" class="input-compact" id="baristasInput" name="baristas_hired" 
                               min="0" max="10" value="0" placeholder="0" aria-label="Hire Baristas">
                        <div class="input-label-compact">👨‍🍳 Baristas</div>
                    </div>
                </div>
                
                <div style="width: 2px; height: 30px; background: var(--game-gray); margin: 0 8px;"></div>
                
                <!-- Production Input -->
                <div class="input-group-compact">
                    <div>
                        <input type="number" class="input-compact" id="productionInput" name="production_quantity" 
                               min="0" max="999" value="0" placeholder="0" required aria-label="Glasses to Produce">
                        <div class="input-label-compact">🥤 Produce</div>
                    </div>
                </div>
                
                <!-- Price Input -->
                <div class="input-group-compact">
                    <div>
                        <input type="number" class="input-compact" id="priceInput" name="selling_price" 
                               step="0.01" min="0" max="99.99" value="1.50" placeholder="1.50" required aria-label="Selling Price">
                        <div class="input-label-compact">💲 Price</div>
                    </div>
                </div>
                
                <!-- Cost Summary Chip -->
                <div class="cost-summary-chip">
                    <div class="cost-summary-label">Cash After</div>
                    <div class="cost-summary-value positive" id="cashAfterFooter"><?php echo formatCurrency($team['cash_balance']); ?></div>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" name="submit_bid" class="btn-game-cta" aria-label="Submit Your Bid">
                    🚀 Submit Bid
                </button>
            </div>
        </form>
        <?php else: ?>
        <div class="game-footer" style="justify-content: center;">
            <div style="text-align: center; color: var(--game-navy); font-size: 16px; font-weight: 600;">
                <?php if ($game['status'] === 'setup'): ?>
                    ⏳ Waiting for teacher to start the game...
                <?php elseif ($game['status'] === 'completed'): ?>
                    🏁 Game completed! <a href="view_results.php?team_id=<?php echo $teamId; ?>" style="color: var(--game-orange); text-decoration: none; font-weight: 700;">View Results →</a>
                <?php else: ?>
                    ⏸️ Round not active. Waiting for next round...
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const lemonPrice = <?php echo $game['lemon_price']; ?>;
        const sugarPrice = <?php echo $game['sugar_price']; ?>;
        const baristaWage = <?php echo $game['barista_wage']; ?>;
        const fixedCost = <?php echo $game['fixed_monthly_cost']; ?>;
        const currentCash = <?php echo $team['cash_balance']; ?>;
        
        const lemonsInput = document.getElementById('lemonsInput');
        const sugarInput = document.getElementById('sugarInput');
        const baristasInput = document.getElementById('baristasInput');
        
        function formatMoney(amount) {
            return '$' + amount.toFixed(2);
        }
        
        function calculateCosts() {
            const lemons = parseInt(lemonsInput?.value || 0);
            const sugar = parseInt(sugarInput?.value || 0);
            const baristas = parseInt(baristasInput?.value || 0);
            
            const lemonCost = lemons * lemonPrice;
            const sugarCost = sugar * sugarPrice;
            const baristaCost = baristas * baristaWage;
            const totalCost = lemonCost + sugarCost + baristaCost + fixedCost;
            const cashAfter = currentCash - totalCost;
            
            // Update displays
            document.getElementById('lemonCost').textContent = formatMoney(lemonCost);
            document.getElementById('sugarCost').textContent = formatMoney(sugarCost);
            document.getElementById('baristaCost').textContent = formatMoney(baristaCost);
            document.getElementById('totalCost').textContent = formatMoney(totalCost);
            
            const cashAfterEl = document.getElementById('cashAfter');
            const cashAfterFooterEl = document.getElementById('cashAfterFooter');
            
            cashAfterEl.textContent = formatMoney(cashAfter);
            if (cashAfterFooterEl) cashAfterFooterEl.textContent = formatMoney(cashAfter);
            
            // Color coding
            if (cashAfter < 0) {
                cashAfterEl.classList.remove('positive');
                cashAfterEl.classList.add('negative');
                if (cashAfterFooterEl) {
                    cashAfterFooterEl.classList.remove('positive');
                    cashAfterFooterEl.classList.add('negative');
                }
            } else {
                cashAfterEl.classList.remove('negative');
                cashAfterEl.classList.add('positive');
                if (cashAfterFooterEl) {
                    cashAfterFooterEl.classList.remove('negative');
                    cashAfterFooterEl.classList.add('positive');
                }
            }
        }
        
        // Event listeners
        lemonsInput?.addEventListener('input', calculateCosts);
        sugarInput?.addEventListener('input', calculateCosts);
        baristasInput?.addEventListener('input', calculateCosts);
        
        // Initial calculation
        calculateCosts();
        
        // Live timer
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
            
            const minutes = Math.floor(remaining / 60);
            const seconds = remaining % 60;
            const timerEl = document.getElementById('gameTimer');
            
            if (timerEl) {
                timerEl.textContent = minutes + ':' + seconds.toString().padStart(2, '0');
            }
            
            if (remaining === 0) {
                // Don't auto-refresh - let the status check handle state changes
            }
        }
        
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
                            // Show notification and reload
                            const alert = document.createElement('div');
                            alert.className = 'game-alert';
                            alert.style.background = '#3b82f6';
                            alert.style.color = 'white';
                            alert.innerHTML = '🎉 New Round Started! Round ' + data.current_round + ' is now active.';
                            document.body.insertBefore(alert, document.body.firstChild);
                            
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
                        const timerEl = document.getElementById('gameTimer');
                        
                        if (data.is_paused) {
                            // Set game as paused - this stops the timer countdown
                            gamePaused = true;
                            
                            if (timerEl) {
                                timerEl.textContent = '⏸️ PAUSED';
                                timerEl.style.color = '#ff6b35';
                            }
                            
                            // Show pause message
                            let pauseAlert = document.getElementById('pauseAlert');
                            if (!pauseAlert) {
                                pauseAlert = document.createElement('div');
                                pauseAlert.id = 'pauseAlert';
                                pauseAlert.style.cssText = `
                                    position: fixed;
                                    top: 20px;
                                    left: 50%;
                                    transform: translateX(-50%);
                                    background: #ff6b35;
                                    color: white;
                                    padding: 15px 20px;
                                    border-radius: 8px;
                                    z-index: 1000;
                                    max-width: 400px;
                                    text-align: center;
                                    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
                                `;
                                pauseAlert.innerHTML = '<strong>⏸️ Game Paused</strong><br>Teacher has paused the game.';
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
                            
                            if (timerEl && data.remaining_time > 0) {
                                const minutes = Math.floor(data.remaining_time / 60);
                                const seconds = data.remaining_time % 60;
                                timerEl.textContent = minutes + ':' + seconds.toString().padStart(2, '0');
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
        
        // Check status every 1 second for more responsive updates
        setInterval(checkGameStatus, 1000);
        checkGameStatus(); // Initial check
        <?php endif; ?>
        
        // Hide success alert after 3 seconds
        const alert = document.getElementById('successAlert');
        if (alert) {
            setTimeout(() => {
                alert.style.animation = 'slideDown 0.4s ease-out reverse';
                setTimeout(() => alert.remove(), 400);
            }, 3000);
        }
        
        // Form submission with confetti
        const form = document.getElementById('bidForm');
        if (form) {
            form.addEventListener('submit', function() {
                // Create confetti
                for (let i = 0; i < 30; i++) {
                    setTimeout(() => {
                        const confetti = document.createElement('div');
                        confetti.className = 'confetti';
                        confetti.style.left = Math.random() * window.innerWidth + 'px';
                        confetti.style.top = window.innerHeight / 2 + 'px';
                        confetti.style.background = ['#FFD24C', '#FF8A00', '#00BFA6'][Math.floor(Math.random() * 3)];
                        document.body.appendChild(confetti);
                        setTimeout(() => confetti.remove(), 1000);
                    }, i * 20);
                }
            });
        }
    });
    </script>
</body>
</html>

