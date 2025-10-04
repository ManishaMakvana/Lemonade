<?php
// Utility Functions

require_once 'config.php';
require_once 'db.php';

// ========== Authentication Functions ==========

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: index.php');
        exit;
    }
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function login($username, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, password_hash, email, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            
            // Update last login
            $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $updateStmt->bind_param("i", $user['id']);
            $updateStmt->execute();
            
            return true;
        }
    }
    return false;
}

function logout() {
    session_destroy();
    header('Location: index.php');
    exit;
}

function register($username, $password, $email, $role = 'student') {
    $db = getDB();
    $passwordHash = password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
    
    $stmt = $db->prepare("INSERT INTO users (username, password_hash, email, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $passwordHash, $email, $role);
    
    try {
        $stmt->execute();
        return $db->lastInsertId();
    } catch (Exception $e) {
        return false;
    }
}

// ========== Game Functions ==========

function generateCouponCode() {
    return strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
}

function createGame($teacherId, $serverName, $password, $params = []) {
    $db = getDB();
    $couponCode = generateCouponCode();
    $passwordHash = password_hash($password, HASH_ALGO);
    
    $initialCash = $params['initial_cash'] ?? DEFAULT_INITIAL_CASH;
    $lemonPrice = $params['lemon_price'] ?? DEFAULT_LEMON_PRICE;
    $sugarPrice = $params['sugar_price'] ?? DEFAULT_SUGAR_PRICE;
    $baristaWage = $params['barista_wage'] ?? DEFAULT_BARISTA_WAGE;
    $baristaCapacity = $params['barista_capacity'] ?? DEFAULT_BARISTA_CAPACITY;
    $fixedCost = $params['fixed_monthly_cost'] ?? DEFAULT_FIXED_COST;
    $roundDuration = $params['round_duration'] ?? DEFAULT_ROUND_DURATION;
    $totalRounds = $params['total_rounds'] ?? DEFAULT_TOTAL_ROUNDS;
    $demandMode = $params['demand_mode'] ?? 'preset';
    $baseDemand = $params['base_demand'] ?? DEFAULT_BASE_DEMAND;
    
    $stmt = $db->prepare("INSERT INTO games (teacher_id, server_name, coupon_code, password, 
        initial_cash, lemon_price, sugar_price, barista_wage, barista_capacity, 
        fixed_monthly_cost, round_duration_seconds, total_rounds, demand_mode, base_demand) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("isssddddidissi", $teacherId, $serverName, $couponCode, $passwordHash,
        $initialCash, $lemonPrice, $sugarPrice, $baristaWage, $baristaCapacity,
        $fixedCost, $roundDuration, $totalRounds, $demandMode, $baseDemand);
    
    if ($stmt->execute()) {
        return [
            'game_id' => $db->lastInsertId(),
            'coupon_code' => $couponCode
        ];
    }
    return false;
}

function getGame($gameId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM games WHERE id = ?");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function joinGame($studentId, $couponCode, $password, $teamName) {
    $db = getDB();
    
    // Find game
    $stmt = $db->prepare("SELECT id, password, initial_cash, status FROM games WHERE coupon_code = ?");
    $stmt->bind_param("s", $couponCode);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Invalid coupon code'];
    }
    
    $game = $result->fetch_assoc();
    
    // Verify password
    if (!password_verify($password, $game['password'])) {
        return ['success' => false, 'message' => 'Incorrect password'];
    }
    
    // Check if game is in setup mode
    if ($game['status'] !== 'setup') {
        return ['success' => false, 'message' => 'Game has already started'];
    }
    
    // Check if team name already exists
    $checkStmt = $db->prepare("SELECT id FROM teams WHERE game_id = ? AND team_name = ?");
    $checkStmt->bind_param("is", $game['id'], $teamName);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Team name already taken'];
    }
    
    // Create team
    $insertStmt = $db->prepare("INSERT INTO teams (game_id, team_name, student_id, cash_balance) VALUES (?, ?, ?, ?)");
    $insertStmt->bind_param("isid", $game['id'], $teamName, $studentId, $game['initial_cash']);
    
    if ($insertStmt->execute()) {
        $teamId = $db->lastInsertId();
        
        // Initialize inventory
        $invStmt = $db->prepare("INSERT INTO team_inventory (team_id) VALUES (?)");
        $invStmt->bind_param("i", $teamId);
        $invStmt->execute();
        
        // Log initial cash transaction
        $transStmt = $db->prepare("INSERT INTO transactions (team_id, transaction_type, amount, description, balance_after) VALUES (?, 'initial_cash', ?, 'Starting balance', ?)");
        $transStmt->bind_param("idd", $teamId, $game['initial_cash'], $game['initial_cash']);
        $transStmt->execute();
        
        return [
            'success' => true,
            'game_id' => $game['id'],
            'team_id' => $teamId,
            'message' => 'Successfully joined game'
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to create team'];
}

// ========== Formatting Functions ==========

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function formatPercent($value) {
    return number_format($value, 1) . '%';
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ========== Time Functions ==========

function getRemainingTime($endTimestamp) {
    $now = time();
    $remaining = $endTimestamp - $now;
    return max(0, $remaining);
}

function formatTime($seconds) {
    $minutes = floor($seconds / 60);
    $secs = $seconds % 60;
    return sprintf("%02d:%02d", $minutes, $secs);
}
?>

