<?php
// Test page to demonstrate winner display functionality
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winner Display Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="custom_modals.js"></script>
</head>
<body class="bg-gray-100 p-8">
    
    <div class="max-w-6xl mx-auto">
        <h1 class="text-3xl font-bold mb-8 text-center">🏆 Winner Display Test</h1>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- Teacher Side -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-yellow-600">Teacher Interface</h2>
                
                <!-- Winner Section (Hidden by default) -->
                <div id="teacher-winner-section" class="bg-gradient-to-r from-yellow-100 to-yellow-200 rounded-xl p-6 mb-6" style="display: none;">
                    <div class="text-center">
                        <div class="text-4xl mb-3">🏆</div>
                        <div class="text-2xl font-bold text-yellow-800 mb-2" id="teacher-winner-name">Team Alpha</div>
                        <div class="text-lg text-yellow-700" id="teacher-winner-cash">Winner with $1,250.00</div>
                    </div>
                    
                    <div class="mt-6">
                        <h4 class="font-semibold text-gray-700 mb-3">Final Leaderboard:</h4>
                        <div id="teacher-leaderboard" class="space-y-2">
                            <!-- Leaderboard will be populated here -->
                        </div>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <button onclick="simulateGameComplete()" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-3 rounded-lg font-medium">
                        🏁 Complete Game (Show Winner)
                    </button>
                    <button onclick="hideWinner()" class="w-full bg-gray-500 hover:bg-gray-600 text-white px-4 py-3 rounded-lg font-medium">
                        ❌ Hide Winner
                    </button>
                    <button onclick="checkGameStatus()" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-3 rounded-lg font-medium">
                        📊 Check Game Status
                    </button>
                </div>
                
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold mb-2">Status Log:</h3>
                    <div id="teacher-log" class="text-sm text-gray-600 space-y-1 max-h-40 overflow-y-auto"></div>
                </div>
            </div>
            
            <!-- Student Side -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-green-600">Student Interface</h2>
                
                <!-- Game Status Display -->
                <div class="bg-gray-100 rounded-lg p-4 mb-6">
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-semibold">Round:</span>
                        <span id="student-round" class="font-bold text-blue-600">4/12</span>
                    </div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-semibold">Timer:</span>
                        <span id="student-timer" class="font-bold bg-black text-yellow-300 px-2 py-1 rounded font-mono">2:45</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="font-semibold">Status:</span>
                        <span id="student-status" class="font-bold text-green-600">Game Active</span>
                    </div>
                </div>
                
                <!-- Winner Message (Hidden by default) -->
                <div id="student-winner-message" class="bg-gradient-to-r from-yellow-100 to-yellow-200 rounded-lg p-6 mb-6" style="display: none;">
                    <div class="flex items-center justify-center text-center">
                        <span class="text-4xl mr-3" id="student-winner-icon">🏆</span>
                        <div>
                            <div class="text-xl font-bold text-yellow-600" id="student-winner-title">YOU WON!</div>
                            <div class="text-lg font-semibold text-gray-700" id="student-winner-name">Winner: Team Alpha</div>
                            <div class="text-sm text-gray-600" id="student-winner-cash">Final cash: $1,250.00</div>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold mb-2">Update Log:</h3>
                    <div id="student-log" class="text-sm text-gray-600 space-y-1 max-h-40 overflow-y-auto"></div>
                </div>
            </div>
            
        </div>
        
        <!-- Real Game Links -->
        <div class="mt-8 bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold mb-4">Real Game Links</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <a href="manage_game.php?id=5" target="_blank" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-center">
                    🎮 Teacher Control Panel
                </a>
                <a href="play_game_pro.php?team_id=4" target="_blank" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-center">
                    👥 Student Game Interface
                </a>
            </div>
        </div>
    </div>
    
    <script>
    const testGameId = 5;
    const currentPlayerTeam = 'Team Alpha'; // Simulate current player's team
    
    function log(message, isTeacher = false) {
        const logElement = document.getElementById(isTeacher ? 'teacher-log' : 'student-log');
        const timestamp = new Date().toLocaleTimeString();
        logElement.innerHTML += `<div>${timestamp}: ${message}</div>`;
        logElement.scrollTop = logElement.scrollHeight;
    }
    
    // Simulate game completion
    function simulateGameComplete() {
        log('Simulating game completion...', true);
        
        // Simulate winner data
        const mockWinnerData = {
            is_game_completed: true,
            has_winner: true,
            winner: {
                team_name: 'Team Alpha',
                cash_balance: 1250.00
            },
            leaderboard: [
                { team_name: 'Team Alpha', cash_balance: 1250.00 },
                { team_name: 'Team Beta', cash_balance: 980.50 },
                { team_name: 'Team Gamma', cash_balance: 750.25 }
            ]
        };
        
        // Update teacher interface
        updateTeacherWinner(mockWinnerData);
        
        // Update student interface
        updateStudentWinner(mockWinnerData);
        
        // Show custom alert
        customAlert(
            '🎉 Congratulations! You won with $1,250.00!',
            null,
            'YOU WON!',
            '🏆'
        );
        
        log('✅ Winner displayed on both sides', true);
    }
    
    function updateTeacherWinner(data) {
        const winnerSection = document.getElementById('teacher-winner-section');
        const winnerName = document.getElementById('teacher-winner-name');
        const winnerCash = document.getElementById('teacher-winner-cash');
        const leaderboard = document.getElementById('teacher-leaderboard');
        
        winnerName.textContent = data.winner.team_name;
        winnerCash.textContent = `Winner with $${parseFloat(data.winner.cash_balance).toFixed(2)}`;
        
        leaderboard.innerHTML = data.leaderboard.map((team, index) => `
            <div class="flex justify-between items-center p-2 rounded ${index === 0 ? 'bg-yellow-100' : index === 1 ? 'bg-gray-100' : 'bg-gray-50'}">
                <span class="font-medium">${index === 0 ? '🥇' : index === 1 ? '🥈' : '🥉'} ${team.team_name}</span>
                <span class="font-bold">$${parseFloat(team.cash_balance).toFixed(2)}</span>
            </div>
        `).join('');
        
        winnerSection.style.display = 'block';
    }
    
    function updateStudentWinner(data) {
        const winnerMessage = document.getElementById('student-winner-message');
        const winnerIcon = document.getElementById('student-winner-icon');
        const winnerTitle = document.getElementById('student-winner-title');
        const winnerName = document.getElementById('student-winner-name');
        const winnerCash = document.getElementById('student-winner-cash');
        const timer = document.getElementById('student-timer');
        const status = document.getElementById('student-status');
        
        const isWinner = data.winner.team_name === currentPlayerTeam;
        
        winnerIcon.textContent = isWinner ? '🏆' : '🎉';
        winnerTitle.textContent = isWinner ? 'YOU WON!' : 'Game Completed!';
        winnerTitle.className = `text-xl font-bold ${isWinner ? 'text-yellow-600' : 'text-green-600'}`;
        winnerName.textContent = `Winner: ${data.winner.team_name}`;
        winnerCash.textContent = `Final cash: $${parseFloat(data.winner.cash_balance).toFixed(2)}`;
        
        // Update timer and status
        timer.textContent = `🏆 ${data.winner.team_name} WINS!`;
        timer.className = 'font-bold bg-yellow-500 text-white px-2 py-1 rounded font-mono font-bold';
        status.textContent = 'Game Completed';
        status.className = 'font-bold text-green-600';
        
        winnerMessage.style.display = 'block';
        
        log(`${isWinner ? '🏆' : '🎉'} ${isWinner ? 'YOU WON!' : 'Game completed!'}`, false);
    }
    
    function hideWinner() {
        document.getElementById('teacher-winner-section').style.display = 'none';
        document.getElementById('student-winner-message').style.display = 'none';
        log('Winner display hidden', true);
    }
    
    async function checkGameStatus() {
        log('Checking game status...', true);
        try {
            const response = await fetch(`check_game_status.php?game_id=${testGameId}&team_id=4`);
            const result = await response.json();
            if (result.success) {
                log(`Status: ${result.data.round_status}, Round: ${result.data.current_round}`, true);
                if (result.data.has_winner) {
                    log(`Winner: ${result.data.winner.team_name}`, true);
                }
            } else {
                log('❌ ' + result.message, true);
            }
        } catch (error) {
            log('❌ Error: ' + error.message, true);
        }
    }
    
    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        log('Winner display test initialized', false);
        log('Click "Complete Game" to test winner display', true);
    });
    </script>
    
</body>
</html>
