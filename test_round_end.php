<?php
// Test page to verify round end functionality
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Round End Functionality</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="custom_modals.js"></script>
</head>
<body class="bg-gray-100 p-8">
    
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold mb-8 text-center">🍋 Round End Test</h1>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- Teacher Controls -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-yellow-600">Teacher Controls</h2>
                <div class="space-y-4">
                    <button onclick="endRound()" class="w-full bg-red-500 hover:bg-red-600 text-white px-4 py-3 rounded-lg font-medium">
                        🏁 End Round 4
                    </button>
                    <button onclick="startNextRound()" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-3 rounded-lg font-medium">
                        ▶️ Start Round 5
                    </button>
                    <button onclick="checkStatus()" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-3 rounded-lg font-medium">
                        📊 Check Status
                    </button>
                </div>
                
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold mb-2">Status Log:</h3>
                    <div id="teacher-log" class="text-sm text-gray-600 space-y-1 max-h-40 overflow-y-auto"></div>
                </div>
            </div>
            
            <!-- Student View Simulation -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-green-600">Student View (Live Updates)</h2>
                
                <div class="mb-6">
                    <div class="bg-gray-100 rounded-lg p-4 mb-4">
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
                    
                    <div id="student-message" class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-center">
                            <span class="text-2xl mr-3">🎮</span>
                            <div>
                                <div class="font-semibold text-green-600">Game Active</div>
                                <div class="text-sm text-gray-600">Round 4 is running!</div>
                            </div>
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
    let studentTimer = 165; // 2:45 in seconds
    let timerInterval;
    
    function log(message, isTeacher = false) {
        const logElement = document.getElementById(isTeacher ? 'teacher-log' : 'student-log');
        const timestamp = new Date().toLocaleTimeString();
        logElement.innerHTML += `<div>${timestamp}: ${message}</div>`;
        logElement.scrollTop = logElement.scrollHeight;
    }
    
    // Simulate student timer
    function updateStudentTimer() {
        if (studentTimer > 0) {
            studentTimer--;
            const minutes = Math.floor(studentTimer / 60);
            const seconds = studentTimer % 60;
            document.getElementById('student-timer').textContent = 
                `${minutes}:${seconds.toString().padStart(2, '0')}`;
        }
    }
    
    // Teacher functions
    async function endRound() {
        log('Ending round 4...', true);
        try {
            const response = await fetch('teacher_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_id=${testGameId}&action=end_round`
            });
            const result = await response.json();
            if (result.success) {
                log('✅ ' + result.message, true);
                customAlert('Round ended! Student should see update immediately.', null, 'Success', '✅');
            } else {
                log('❌ ' + result.message, true);
            }
        } catch (error) {
            log('❌ Error: ' + error.message, true);
        }
    }
    
    async function startNextRound() {
        log('Starting round 5...', true);
        try {
            const response = await fetch('teacher_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_id=${testGameId}&action=start_round&duration=180&round_number=5`
            });
            const result = await response.json();
            if (result.success) {
                log('✅ ' + result.message, true);
                studentTimer = 180; // Reset timer for new round
            } else {
                log('❌ ' + result.message, true);
            }
        } catch (error) {
            log('❌ Error: ' + error.message, true);
        }
    }
    
    async function checkStatus() {
        log('Checking game status...', true);
        try {
            const response = await fetch(`check_game_status.php?game_id=${testGameId}&team_id=4`);
            const result = await response.json();
            if (result.success) {
                log(`Status: ${result.data.round_status}, Round: ${result.data.current_round}`, true);
            } else {
                log('❌ ' + result.message, true);
            }
        } catch (error) {
            log('❌ Error: ' + error.message, true);
        }
    }
    
    // Student simulation
    function updateStudentView(data) {
        document.getElementById('student-round').textContent = `${data.current_round}/${data.total_rounds}`;
        
        const statusElement = document.getElementById('student-status');
        const messageElement = document.getElementById('student-message');
        const timerElement = document.getElementById('student-timer');
        
        if (data.round_status === 'ended' || data.round_status === 'completed') {
            statusElement.textContent = 'Round Ended';
            statusElement.className = 'font-bold text-red-600';
            messageElement.innerHTML = `
                <div class="flex items-center">
                    <span class="text-2xl mr-3">🏁</span>
                    <div>
                        <div class="font-semibold text-red-600">Round ${data.current_round} Ended</div>
                        <div class="text-sm text-gray-600">Waiting for the next round to begin...</div>
                    </div>
                </div>
            `;
            messageElement.className = 'bg-red-50 border border-red-200 rounded-lg p-4';
            timerElement.textContent = 'Round Ended';
            timerElement.className = 'font-bold bg-red-500 text-white px-2 py-1 rounded font-mono';
            log('🏁 Round ended - timer stopped', false);
        } else if (data.round_status === 'started' || data.round_status === 'active') {
            statusElement.textContent = 'Game Active';
            statusElement.className = 'font-bold text-green-600';
            messageElement.innerHTML = `
                <div class="flex items-center">
                    <span class="text-2xl mr-3">🎮</span>
                    <div>
                        <div class="font-semibold text-green-600">Game Active</div>
                        <div class="text-sm text-gray-600">Round ${data.current_round} is running!</div>
                    </div>
                </div>
            `;
            messageElement.className = 'bg-green-50 border border-green-200 rounded-lg p-4';
            timerElement.className = 'font-bold bg-black text-yellow-300 px-2 py-1 rounded font-mono';
            log('🎮 Round ' + data.current_round + ' active', false);
        }
    }
    
    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        log('Round end test initialized', false);
        
        // Start timer simulation
        timerInterval = setInterval(updateStudentTimer, 1000);
        
        // Poll for status updates
        setInterval(async () => {
            try {
                const response = await fetch(`check_game_status.php?game_id=${testGameId}&team_id=4`);
                const result = await response.json();
                if (result.success) {
                    updateStudentView(result.data);
                }
            } catch (error) {
                log('❌ Polling error: ' + error.message, false);
            }
        }, 2000);
    });
    </script>
    
</body>
</html>
