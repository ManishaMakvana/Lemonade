<?php
// Simple test to verify check_game_status.php is working
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connection Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="custom_modals.js"></script>
</head>
<body class="bg-gray-100 p-8">
    
    <div class="max-w-2xl mx-auto bg-white rounded-lg shadow-lg p-8">
        <h1 class="text-2xl font-bold mb-6">Connection Test</h1>
        
        <div class="space-y-4">
            <button onclick="testConnection()" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                Test Connection to check_game_status.php
            </button>
            
            <div id="result" class="bg-gray-50 rounded-lg p-4 min-h-32">
                <p class="text-gray-600">Click the button above to test the connection...</p>
            </div>
        </div>
    </div>
    
    <script>
    async function testConnection() {
        const resultDiv = document.getElementById('result');
        resultDiv.innerHTML = '<p class="text-blue-600">Testing connection...</p>';
        
        try {
            const response = await fetch('check_game_status.php?game_id=5&team_id=4');
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            
            resultDiv.innerHTML = `
                <div class="space-y-2">
                    <h3 class="font-bold text-green-600">✅ Connection Successful!</h3>
                    <pre class="bg-gray-100 p-2 rounded text-sm overflow-auto">${JSON.stringify(data, null, 2)}</pre>
                </div>
            `;
            
            console.log('Connection test result:', data);
            
        } catch (error) {
            resultDiv.innerHTML = `
                <div class="space-y-2">
                    <h3 class="font-bold text-red-600">❌ Connection Failed!</h3>
                    <p class="text-red-600">Error: ${error.message}</p>
                </div>
            `;
            
            console.error('Connection test error:', error);
            
            // Show custom modal for connection error
            customAlert(`Connection failed: ${error.message}`, null, 'Connection Error', '❌');
        }
    }
    
    // Auto-test on page load
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Connection test page loaded');
        // testConnection(); // Uncomment to auto-test
    });
    </script>
    
</body>
</html>
