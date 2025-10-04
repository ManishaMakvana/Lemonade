<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

$gameId = intval($_GET['game_id'] ?? 0);
$teamId = intval($_GET['team_id'] ?? 0);

if (!$gameId) {
    echo json_encode(['error' => 'Missing game_id parameter']);
    exit;
}

try {
    $db = getDB();
    
    // Get game status
    $stmt = $db->prepare("SELECT status, current_round, total_rounds FROM games WHERE id = ?");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    
    if (!$game) {
        echo json_encode(['error' => 'Game not found']);
        exit;
    }
    
    // Get current round info if active
    $currentRound = null;
    if ($game['current_round'] > 0) {
        $roundStmt = $db->prepare("SELECT * FROM rounds WHERE game_id = ? AND round_number = ?");
        $roundStmt->bind_param("ii", $gameId, $game['current_round']);
        $roundStmt->execute();
        $currentRound = $roundStmt->get_result()->fetch_assoc();
    }
    
    // Calculate remaining time if round is active
    $remainingTime = 0;
    if ($currentRound && $currentRound['status'] === 'active') {
        $now = time();
        $endsAt = strtotime($currentRound['ends_at']);
        $remainingTime = max(0, $endsAt - $now);
    }
    
    // Get team count for teacher updates
    $teamCountStmt = $db->prepare("SELECT COUNT(*) as team_count FROM teams WHERE game_id = ?");
    $teamCountStmt->bind_param("i", $gameId);
    $teamCountStmt->execute();
    $teamCount = $teamCountStmt->get_result()->fetch_assoc()['team_count'];
    
    // Get leaderboard/winner information
    $leaderboardStmt = $db->prepare("SELECT team_name, cash_balance FROM teams WHERE game_id = ? ORDER BY cash_balance DESC");
    $leaderboardStmt->bind_param("i", $gameId);
    $leaderboardStmt->execute();
    $leaderboard = $leaderboardStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Determine winner
    $winner = null;
    $hasWinner = false;
    if (count($leaderboard) > 0) {
        $winner = $leaderboard[0];
        // Check if game is completed or if there's a clear winner
        if ($game['status'] === 'completed') {
            $hasWinner = true;
        } elseif (count($leaderboard) > 1) {
            // Check if top team has significantly more cash than second place
            $secondTeam = $leaderboard[1];
            if ($winner['cash_balance'] > 0 && 
                ($winner['cash_balance'] - $secondTeam['cash_balance']) >= ($winner['cash_balance'] * 0.5)) {
                $hasWinner = true;
            }
        }
    }
    
    // Get round start time for teacher
    $roundStartTime = null;
    if ($currentRound) {
        $roundStartTime = strtotime($currentRound['started_at']);
    }
    
    echo json_encode([
        'success' => true,
        'game_status' => $game['status'],
        'current_round' => intval($game['current_round']),
        'total_rounds' => intval($game['total_rounds']),
        'round_status' => $currentRound ? $currentRound['status'] : 
                         ($game['status'] === 'active' ? 'started' : 
                         ($game['status'] === 'paused' ? 'paused' : 'waiting')),
        'remaining_time' => $remainingTime,
        'is_paused' => $game['status'] === 'paused',
        'team_count' => $teamCount,
        'round_start_time' => $roundStartTime,
        'round_ends_at' => $currentRound ? strtotime($currentRound['ends_at']) : null,
        'time_formatted' => formatTime($remainingTime),
        'leaderboard' => $leaderboard,
        'winner' => $winner,
        'has_winner' => $hasWinner,
        'is_game_completed' => $game['status'] === 'completed'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
