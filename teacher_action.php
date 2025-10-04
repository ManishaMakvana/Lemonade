<?php
require_once 'config.php';
require_once 'functions.php';

// Ensure only teachers can perform actions
requireRole('teacher');

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$gameId = intval($_POST['game_id'] ?? 0);
$action = $_POST['action'] ?? '';
$teacherId = getUserId();
$db = getDB();

// Verify game belongs to teacher
$stmt = $db->prepare("SELECT * FROM games WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $gameId, $teacherId);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();

if (!$game) {
    echo json_encode(['success' => false, 'message' => 'Game not found or access denied']);
    exit;
}

// Start transaction
$db->beginTransaction();

try {
    switch ($action) {
        case 'start_round':
            $roundNumber = intval($_POST['round_number'] ?? ($game['current_round'] + 1));
            $roundDuration = intval($_POST['duration'] ?? $game['round_duration_seconds']);
            
            // Update game status
            $stmt = $db->prepare("UPDATE games SET status = 'active', current_round = ? WHERE id = ?");
            $stmt->bind_param("ii", $roundNumber, $gameId);
            $stmt->execute();
            
            // Update game_status table
            $startTime = date('Y-m-d H:i:s');
            $endTime = date('Y-m-d H:i:s', strtotime("+{$roundDuration} seconds"));
            
            $stmt = $db->prepare("UPDATE game_status SET 
                round_status = 'started', 
                current_round = ?, 
                time_remaining = ?,
                round_started_at = ?,
                round_ends_at = ?
                WHERE game_id = ?");
            $stmt->bind_param("iisss", $roundNumber, $roundDuration, $startTime, $endTime, $gameId);
            $stmt->execute();
            
            $message = "Round {$roundNumber} started successfully!";
            break;
            
        case 'pause_round':
            // Get current time remaining
            $stmt = $db->prepare("SELECT time_remaining, round_started_at FROM game_status WHERE game_id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            $status = $stmt->get_result()->fetch_assoc();
            
            if ($status && $status['round_started_at']) {
                $elapsed = time() - strtotime($status['round_started_at']);
                $remaining = max(0, $status['time_remaining'] - $elapsed);
            } else {
                $remaining = 0;
            }
            
            // Update game status
            $stmt = $db->prepare("UPDATE games SET status = 'paused' WHERE id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            
            // Update game_status table
            $stmt = $db->prepare("UPDATE game_status SET 
                round_status = 'paused', 
                time_remaining = ?
                WHERE game_id = ?");
            $stmt->bind_param("ii", $remaining, $gameId);
            $stmt->execute();
            
            $message = "Round paused successfully!";
            break;
            
        case 'resume_round':
            // Update game status
            $stmt = $db->prepare("UPDATE games SET status = 'active' WHERE id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            
            // Update game_status table
            $stmt = $db->prepare("UPDATE game_status SET round_status = 'started' WHERE game_id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            
            $message = "Round resumed successfully!";
            break;
            
        case 'end_round':
            // Update game status
            $stmt = $db->prepare("UPDATE games SET status = 'completed' WHERE id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            
            // Update game_status table
            $stmt = $db->prepare("UPDATE game_status SET 
                round_status = 'ended', 
                time_remaining = 0
                WHERE game_id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            
            $message = "Round ended successfully!";
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
    // Commit transaction
    $db->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => $message,
        'action' => $action,
        'game_id' => $gameId
    ]);
    
} catch (Exception $e) {
    // Rollback transaction
    $db->rollback();
    
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
