<?php
// Example integration in your existing teacher_dashboard.php
// This shows how to replace browser popups with custom modals

require_once 'config.php';
require_once 'functions.php';

requireRole('teacher');

$db = getDB();
$teacherId = getUserId();
$username = $_SESSION['username'];

// Fetch teacher's games
$stmt = $db->prepare("SELECT * FROM games WHERE teacher_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$games = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Lemonade Cashflow Game</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Include custom modals -->
    <script src="custom_modals.js"></script>
</head>
<body class="bg-gray-50 min-h-screen">

    <!-- Header -->
    <header class="bg-yellow-400 px-6 py-4 shadow-lg">
        <div class="flex justify-between items-center">
            <div class="flex items-center">
                <span class="text-2xl mr-3">🍋</span>
                <h1 class="text-2xl font-bold text-gray-900">Teacher Dashboard</h1>
            </div>
            <div class="flex items-center gap-4">
                <span class="bg-green-500 text-white px-4 py-2 rounded-lg font-bold">TEACHER</span>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-bold transition">Logout</a>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>
        
        <!-- Demo Section -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Custom Modal Examples</h2>
            <p class="text-gray-600 mb-6">These examples show how to replace browser popups with custom styled modals.</p>
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <button onclick="demoGameStart()" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-medium transition">
                    Start Game
                </button>
                <button onclick="demoGamePause()" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg font-medium transition">
                    Pause Game
                </button>
                <button onclick="demoGameSettings()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg font-medium transition">
                    Game Settings
                </button>
                <button onclick="demoDeleteGame()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition">
                    Delete Game
                </button>
            </div>
        </div>
        
        <!-- My Game Servers Card -->
        <div class="bg-white rounded-xl shadow-lg p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">My Game Servers</h2>
                
            <?php if (count($games) > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Server Name</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Coupon Code</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Status</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Round</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Teams</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Created</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($games as $game): 
                            // Count teams
                            $teamStmt = $db->prepare("SELECT COUNT(*) as team_count FROM teams WHERE game_id = ?");
                            $teamStmt->bind_param("i", $game['id']);
                            $teamStmt->execute();
                            $teamCount = $teamStmt->get_result()->fetch_assoc()['team_count'];
                        ?>
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="py-4 px-4">
                                <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($game['server_name']); ?></span>
                            </td>
                            <td class="py-4 px-4">
                                <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm font-mono">
                                    <?php echo htmlspecialchars($game['coupon_code']); ?>
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                <?php 
                                $statusColors = [
                                    'setup' => 'bg-orange-100 text-orange-700',
                                    'active' => 'bg-green-100 text-green-700',
                                    'paused' => 'bg-yellow-100 text-yellow-700',
                                    'completed' => 'bg-red-100 text-red-700'
                                ];
                                $statusClass = $statusColors[$game['status']] ?? 'bg-gray-100 text-gray-700';
                                ?>
                                <span class="px-3 py-1 rounded-full text-sm font-bold <?php echo $statusClass; ?>">
                                    <?php echo strtoupper($game['status']); ?>
                                </span>
                            </td>
                            <td class="py-4 px-4 text-gray-700"><?php echo $game['current_round']; ?>/<?php echo $game['total_rounds']; ?></td>
                            <td class="py-4 px-4 text-gray-700"><?php echo $teamCount; ?></td>
                            <td class="py-4 px-4 text-gray-700"><?php echo date('M d, Y', strtotime($game['created_at'])); ?></td>
                            <td class="py-4 px-4">
                                <div class="flex gap-2">
                                    <a href="manage_game.php?id=<?php echo $game['id']; ?>" 
                                       class="bg-teal-500 hover:bg-teal-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-300">
                                        Manage
                                    </a>
                                    <button onclick="confirmDeleteGame(<?php echo $game['id']; ?>, '<?php echo htmlspecialchars($game['server_name']); ?>')" 
                                            class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-300">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-12">
                <p class="text-gray-500 text-lg">No game servers yet. Create your first one above!</p>
            </div>
            <?php endif; ?>
        </div>
        
    </div>

    <!-- Hidden delete form -->
    <form id="deleteGameForm" method="POST" action="delete_game.php" style="display: none;">
        <input type="hidden" name="game_id" id="deleteGameId">
    </form>

    <script>
    // Demo functions showing custom modal usage
    
    function demoGameStart() {
        // Replace: alert("Game started successfully!")
        customAlert("Game started successfully! 🎮", () => {
            console.log("Game started alert closed");
        }, "Success", "✅");
    }
    
    function demoGamePause() {
        // Replace: if(confirm("Are you sure you want to pause the game?"))
        customConfirm(
            "Are you sure you want to pause the game? Students will be notified.",
            () => {
                console.log("Game paused");
                customAlert("Game paused successfully!", null, "Game Paused", "⏸️");
            },
            () => {
                console.log("Pause cancelled");
            },
            "Pause Game",
            "⏸️"
        );
    }
    
    function demoGameSettings() {
        // Replace: let duration = prompt("Enter round duration (seconds):", "180")
        customPrompt(
            "Enter round duration in seconds:",
            "180",
            (duration) => {
                if (duration && !isNaN(duration) && duration > 0) {
                    console.log("Duration set to:", duration);
                    customAlert(`Round duration set to ${duration} seconds!`, null, "Settings Updated", "⚙️");
                } else if (duration !== null) {
                    customAlert("Please enter a valid duration!", null, "Invalid Input", "❌");
                }
            },
            "Game Settings",
            "⚙️"
        );
    }
    
    function demoDeleteGame() {
        // Replace: if(confirm("Are you sure you want to delete this game server?"))
        customDeleteConfirm(
            "Are you sure you want to delete this game server?\n\nThis action cannot be undone and will permanently delete:\n- The game server and all its settings\n- All team data and progress\n- All round results and history",
            () => {
                console.log("Game deleted");
                customAlert("Game server deleted successfully!", null, "Deleted", "✅");
            },
            () => {
                console.log("Delete cancelled");
            },
            "Delete Game Server",
            "🗑️"
        );
    }
    
    // Real delete function for the dashboard
    function confirmDeleteGame(gameId, serverName) {
        customDeleteConfirm(
            `Are you sure you want to delete the game server "${serverName}"?\n\nThis action cannot be undone and will permanently delete:\n- The game server and all its settings\n- All team data and progress\n- All round results and history`,
            () => {
                // Proceed with deletion
                document.getElementById('deleteGameId').value = gameId;
                document.getElementById('deleteGameForm').submit();
            },
            () => {
                // Cancelled - do nothing
                console.log("Delete cancelled by user");
            },
            "Delete Game Server",
            "🗑️"
        );
    }
    
    // Additional examples for different scenarios
    
    function showWelcomeMessage() {
        customAlert(
            "Welcome to the Lemonade Cashflow Game! 🍋\n\nAs a teacher, you can create game servers and manage rounds for your students.",
            () => console.log("Welcome message closed"),
            "Welcome!",
            "👋"
        );
    }
    
    function askForGameName() {
        customPrompt(
            "What would you like to name your new game server?",
            "Economics Class 2025",
            (name) => {
                if (name && name.trim()) {
                    console.log("Game name:", name.trim());
                    customAlert(`Great! Your game "${name.trim()}" will be created.`, null, "Game Created", "🎮");
                } else if (name !== null) {
                    customAlert("Please enter a valid game name!", null, "Invalid Input", "❌");
                }
            },
            "Create New Game",
            "🎮"
        );
    }
    
    function confirmEndRound() {
        customConfirm(
            "Are you sure you want to end the current round?\n\nThis will:\n- Calculate final results\n- Update team standings\n- Prepare for next round",
            () => {
                console.log("Round ended");
                customAlert("Round ended successfully! Results have been calculated.", null, "Round Complete", "🏁");
            },
            () => {
                console.log("End round cancelled");
            },
            "End Round",
            "🏁"
        );
    }
    
    // Show welcome message on page load (optional)
    // showWelcomeMessage();
    </script>

</body>
</html>
