<?php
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
    <style>
        .header-bar {
            background-color: #FFD60A; /* Lemon Yellow */
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">

    <!-- Header -->
    <header class="header-bar px-6 py-4 shadow-lg">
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
        
        <!-- Create New Game Server Card -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Create New Game Server</h2>
            
            <form action="create_game.php" method="POST">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Left Column -->
                    <div class="space-y-4">
                        <div>
                            <label for="server_name" class="block text-sm font-medium text-gray-700 mb-1">Server Name</label>
                                <input type="text" id="server_name" name="server_name" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   placeholder="e.g., Economics Class 2025" required>
                    </div>

                        <div>
                            <label for="initial_cash" class="block text-sm font-medium text-gray-700 mb-1">Initial Cash ($)</label>
                                <input type="number" id="initial_cash" name="initial_cash" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="500" step="0.01" min="0" required>
                        </div>
                        
                        <div>
                            <label for="lemon_price" class="block text-sm font-medium text-gray-700 mb-1">Lemon Price ($)</label>
                                <input type="number" id="lemon_price" name="lemon_price" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="1" step="0.01" min="0" required>
                        </div>
                        
                        <div>
                            <label for="barista_wage" class="block text-sm font-medium text-gray-700 mb-1">Barista Wage ($)</label>
                                <input type="number" id="barista_wage" name="barista_wage" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="50" step="0.01" min="0" required>
                        </div>
                        
                        <div>
                            <label for="fixed_monthly_cost" class="block text-sm font-medium text-gray-700 mb-1">Fixed Monthly Cost ($)</label>
                                <input type="number" id="fixed_monthly_cost" name="fixed_monthly_cost" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="20" step="0.01" min="0" required>
                        </div>
                        
                        <div>
                            <label for="demand_mode" class="block text-sm font-medium text-gray-700 mb-1">Demand Mode</label>
                            <select id="demand_mode" name="demand_mode" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent">
                                <option value="preset" selected>Preset (Fixed)</option>
                                    <option value="random">Random</option>
                                    <option value="seasonal">Seasonal (Varies)</option>
                                </select>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="space-y-4">
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Server Password</label>
                            <input type="password" id="password" name="password" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   placeholder="Students will need this" required>
                        </div>
                        
                        <div>
                            <label for="total_rounds" class="block text-sm font-medium text-gray-700 mb-1">Total Rounds</label>
                            <input type="number" id="total_rounds" name="total_rounds" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="12" min="1" max="24" required>
                        </div>
                        
                        <div>
                            <label for="sugar_price" class="block text-sm font-medium text-gray-700 mb-1">Sugar Price ($)</label>
                            <input type="number" id="sugar_price" name="sugar_price" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="0.5" step="0.01" min="0" required>
                        </div>
                        
                        <div>
                            <label for="barista_capacity" class="block text-sm font-medium text-gray-700 mb-1">Barista Capacity (glasses/month)</label>
                            <input type="number" id="barista_capacity" name="barista_capacity" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="300" min="1" required>
                        </div>
                        
                        <div>
                            <label for="round_duration" class="block text-sm font-medium text-gray-700 mb-1">Round Duration (seconds)</label>
                            <input type="number" id="round_duration" name="round_duration" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="180" min="30" required>
                        </div>
                        
                        <div>
                            <label for="base_demand" class="block text-sm font-medium text-gray-700 mb-1">Base Demand (glasses)</label>
                            <input type="number" id="base_demand" name="base_demand" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                                   value="200" min="1" required>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 text-center">
                    <button type="submit" 
                            class="bg-teal-500 hover:bg-teal-600 text-white font-bold py-3 px-8 rounded-lg text-lg transition-colors duration-300">
                        Create Game Server
                    </button>
                </div>
            </form>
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
    function confirmDeleteGame(gameId, serverName) {
        // Use custom delete confirmation modal instead of browser confirm/prompt
        customDeleteConfirm(
            `Are you sure you want to delete the game server "${serverName}"?\n\nThis action cannot be undone and will permanently delete:\n- The game server and all its settings\n- All team data and progress\n- All round results and history`,
            () => {
                // User confirmed - now ask for "DELETE" confirmation
                customPrompt(
                    `To confirm deletion of "${serverName}", please type DELETE:`,
                    "DELETE",
                    (confirmation) => {
                        if (confirmation === "DELETE") {
                            // Proceed with deletion
                            document.getElementById('deleteGameId').value = gameId;
                            document.getElementById('deleteGameForm').submit();
                        } else if (confirmation !== null) {
                            // User typed something else
                            customAlert("Deletion cancelled. You must type 'DELETE' exactly to confirm.", null, "Cancelled", "❌");
                        }
                        // If confirmation is null, user cancelled - do nothing
                    },
                    "Final Confirmation",
                    "⚠️"
                );
            },
            () => {
                // User cancelled - do nothing
                console.log("Delete cancelled by user");
            },
            "Delete Game Server",
            "🗑️"
        );
    }
    </script>

</body>
</html>

