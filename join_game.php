<?php
require_once 'config.php';
require_once 'functions.php';

// Handle POST request for joining game
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $couponCode = strtoupper(sanitizeInput($_POST['coupon_code'] ?? ''));
    $teamName = sanitizeInput($_POST['team_name'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($couponCode) || empty($teamName) || empty($password)) {
        $_SESSION['error'] = 'Coupon code, team name, and server password are required';
    } else {
        // Check if game exists with this coupon code
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM games WHERE coupon_code = ? AND status IN ('setup', 'active', 'paused')");
        $stmt->bind_param("s", $couponCode);
        $stmt->execute();
        $game = $stmt->get_result()->fetch_assoc();
        
        if (!$game) {
            $_SESSION['error'] = 'Invalid coupon code or game not available';
        } else if (!password_verify($password, $game['password'])) {
            $_SESSION['error'] = 'Incorrect server password';
        } else {
            // Check if team name already exists in this game
            $checkStmt = $db->prepare("SELECT id FROM teams WHERE game_id = ? AND team_name = ?");
            $checkStmt->bind_param("is", $game['id'], $teamName);
            $checkStmt->execute();
            
            if ($checkStmt->get_result()->num_rows > 0) {
                $_SESSION['error'] = 'Team name already exists in this game';
            } else {
                // Create a temporary student session (no database user account needed)
                $studentId = 'temp_' . time() . '_' . rand(1000, 9999);
                
                // Create team (student_id will be NULL for session-based students)
                $teamStmt = $db->prepare("
                    INSERT INTO teams (game_id, team_name, student_id, cash_balance)
                    VALUES (?, ?, NULL, ?)
                ");
                $teamStmt->bind_param("isd", $game['id'], $teamName, $game['initial_cash']);
                $teamStmt->execute();
                $teamId = $db->lastInsertId();
                
                // Create initial inventory
                $invStmt = $db->prepare("
                    INSERT INTO team_inventory (team_id, lemons, sugar, baristas)
                    VALUES (?, 0, 0, 0)
                ");
                $invStmt->bind_param("i", $teamId);
                $invStmt->execute();
                
                // Set session variables for student
                $_SESSION['student_id'] = $studentId;
                $_SESSION['team_id'] = $teamId;
                $_SESSION['game_id'] = $game['id'];
                $_SESSION['team_name'] = $teamName;
                $_SESSION['game_name'] = $game['server_name'];
                $_SESSION['role'] = 'student';
                
                $_SESSION['success'] = "Successfully joined game '{$game['server_name']}' as team '{$teamName}'!";
                
                // Redirect directly to game
                header('Location: play_game_pro.php?team_id=' . $teamId);
    exit;
}
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Game - Lemonade Cashflow Game</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .lemon-icon {
            background: linear-gradient(135deg, #FFD60A 0%, #FFA500 100%);
        }
    </style>
</head>
<body class="bg-white min-h-screen flex flex-col items-center justify-center px-4">

    <!-- Header Section -->
    <header class="text-center mb-8">
        <div class="flex items-center justify-center mb-4">
            <span class="text-4xl mr-3">🍋</span>
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">
                Join Game
            </h1>
        </div>
        <p class="text-lg text-gray-600 max-w-2xl mx-auto">
            Enter your coupon code to join a game and start playing!
        </p>
    </header>

    <!-- Join Game Form -->
    <div class="bg-white rounded-xl shadow-lg p-8 max-w-md w-full border border-gray-100">
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="space-y-6">
            <div>
                <label for="coupon_code" class="block text-sm font-medium text-gray-700 mb-2">
                    Coupon Code
                </label>
                <input type="text" 
                       id="coupon_code" 
                       name="coupon_code" 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 text-center font-mono text-lg tracking-wider uppercase"
                       placeholder="Enter coupon code"
                       required
                       maxlength="20">
                <p class="text-xs text-gray-500 mt-1">Get this code from your teacher</p>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                    Server Password
                </label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                       placeholder="Enter server password"
                       required
                       maxlength="50">
                <p class="text-xs text-gray-500 mt-1">Get this password from your teacher</p>
            </div>
            
            <div>
                <label for="team_name" class="block text-sm font-medium text-gray-700 mb-2">
                    Team Name
                </label>
                <input type="text" 
                       id="team_name" 
                       name="team_name" 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
                       placeholder="Enter your team name"
                       required
                       maxlength="50">
                <p class="text-xs text-gray-500 mt-1">Choose a unique name for your team</p>
            </div>
            
            <button type="submit" 
                    class="w-full bg-teal-500 hover:bg-teal-600 text-white font-bold py-3 px-6 rounded-lg text-lg shadow-md hover:shadow-lg transition-all duration-300">
                🎮 Join Game
            </button>
        </form>
        
        <div class="mt-6 text-center">
            <a href="index.php" class="text-gray-500 hover:text-gray-700 text-sm">
                ← Back to Home
            </a>
        </div>
    </div>

    <!-- Instructions -->
    <div class="mt-8 bg-blue-50 rounded-xl p-6 max-w-md w-full border border-blue-200">
        <h3 class="text-lg font-bold text-blue-800 mb-3">How to Join:</h3>
        <ol class="text-sm text-blue-700 space-y-2">
            <li>1. Get the coupon code and server password from your teacher</li>
            <li>2. Enter the code, password, and choose a team name</li>
            <li>3. Click "Join Game" to start playing</li>
            <li>4. You'll be taken directly to the game</li>
        </ol>
    </div>

</body>
</html>