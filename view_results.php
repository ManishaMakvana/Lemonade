<?php
require_once 'config.php';
require_once 'functions.php';

// Check if user is logged in (either teacher or student session)
if (!isLoggedIn() && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student')) {
    header('Location: index.php');
    exit;
}

$teamId = intval($_GET['team_id'] ?? 0);
$db = getDB();

// Check if this is a session-based student
if (isset($_SESSION['role']) && $_SESSION['role'] === 'student') {
    // Student session - verify team belongs to this student
    if (!isset($_SESSION['team_id']) || $_SESSION['team_id'] != $teamId) {
        $_SESSION['error'] = 'Access denied';
        header('Location: student_dashboard.php');
        exit;
    }
    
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
    
    $userRole = 'student';
} else {
    // Teacher with database login
    $userId = getUserId();
    
    // Verify access
    $stmt = $db->prepare("
        SELECT t.*, g.*, u.role
        FROM teams t
        JOIN games g ON t.game_id = g.id
        JOIN users u ON u.id = ?
        WHERE t.id = ? AND (t.student_id = ? OR g.teacher_id = ?)
    ");
    $stmt->bind_param("iiii", $userId, $teamId, $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) {
        $_SESSION['error'] = 'Access denied';
        header('Location: index.php');
        exit;
    }
    
    $userRole = $result['role'];
}

$team = [
    'id' => $result['id'],
    'team_name' => $result['team_name'],
    'cash_balance' => $result['cash_balance'],
    'total_revenue' => $result['total_revenue'],
    'total_costs' => $result['total_costs'],
    'total_waste' => $result['total_waste']
];

$game = [
    'server_name' => $result['server_name'],
    'initial_cash' => $result['initial_cash'],
    'total_rounds' => $result['total_rounds'],
    'current_round' => $result['current_round']
];

// Get all round results
$roundsStmt = $db->prepare("
    SELECT r.round_number, r.demand_quantity, tb.*
    FROM team_bids tb
    JOIN rounds r ON tb.round_id = r.id
    WHERE tb.team_id = ?
    ORDER BY r.round_number ASC
");
$roundsStmt->bind_param("i", $teamId);
$roundsStmt->execute();
$rounds = $roundsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate metrics
$totalProduced = array_sum(array_column($rounds, 'production_quantity'));
$totalSold = array_sum(array_column($rounds, 'glasses_sold'));
$efficiency = $totalProduced > 0 ? ($totalSold / $totalProduced) * 100 : 0;
$profit = $team['cash_balance'] - $game['initial_cash'];
$roi = $game['initial_cash'] > 0 ? ($profit / $game['initial_cash']) * 100 : 0;
$avgPrice = $totalSold > 0 ? $team['total_revenue'] / $totalSold : 0;
$grossMargin = $team['total_revenue'] > 0 ? (($team['total_revenue'] - $team['total_costs']) / $team['total_revenue']) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>🍋 Game Results: <?php echo htmlspecialchars($team['team_name']); ?></h1>
            <div class="user-info">
                <a href="<?php echo getUserRole() === 'teacher' ? 'teacher_dashboard.php' : 'student_dashboard.php'; ?>" 
                   class="btn btn-secondary btn-small">← Back to Dashboard</a>
                <a href="logout.php" class="btn btn-danger btn-small">Logout</a>
            </div>
        </div>
        
        <div class="dashboard-content">
            <div class="card">
                <h2 style="text-align: center; margin-bottom: 30px;">
                    <?php echo htmlspecialchars($game['server_name']); ?>
                </h2>
                
                <div class="card-grid">
                    <div class="stat-box <?php echo $team['cash_balance'] >= $game['initial_cash'] ? 'green' : 'red'; ?>">
                        <div class="stat-label">Final Cash Balance</div>
                        <div class="stat-value"><?php echo formatCurrency($team['cash_balance']); ?></div>
                    </div>
                    <div class="stat-box orange">
                        <div class="stat-label">Total Revenue</div>
                        <div class="stat-value"><?php echo formatCurrency($team['total_revenue']); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-label">ROI</div>
                        <div class="stat-value" style="color: <?php echo $roi >= 0 ? '#10b981' : '#ef4444'; ?>">
                            <?php echo formatPercent($roi); ?>
                        </div>
                    </div>
                    <div class="stat-box orange">
                        <div class="stat-label">Efficiency</div>
                        <div class="stat-value"><?php echo formatPercent($efficiency); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>Performance Summary</h2>
                </div>
                
                <div style="background: var(--light-bg); padding: 25px; border-radius: 10px; line-height: 1.8;">
                    <p style="font-size: 1.1em; margin-bottom: 20px;">
                        <strong>Your team started with <?php echo formatCurrency($game['initial_cash']); ?>.</strong> 
                        Over <?php echo $game['current_round']; ?> months, you produced <strong><?php echo $totalProduced; ?> glasses</strong>, 
                        sold <strong><?php echo $totalSold; ?> glasses</strong>, and wasted <strong><?php echo $team['total_waste']; ?> glasses</strong>.
                    </p>
                    
                    <p style="font-size: 1.1em; margin-bottom: 20px;">
                        You generated total revenue of <strong><?php echo formatCurrency($team['total_revenue']); ?></strong>, 
                        with <strong><?php echo formatCurrency($team['total_costs']); ?></strong> in costs, 
                        leaving you a final cash balance of <strong><?php echo formatCurrency($team['cash_balance']); ?></strong>.
                    </p>
                    
                    <p style="font-size: 1.1em; margin-bottom: 20px;">
                        Your efficiency was <strong><?php echo formatPercent($efficiency); ?></strong> 
                        and ROI was <strong style="color: <?php echo $roi >= 0 ? '#10b981' : '#ef4444'; ?>"><?php echo formatPercent($roi); ?></strong>.
                    </p>
                    
                    <p style="font-size: 1.1em;">
                        <?php if ($avgPrice < 1.5): ?>
                            Your strategy leaned towards <strong>aggressive pricing</strong> (avg <?php echo formatCurrency($avgPrice); ?>/glass). 
                            In real markets, this represents a cost-leader model.
                        <?php elseif ($avgPrice > 2.5): ?>
                            Your strategy focused on <strong>premium pricing</strong> (avg <?php echo formatCurrency($avgPrice); ?>/glass). 
                            This is a differentiation strategy that works when you have loyal customers.
                        <?php else: ?>
                            Your strategy balanced <strong>competitive pricing</strong> (avg <?php echo formatCurrency($avgPrice); ?>/glass). 
                            This middle-ground approach aims to capture market share while maintaining margins.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>Key Metrics</h2>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div style="padding: 15px; background: var(--light-bg); border-radius: 8px;">
                        <div style="color: var(--text-secondary); font-size: 0.9em;">Total Produced</div>
                        <div style="font-size: 1.5em; font-weight: bold;"><?php echo $totalProduced; ?> glasses</div>
                    </div>
                    <div style="padding: 15px; background: var(--light-bg); border-radius: 8px;">
                        <div style="color: var(--text-secondary); font-size: 0.9em;">Total Sold</div>
                        <div style="font-size: 1.5em; font-weight: bold;"><?php echo $totalSold; ?> glasses</div>
                    </div>
                    <div style="padding: 15px; background: var(--light-bg); border-radius: 8px;">
                        <div style="color: var(--text-secondary); font-size: 0.9em;">Total Wasted</div>
                        <div style="font-size: 1.5em; font-weight: bold; color: var(--danger-color);"><?php echo $team['total_waste']; ?> glasses</div>
                    </div>
                    <div style="padding: 15px; background: var(--light-bg); border-radius: 8px;">
                        <div style="color: var(--text-secondary); font-size: 0.9em;">Average Price</div>
                        <div style="font-size: 1.5em; font-weight: bold;"><?php echo formatCurrency($avgPrice); ?></div>
                    </div>
                    <div style="padding: 15px; background: var(--light-bg); border-radius: 8px;">
                        <div style="color: var(--text-secondary); font-size: 0.9em;">Gross Margin</div>
                        <div style="font-size: 1.5em; font-weight: bold;"><?php echo formatPercent($grossMargin); ?></div>
                    </div>
                    <div style="padding: 15px; background: var(--light-bg); border-radius: 8px;">
                        <div style="color: var(--text-secondary); font-size: 0.9em;">Net Profit</div>
                        <div style="font-size: 1.5em; font-weight: bold; color: <?php echo $profit >= 0 ? 'var(--secondary-color)' : 'var(--danger-color)'; ?>">
                            <?php echo formatCurrency($profit); ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>Round-by-Round Performance</h2>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Round</th>
                                <th>Produced</th>
                                <th>Sold</th>
                                <th>Wasted</th>
                                <th>Price</th>
                                <th>Revenue</th>
                                <th>Costs</th>
                                <th>Net Earnings</th>
                                <th>Cash After</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rounds as $round): ?>
                            <tr>
                                <td><strong><?php echo $round['round_number']; ?></strong></td>
                                <td><?php echo $round['production_quantity']; ?></td>
                                <td><?php echo $round['glasses_sold']; ?></td>
                                <td style="color: var(--danger-color);"><?php echo $round['glasses_wasted']; ?></td>
                                <td><?php echo formatCurrency($round['selling_price']); ?></td>
                                <td><?php echo formatCurrency($round['revenue']); ?></td>
                                <td><?php echo formatCurrency($round['total_cost']); ?></td>
                                <td style="color: <?php echo $round['net_earnings'] >= 0 ? 'var(--secondary-color)' : 'var(--danger-color)'; ?>">
                                    <?php echo formatCurrency($round['net_earnings']); ?>
                                </td>
                                <td><?php echo formatCurrency($round['cash_after_round']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>Reflection & Learning</h2>
                </div>
                <div style="background: var(--light-bg); padding: 25px; border-radius: 10px;">
                    <h3 style="color: var(--secondary-color); margin-bottom: 15px;">✅ What Worked</h3>
                    <ul style="margin-bottom: 25px; line-height: 1.8;">
                        <?php if ($efficiency > 85): ?>
                        <li>High efficiency (<?php echo formatPercent($efficiency); ?>) - minimal waste!</li>
                        <?php endif; ?>
                        <?php if ($roi > 50): ?>
                        <li>Excellent ROI (<?php echo formatPercent($roi); ?>) - strong profitability</li>
                        <?php endif; ?>
                        <?php if ($grossMargin > 40): ?>
                        <li>Healthy gross margin (<?php echo formatPercent($grossMargin); ?>) - good cost control</li>
                        <?php endif; ?>
                    </ul>
                    
                    <h3 style="color: var(--danger-color); margin-bottom: 15px;">⚠️ Areas for Improvement</h3>
                    <ul style="line-height: 1.8;">
                        <?php if ($efficiency < 70): ?>
                        <li>Efficiency could be improved (<?php echo formatPercent($efficiency); ?>) - too much waste</li>
                        <?php endif; ?>
                        <?php if ($roi < 0): ?>
                        <li>Negative ROI - costs exceeded revenue. Review pricing strategy.</li>
                        <?php endif; ?>
                        <?php if ($team['total_waste'] > $totalSold * 0.3): ?>
                        <li>High waste ratio - better demand forecasting needed</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

