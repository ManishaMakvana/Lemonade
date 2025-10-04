<?php
// Test page to verify real-time updates between teacher and student
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Real-time Game Updates</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="custom_modals.js"></script>
    <script src="student.js"></script>
</head>
<body class="bg-gray-100 p-8">
    
    <div class="max-w-6xl mx-auto">
        <h1 class="text-3xl font-bold mb-8 text-center">🍋 Real-time Game Update Test</h1>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- Teacher Side Simulation -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-yellow-600">Teacher Controls (Simulation)</h2>
                <div class="space-y-4">
                    <button onclick="testStartRound()" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg">
                        ▶️ Start Round
                    </button>
                    <button onclick="testPauseGame()" class="w-full bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg">
                        ⏸️ Pause Game
                    </button>
                    <button onclick="testResumeGame()" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                        ▶️ Resume Game
                    </button>
                    <button onclick="testEndRound()" class="w-full bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg">
                        ⏹️ End Round
                    </button>
                </div>
                
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold mb-2">Status Log:</h3>
                    <div id="teacher-log" class="text-sm text-gray-600 space-y-1"></div>
                </div>
            </div>
            
            <!-- Student Side Simulation -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-green-600">Student View (Live Updates)</h2>
                
                <div class="mb-6">
                    <div class="bg-gray-100 rounded-lg p-4 mb-4">
                        <div class="flex justify-between items-center">
                            <span class="font-semibold">Round:</span>
                            <span id="student-round" class="font-bold text-blue-600">0/12</span>
                        </div>
                        <div class="flex justify-between items-center mt-2">
                            <span class="font-semibold">Status:</span>
                            <span id="student-status" class="font-bold text-gray-600">Waiting for teacher to start</span>
                        </div>
                    </div>
                    
                    <div id="student-message" class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-center">
                            <span class="text-2xl mr-3">⏳</span>
                            <div>
                                <div class="font-semibold text-blue-600">Waiting for Game to Start</div>
                                <div class="text-sm text-gray-600">The teacher hasn't started the game yet.</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold mb-2">Update Log:</h3>
                    <div id="student-log" class="text-sm text-gray-600 space-y-1"></div>
                </div>
            </div>
            
        </div>
        
        <!-- Real Game Links -->
        <div class="mt-8 bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold mb-4">Real Game Links</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="teacher_control.php?game_id=1" target="_blank" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-center">
                    🎮 Teacher Control Panel
                </a>
                <a href="play_game_pro.php?team_id=4" target="_blank" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-center">
                    👥 Student Game Interface
                </a>
                <a href="test_realtime.php?game_id=1" target="_blank" class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg text-center">
                    🧪 Real-time Test Page
                </a>
            </div>
        </div>
    </div>
    
    <script>
    // Test game ID
    const testGameId = 1;
    
    function log(message, isTeacher = false) {
        const logElement = document.getElementById(isTeacher ? 'teacher-log' : 'student-log');
        const timestamp = new Date().toLocaleTimeString();
        logElement.innerHTML += `<div>${timestamp}: ${message}</div>`;
        logElement.scrollTop = logElement.scrollHeight;
    }
    
    // Teacher simulation functions
    async function testStartRound() {
        log('Starting round...', true);
        try {
            const response = await fetch('teacher_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_id=${testGameId}&action=start_round&duration=180&round_number=1`
            });
            const result = await response.json();
            if (result.success) {
                log('✅ ' + result.message, true);
                customAlert('Round started! Student should see update.', null, 'Success', '✅');
            } else {
                log('❌ ' + result.message, true);
            }
        } catch (error) {
            log('❌ Error: ' + error.message, true);
        }
    }
    
    async function testPauseGame() {
        log('Pausing game...', true);
        try {
            const response = await fetch('teacher_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_id=${testGameId}&action=pause_round`
            });
            const result = await response.json();
            if (result.success) {
                log('✅ ' + result.message, true);
            } else {
                log('❌ ' + result.message, true);
            }
        } catch (error) {
            log('❌ Error: ' + error.message, true);
        }
    }
    
    async function testResumeGame() {
        log('Resuming game...', true);
        try {
            const response = await fetch('teacher_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_id=${testGameId}&action=resume_round`
            });
            const result = await response.json();
            if (result.success) {
                log('✅ ' + result.message, true);
            } else {
                log('❌ ' + result.message, true);
            }
        } catch (error) {
            log('❌ Error: ' + error.message, true);
        }
    }
    
    async function testEndRound() {
        log('Ending round...', true);
        try {
            const response = await fetch('teacher_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `game_id=${testGameId}&action=end_round`
            });
            const result = await response.json();
            if (result.success) {
                log('✅ ' + result.message, true);
            } else {
                log('❌ ' + result.message, true);
            }
        } catch (error) {
            log('❌ Error: ' + error.message, true);
        }
    }
    
    // Student simulation - initialize polling
    document.addEventListener('DOMContentLoaded', function() {
        log('Real-time polling started', false);
        
        // Initialize GameStatusPoller
        if (typeof GameStatusPoller !== 'undefined') {
            window.testGamePoller = new GameStatusPoller(testGameId, {
                pollInterval: 2000,
                onStatusUpdate: function(data) {
                    console.log('Student update:', data);
                    
                    // Update student UI
                    document.getElementById('student-round').textContent = `${data.current_round}/${data.total_rounds}`;
                    
                    const statusElement = document.getElementById('student-status');
                    const messageElement = document.getElementById('student-message');
                    
                    if (data.round_status === 'started') {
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
                        log('🎮 Round ' + data.current_round + ' started!', false);
                    } else if (data.round_status === 'paused') {
                        statusElement.textContent = 'Game Paused';
                        statusElement.className = 'font-bold text-yellow-600';
                        messageElement.innerHTML = `
                            <div class="flex items-center">
                                <span class="text-2xl mr-3">⏸️</span>
                                <div>
                                    <div class="font-semibold text-yellow-600">Game Paused</div>
                                    <div class="text-sm text-gray-600">The teacher has paused the game.</div>
                                </div>
                            </div>
                        `;
                        messageElement.className = 'bg-yellow-50 border border-yellow-200 rounded-lg p-4';
                        log('⏸️ Game paused by teacher', false);
                    } else if (data.round_status === 'ended') {
                        statusElement.textContent = 'Round Ended';
                        statusElement.className = 'font-bold text-red-600';
                        messageElement.innerHTML = `
                            <div class="flex items-center">
                                <span class="text-2xl mr-3">🏁</span>
                                <div>
                                    <div class="font-semibold text-red-600">Round Ended</div>
                                    <div class="text-sm text-gray-600">Waiting for next round...</div>
                                </div>
                            </div>
                        `;
                        messageElement.className = 'bg-red-50 border border-red-200 rounded-lg p-4';
                        log('🏁 Round ' + data.current_round + ' ended', false);
                    } else {
                        statusElement.textContent = 'Waiting for teacher to start';
                        statusElement.className = 'font-bold text-gray-600';
                        messageElement.innerHTML = `
                            <div class="flex items-center">
                                <span class="text-2xl mr-3">⏳</span>
                                <div>
                                    <div class="font-semibold text-blue-600">Waiting for Game to Start</div>
                                    <div class="text-sm text-gray-600">The teacher hasn't started the game yet.</div>
                                </div>
                            </div>
                        `;
                        messageElement.className = 'bg-blue-50 border border-blue-200 rounded-lg p-4';
                    }
                },
                onError: function(error) {
                    log('❌ Polling error: ' + error.message, false);
                }
            });
        }
    });
    </script>
    
</body>
</html>
