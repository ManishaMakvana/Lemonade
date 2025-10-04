<?php
// Simple test page to verify custom modals are working
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Custom Modals</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="custom_modals.js"></script>
</head>
<body class="bg-gray-100 p-8">
    
    <div class="max-w-2xl mx-auto bg-white rounded-lg shadow-lg p-8">
        <h1 class="text-2xl font-bold mb-6">Test Custom Modals</h1>
        
        <div class="space-y-4">
            <button onclick="testAlert()" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                Test Alert Modal
            </button>
            
            <button onclick="testConfirm()" class="w-full bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded">
                Test Confirm Modal
            </button>
            
            <button onclick="testPrompt()" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded">
                Test Prompt Modal
            </button>
            
            <button onclick="testDelete()" class="w-full bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded">
                Test Delete Modal
            </button>
        </div>
        
        <div class="mt-8 p-4 bg-gray-50 rounded">
            <h3 class="font-bold mb-2">Console Output:</h3>
            <div id="console-output" class="text-sm text-gray-600"></div>
        </div>
    </div>
    
    <script>
    function log(message) {
        const output = document.getElementById('console-output');
        output.innerHTML += '<div>' + new Date().toLocaleTimeString() + ': ' + message + '</div>';
        console.log(message);
    }
    
    function testAlert() {
        customAlert('This is a test alert! 🎉', () => {
            log('Alert closed');
        }, 'Test Alert', '✅');
    }
    
    function testConfirm() {
        customConfirm(
            'Do you want to proceed with this action?',
            () => {
                log('User confirmed');
            },
            () => {
                log('User cancelled');
            },
            'Test Confirm',
            '❓'
        );
    }
    
    function testPrompt() {
        customPrompt(
            'Enter your name:',
            'John Doe',
            (name) => {
                if (name) {
                    log('User entered: ' + name);
                } else {
                    log('User cancelled prompt');
                }
            },
            'Test Prompt',
            '✏️'
        );
    }
    
    function testDelete() {
        customDeleteConfirm(
            'Are you sure you want to delete this item?\n\nThis action cannot be undone.',
            () => {
                log('User confirmed deletion');
            },
            () => {
                log('User cancelled deletion');
            },
            'Test Delete',
            '🗑️'
        );
    }
    
    // Test on page load
    log('Custom modals loaded successfully!');
    </script>
    
</body>
</html>
