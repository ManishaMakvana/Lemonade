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

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $allowNegativeCash = isset($_POST['allow_negative_cash']) ? 1 : 0;
    $minCashThreshold = floatval($_POST['min_cash_threshold'] ?? 0);
    $warningThreshold = floatval($_POST['warning_threshold'] ?? 50);
    
    // Update game settings (you might want to add these columns to games table)
    $stmt = $db->prepare("
        UPDATE games 
        SET allow_negative_cash = ?, min_cash_threshold = ?, warning_threshold = ?
        WHERE id = ?
    ");
    $stmt->bind_param("iddi", $allowNegativeCash, $minCashThreshold, $warningThreshold, $gameId);
    $stmt->execute();
    
    $_SESSION['success'] = 'Game settings updated successfully!';
    header('Location: manage_game.php?id=' . $gameId);
    exit;
}

// Get current settings (with defaults)
$allowNegativeCash = $game['allow_negative_cash'] ?? 0;
$minCashThreshold = $game['min_cash_threshold'] ?? MINIMUM_CASH_THRESHOLD;
$warningThreshold = $game['warning_threshold'] ?? ELIMINATION_WARNING_THRESHOLD;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Settings - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>⚙️ Game Settings</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($game['server_name']); ?></span>
                <a href="manage_game.php?id=<?php echo $gameId; ?>" class="btn btn-secondary btn-small">← Back to Game</a>
                <a href="logout.php" class="btn btn-danger btn-small">Logout</a>
            </div>
        </div>
        
        <div class="dashboard-content">
            <div class="card">
                <div class="card-header">
                    <h2>💰 Cash Management Rules</h2>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="allow_negative_cash" value="1" <?php echo $allowNegativeCash ? 'checked' : ''; ?>>
                            Allow Negative Cash (Debt)
                        </label>
                        <small>If unchecked, teams are eliminated when cash goes below minimum threshold</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="min_cash_threshold">Minimum Cash Threshold ($)</label>
                        <input type="number" id="min_cash_threshold" name="min_cash_threshold" 
                               step="0.01" min="0" value="<?php echo $minCashThreshold; ?>" required>
                        <small>Teams are eliminated if cash goes below this amount (when debt is not allowed)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="warning_threshold">Low Cash Warning Threshold ($)</label>
                        <input type="number" id="warning_threshold" name="warning_threshold" 
                               step="0.01" min="0" value="<?php echo $warningThreshold; ?>" required>
                        <small>Teams see warning when cash goes below this amount</small>
                    </div>
                    
                    <div class="alert alert-info">
                        <h3>📋 Cash Management Rules Explained</h3>
                        <ul>
                            <li><strong>Allow Negative Cash:</strong> If enabled, teams can go into debt and continue playing</li>
                            <li><strong>Minimum Cash Threshold:</strong> The minimum amount teams must maintain (elimination threshold)</li>
                            <li><strong>Warning Threshold:</strong> When to show low cash warnings to students</li>
                        </ul>
                        
                        <h4>Educational Benefits:</h4>
                        <ul>
                            <li><strong>Strict Mode (No Debt):</strong> Teaches strict cashflow management and consequences of poor decisions</li>
                            <li><strong>Debt Mode:</strong> Teaches debt management and recovery strategies</li>
                        </ul>
                    </div>
                    
                </form>
            </div>
        </div>
    </div>
</body>
</html>
