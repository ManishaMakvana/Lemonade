<?php
require_once 'config.php';
require_once 'functions.php';

// Allow both GET and POST requests
$gameId = intval($_REQUEST['game_id'] ?? 0);

if ($gameId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
    exit;
}

$db = getDB();

try {
    // Get game status
    $stmt = $db->prepare("
        SELECT 
            gs.*,
            g.server_name,
            g.status as game_status,
            g.current_round,
            g.total_rounds
        FROM game_status gs
        JOIN games g ON gs.game_id = g.id
        WHERE gs.game_id = ?
    ");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Game not found']);
        exit;
    }
    
    $status = $result->fetch_assoc();
    
    // Calculate remaining time if round is active
    $timeRemaining = $status['time_remaining'];
    if ($status['round_status'] === 'started' && $status['round_ends_at']) {
        $now = time();
        $endTime = strtotime($status['round_ends_at']);
        $timeRemaining = max(0, $endTime - $now);
        
        // Auto-update if time has expired
        if ($timeRemaining === 0 && $status['round_status'] === 'started') {
            $updateStmt = $db->prepare("UPDATE game_status SET round_status = 'ended', time_remaining = 0 WHERE game_id = ?");
            $updateStmt->bind_param("i", $gameId);
            $updateStmt->execute();
            $status['round_status'] = 'ended';
        }
    }
    
    // Get team count for this game
    $teamStmt = $db->prepare("SELECT COUNT(*) as team_count FROM teams WHERE game_id = ?");
    $teamStmt->bind_param("i", $gameId);
    $teamStmt->execute();
    $teamCount = $teamStmt->get_result()->fetch_assoc()['team_count'];
    
    // Prepare response
    $response = [
        'success' => true,
        'data' => [
            'game_id' => $gameId,
            'server_name' => $status['server_name'],
            'round_status' => $status['round_status'],
            'game_status' => $status['game_status'],
            'current_round' => intval($status['current_round']),
            'total_rounds' => intval($status['total_rounds']),
            'time_remaining' => intval($timeRemaining),
            'team_count' => intval($teamCount),
            'round_started_at' => $status['round_started_at'],
            'round_ends_at' => $status['round_ends_at'],
            'updated_at' => $status['updated_at']
        ]
    ];
    
    // Add formatted time for display
    $response['data']['time_formatted'] = formatTime($timeRemaining);
    $response['data']['progress_percent'] = $status['total_rounds'] > 0 ? 
        round(($status['current_round'] / $status['total_rounds']) * 100, 1) : 0;
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
