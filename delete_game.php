<?php
require_once 'config.php';
require_once 'functions.php';

// Ensure only teachers can delete games
requireRole('teacher');

// Check if this is a POST request with game_id
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['game_id'])) {
    $_SESSION['error'] = 'Invalid request';
    header('Location: teacher_dashboard.php');
    exit;
}

$gameId = intval($_POST['game_id']);
$teacherId = getUserId();
$db = getDB();

// Start transaction to ensure data integrity
$db->beginTransaction();

try {
    // First, verify the game exists and belongs to this teacher
    $stmt = $db->prepare("SELECT * FROM games WHERE id = ? AND teacher_id = ?");
    $stmt->bind_param("ii", $gameId, $teacherId);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    
    if (!$game) {
        throw new Exception('Game not found or you do not have permission to delete it');
    }
    
    $gameName = $game['server_name'];
    
    // Delete related data in proper order (foreign key constraints)
    // 1. Delete active sessions for this game
    $stmt = $db->prepare("DELETE FROM active_sessions WHERE game_id = ?");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    // 2. Delete game events
    $stmt = $db->prepare("DELETE FROM game_events WHERE game_id = ?");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    // 3. Delete transactions for teams in this game
    $stmt = $db->prepare("DELETE FROM transactions WHERE team_id IN (SELECT id FROM teams WHERE game_id = ?)");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    // 4. Delete team inventory
    $stmt = $db->prepare("DELETE FROM team_inventory WHERE team_id IN (SELECT id FROM teams WHERE game_id = ?)");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    // 5. Delete team bids (decisions)
    $stmt = $db->prepare("DELETE FROM team_bids WHERE round_id IN (SELECT id FROM rounds WHERE game_id = ?)");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    // 6. Delete rounds (this will also delete related team_bids due to CASCADE)
    $stmt = $db->prepare("DELETE FROM rounds WHERE game_id = ?");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    // 7. Delete teams (this will also delete related data due to CASCADE)
    $stmt = $db->prepare("DELETE FROM teams WHERE game_id = ?");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    // 8. Finally, delete the game itself
    $stmt = $db->prepare("DELETE FROM games WHERE id = ?");
    $stmt->bind_param("i", $gameId);
    $stmt->execute();
    
    // Check if the game was actually deleted
    if ($stmt->affected_rows === 0) {
        throw new Exception('Failed to delete game');
    }
    
    // Commit the transaction
    $db->commit();
    
    // Set success message
    $_SESSION['success'] = "Game server '{$gameName}' has been successfully deleted along with all related data.";
    
} catch (Exception $e) {
    // Rollback the transaction on any error
    $db->rollback();
    $_SESSION['error'] = 'Error deleting game: ' . $e->getMessage();
}

// Redirect back to teacher dashboard
header('Location: teacher_dashboard.php');
exit;
?>
