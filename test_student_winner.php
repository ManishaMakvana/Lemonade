<?php
// Test page to demonstrate student winner display functionality
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Winner Display Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="custom_modals.js"></script>
</head>
<body class="bg-gray-100 p-8">
    
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold mb-8 text-center">👥 Student Winner Display Test</h1>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- Student Interface Simulation -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-green-600">Student Interface</h2>
                
                <!-- Game Completed Section -->
                <div class="bg-green-50 border-2 border-green-200 rounded-2xl shadow p-6 text-center mb-6">
                    <h3 class="text-xl font-bold text-green-800 mb-2">🎉 Game Completed!</h3>
                    <p class="text-green-700 mb-4">View your final results and performance analysis.</p>
                    
                    <!-- Winner Information Card -->
                    <div class="bg-gradient-to-r from-yellow-100 to-yellow-200 rounded-xl p-4 mb-4 border-2 border-yellow-300">
                        <div class="flex items-center justify-center mb-2">
                            <span class="text-2xl mr-2">🏆</span>
                            <span class="text-lg font-bold text-yellow-800">YOU WON!</span>
                        </div>
                        <div class="text-sm text-gray-700">
                            <strong>Winner:</strong> Team Alpha 
                            <span class="font-bold text-green-600">($1,250.00)</span>
                        </div>
                    </div>
                    
                    <div class="flex gap-4 justify-center">
                        <button class="bg-gradient-to-r from-green-400 to-green-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg hover:scale-105 transition transform inline-block">
                            📊 View My Results
                        </button>
                        <button onclick="showWinnerPopup()" 
                                class="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg hover:scale-105 transition transform inline-block">
                            🏆 View Winner
                        </button>
                    </div>
                </div>
                
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold mb-2">Features:</h3>
                    <ul class="text-sm text-gray-600 space-y-1">
                        <li>✅ Winner information card</li>
                        <li>✅ "View My Results" button</li>
                        <li>✅ "View Winner" popup button</li>
                        <li>✅ Real-time winner updates</li>
                    </ul>
                </div>
            </div>
            
            <!-- Winner Popup Demo -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4 text-yellow-600">Winner Popup Demo</h2>
                
                <div class="space-y-4">
                    <button onclick="showWinnerPopup()" class="w-full bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-3 rounded-lg font-medium">
                        🏆 Show Winner Popup
                    </button>
                    <button onclick="hideWinnerPopup()" class="w-full bg-gray-500 hover:bg-gray-600 text-white px-4 py-3 rounded-lg font-medium">
                        ❌ Hide Winner Popup
                    </button>
                </div>
                
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold mb-2">Popup Features:</h3>
                    <ul class="text-sm text-gray-600 space-y-1">
                        <li>✅ Beautiful gradient design</li>
                        <li>✅ Winner name and cash amount</li>
                        <li>✅ Complete leaderboard</li>
                        <li>✅ Medal system (🥇🥈🥉)</li>
                        <li>✅ "My Results" link</li>
                        <li>✅ Smooth animations</li>
                    </ul>
                </div>
            </div>
            
        </div>
        
        <!-- Real Game Links -->
        <div class="mt-8 bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold mb-4">Real Game Links</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <a href="play_game_pro.php?team_id=4" target="_blank" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-center">
                    👥 Student Game Interface
                </a>
                <a href="manage_game.php?id=5" target="_blank" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-center">
                    🎮 Teacher Control Panel
                </a>
            </div>
        </div>
    </div>
    
    <!-- Winner Popup Modal -->
    <div id="winner-popup" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" style="display: none;">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0" id="winner-popup-content">
            <div class="bg-gradient-to-r from-yellow-100 to-yellow-200 rounded-t-2xl p-6 text-center">
                <div class="text-4xl mb-3">🏆</div>
                <h3 class="text-2xl font-bold text-yellow-800 mb-2" id="popup-winner-name">Team Alpha</h3>
                <p class="text-lg text-yellow-700" id="popup-winner-cash">Winner with $1,250.00</p>
            </div>
            
            <div class="p-6">
                <h4 class="font-semibold text-gray-700 mb-4">Final Leaderboard:</h4>
                <div id="popup-leaderboard" class="space-y-2">
                    <div class="flex justify-between items-center p-2 rounded bg-yellow-100">
                        <span class="font-medium">🥇 Team Alpha</span>
                        <span class="font-bold">$1,250.00</span>
                    </div>
                    <div class="flex justify-between items-center p-2 rounded bg-gray-100">
                        <span class="font-medium">🥈 Team Beta</span>
                        <span class="font-bold">$980.50</span>
                    </div>
                    <div class="flex justify-between items-center p-2 rounded bg-gray-50">
                        <span class="font-medium">🥉 Team Gamma</span>
                        <span class="font-bold">$750.25</span>
                    </div>
                </div>
                
                <div class="mt-6 flex gap-3">
                    <button onclick="hideWinnerPopup()" 
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded-lg transition-colors">
                        Close
                    </button>
                    <button class="flex-1 bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg transition-colors">
                        My Results
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Winner popup functions
    function showWinnerPopup() {
        const popup = document.getElementById('winner-popup');
        const content = document.getElementById('winner-popup-content');
        
        // Show popup with animation
        popup.style.display = 'flex';
        setTimeout(() => {
            content.style.transform = 'scale(1)';
            content.style.opacity = '1';
        }, 10);
    }
    
    function hideWinnerPopup() {
        const popup = document.getElementById('winner-popup');
        const content = document.getElementById('winner-popup-content');
        
        content.style.transform = 'scale(0.95)';
        content.style.opacity = '0';
        
        setTimeout(() => {
            popup.style.display = 'none';
        }, 300);
    }
    
    // Close popup when clicking outside
    document.getElementById('winner-popup').addEventListener('click', function(e) {
        if (e.target === this) {
            hideWinnerPopup();
        }
    });
    
    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Student winner display test initialized');
    });
    </script>
    
</body>
</html>
