<?php
require_once 'config.php';
require_once 'functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        if (login($username, $password)) {
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid username or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Lemonade Cashflow Game</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center px-4">

    <div class="bg-white rounded-xl shadow-lg p-8 w-full max-w-md">
        
        <!-- Header -->
        <div class="text-center mb-6">
            <div class="flex items-center justify-center">
                <span class="text-3xl mr-3">🍋</span>
                <h1 class="text-2xl font-bold text-gray-800">Login</h1>
            </div>
        </div>
        
        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Login Form -->
        <form method="POST" action="" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                <input type="text" id="username" name="username" required autofocus 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                       placeholder="Enter username"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" id="password" name="password" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent"
                       placeholder="Enter password">
            </div>
            
            <button type="submit" 
                    class="w-full bg-teal-500 hover:bg-teal-600 text-white font-bold py-2 px-4 rounded-lg transition-colors duration-300">
                Login
            </button>
        </form>
        
        <!-- Footer Links -->
        <div class="mt-6 space-y-2">
            <p class="text-center text-gray-600">
                Don't have an account? 
                <a href="register.php" class="text-red-500 hover:text-red-600 font-medium">Register here</a>
            </p>
            <p class="text-center">
                <a href="index.php" class="text-red-500 hover:text-red-600 font-medium">← Back to home</a>
            </p>
        </div>
        
        <!-- Demo Credentials -->
        <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
            <p class="text-sm font-bold text-gray-800 mb-2">Demo Credentials:</p>
            <p class="text-sm text-gray-700">
                Teacher: <span class="text-orange-500 font-medium">teacher1</span> 
                / Password: <span class="text-orange-500 font-medium">password</span>
            </p>
        </div>
        
    </div>

</body>
</html>

