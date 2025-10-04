<?php
// Installation Test & Verification Script
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Test - Lemonade Game</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .test-box {
            background: white;
            padding: 20px;
            margin: 10px 0;
            border-radius: 8px;
            border-left: 4px solid #ccc;
        }
        .success { border-left-color: #10b981; }
        .error { border-left-color: #ef4444; }
        .status { font-weight: bold; margin-left: 10px; }
        .success .status { color: #10b981; }
        .error .status { color: #ef4444; }
        h1 { text-align: center; }
        code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>🍋 Lemonade Game - Setup Verification</h1>
    
    <?php
    $tests = [];
    
    // Test 1: PHP Version
    $phpVersion = phpversion();
    $tests[] = [
        'name' => 'PHP Version',
        'result' => version_compare($phpVersion, '7.4.0', '>='),
        'message' => "PHP $phpVersion " . (version_compare($phpVersion, '7.4.0', '>=') ? '✓' : '✗ (Requires 7.4+)')
    ];
    
    // Test 2: Config File
    $configExists = file_exists('config.php');
    $tests[] = [
        'name' => 'Configuration File',
        'result' => $configExists,
        'message' => $configExists ? 'config.php found ✓' : 'config.php missing ✗'
    ];
    
    // Test 3: Database Connection
    if ($configExists) {
        require_once 'config.php';
        require_once 'db.php';
        
        try {
            $db = getDB();
            $conn = $db->getConnection();
            $tests[] = [
                'name' => 'Database Connection',
                'result' => true,
                'message' => 'Connected to MySQL successfully ✓'
            ];
            
            // Test 4: Database Tables
            $tables = ['users', 'games', 'teams', 'rounds', 'team_bids', 'team_inventory', 'transactions'];
            $existingTables = [];
            
            foreach ($tables as $table) {
                $result = $conn->query("SHOW TABLES LIKE '$table'");
                if ($result && $result->num_rows > 0) {
                    $existingTables[] = $table;
                }
            }
            
            $allTablesExist = count($existingTables) === count($tables);
            $tests[] = [
                'name' => 'Database Tables',
                'result' => $allTablesExist,
                'message' => $allTablesExist ? 
                    'All 7 required tables exist ✓' : 
                    'Missing tables: ' . implode(', ', array_diff($tables, $existingTables)) . ' ✗'
            ];
            
            // Test 5: Demo Users
            $userCheck = $conn->query("SELECT COUNT(*) as count FROM users");
            if ($userCheck) {
                $userCount = $userCheck->fetch_assoc()['count'];
                $tests[] = [
                    'name' => 'Demo Users',
                    'result' => $userCount > 0,
                    'message' => "$userCount user(s) found " . ($userCount > 0 ? '✓' : '✗')
                ];
            }
            
        } catch (Exception $e) {
            $tests[] = [
                'name' => 'Database Connection',
                'result' => false,
                'message' => 'Connection failed: ' . $e->getMessage() . ' ✗'
            ];
        }
    }
    
    // Test 6: Required Files
    $requiredFiles = [
        'index.php', 'login.php', 'register.php', 'functions.php', 
        'game_engine.php', 'teacher_dashboard.php', 'student_dashboard.php',
        'play_game.php', 'manage_game.php', 'styles.css'
    ];
    
    $missingFiles = [];
    foreach ($requiredFiles as $file) {
        if (!file_exists($file)) {
            $missingFiles[] = $file;
        }
    }
    
    $tests[] = [
        'name' => 'Required Files',
        'result' => empty($missingFiles),
        'message' => empty($missingFiles) ? 
            'All required files present ✓' : 
            'Missing: ' . implode(', ', $missingFiles) . ' ✗'
    ];
    
    // Test 7: Session Support
    $sessionStarted = session_status() === PHP_SESSION_ACTIVE;
    $tests[] = [
        'name' => 'PHP Sessions',
        'result' => $sessionStarted,
        'message' => $sessionStarted ? 'Sessions enabled ✓' : 'Sessions not active ✗'
    ];
    
    // Test 8: MySQLi Extension
    $mysqliLoaded = extension_loaded('mysqli');
    $tests[] = [
        'name' => 'MySQLi Extension',
        'result' => $mysqliLoaded,
        'message' => $mysqliLoaded ? 'MySQLi loaded ✓' : 'MySQLi not available ✗'
    ];
    
    // Display Results
    $allPassed = true;
    foreach ($tests as $test) {
        $class = $test['result'] ? 'success' : 'error';
        $status = $test['result'] ? 'PASS' : 'FAIL';
        if (!$test['result']) $allPassed = false;
        
        echo "<div class='test-box $class'>";
        echo "<strong>{$test['name']}:</strong>";
        echo "<span class='status'>[$status]</span>";
        echo "<div style='margin-top: 10px;'>{$test['message']}</div>";
        echo "</div>";
    }
    
    // Summary
    echo "<div style='text-align: center; margin-top: 30px; padding: 20px; background: white; border-radius: 8px;'>";
    if ($allPassed) {
        echo "<h2 style='color: #10b981;'>✅ All Tests Passed!</h2>";
        echo "<p>Your installation is ready. You can now:</p>";
        echo "<p><a href='index.php' style='display: inline-block; margin: 10px; padding: 12px 30px; background: #f59e0b; color: white; text-decoration: none; border-radius: 8px; font-weight: bold;'>Go to Application</a></p>";
        echo "<p style='color: #666; font-size: 0.9em;'>Demo Login: <code>teacher1</code> / <code>password</code></p>";
    } else {
        echo "<h2 style='color: #ef4444;'>❌ Some Tests Failed</h2>";
        echo "<p>Please review the errors above and:</p>";
        echo "<ul style='text-align: left; display: inline-block;'>";
        echo "<li>Ensure MySQL server is running</li>";
        echo "<li>Import database.sql file</li>";
        echo "<li>Check config.php database credentials</li>";
        echo "<li>Verify all files are uploaded</li>";
        echo "</ul>";
    }
    echo "</div>";
    ?>
    
    <div style="margin-top: 20px; padding: 15px; background: #fef3c7; border-radius: 8px; text-align: center;">
        <strong>Next Steps:</strong><br>
        1. Delete this file (test_setup.php) after verification<br>
        2. Change default passwords in production<br>
        3. Read <code>INSTALLATION.md</code> for complete guide
    </div>
</body>
</html>

