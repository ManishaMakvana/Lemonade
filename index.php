<?php
// Main Landing Page
require_once 'config.php';
require_once 'functions.php';

// Redirect based on login status
if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === 'teacher') {
        header('Location: teacher_dashboard.php');
    } else {
        header('Location: student_dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lemonade Cashflow Game</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .lemon-icon {
            background: linear-gradient(135deg, #FFD60A 0%, #FFA500 100%);
        }
        .leaf-icon {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
        }
    </style>
</head>
<body class="bg-white min-h-screen flex flex-col items-center justify-center px-4">

    <!-- Header Section -->
    <header class="text-center mb-8">
        <div class="flex items-center justify-center mb-4">
            <!-- Lemon Logo -->
            <div class="relative mr-4">
                <span class="text-4xl">🍋</span>
                <span class="text-sm absolute -top-1 -right-1">🍃</span>
            </div>
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">
                Lemonade Cashflow Game
            </h1>
        </div>
        <p class="text-lg text-gray-600 max-w-2xl mx-auto">
            Learn Business & Cashflow Management Through Interactive Gameplay
        </p>
    </header>

    <!-- Game Overview Card -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 max-w-3xl mx-auto border border-gray-100">
        <h2 class="text-xl font-bold text-gray-800 mb-4 text-center">
            A 12-round business simulation where you'll:
        </h2>
        <div class="space-y-3">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                </svg>
                <span class="text-gray-700 font-medium">Manage cashflow and resources</span>
            </div>
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                </svg>
                <span class="text-gray-700 font-medium">Compete with other teams</span>
            </div>
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                </svg>
                <span class="text-gray-700 font-medium">Make strategic pricing decisions</span>
            </div>
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                </svg>
                <span class="text-gray-700 font-medium">Learn real business principles</span>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="flex flex-col sm:flex-row gap-4 mb-8">
        <a href="join_game.php" 
           class="bg-teal-500 hover:bg-teal-600 text-white font-bold py-3 px-6 rounded-lg text-lg shadow-md hover:shadow-lg transition-all duration-300">
            🎮 Join Game
        </a>
        <a href="login.php" 
           class="bg-orange-500 hover:bg-orange-600 text-white font-bold py-3 px-6 rounded-lg text-lg shadow-md hover:shadow-lg transition-all duration-300">
            👨‍🏫 Teacher Login
        </a>
    </div>

    <!-- Role Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-3xl mx-auto">
        <!-- Teachers Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 text-center border border-gray-100">
            <div class="mb-4">
                <span class="text-4xl">👨‍🏫</span>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-3">Teachers</h3>
            <p class="text-gray-600 text-sm leading-relaxed">
                Create game servers, configure parameters, and manage student teams
            </p>
        </div>

        <!-- Students Card -->
        <div class="bg-white rounded-xl shadow-lg p-6 text-center border border-gray-100">
            <div class="mb-4">
                <span class="text-4xl">🎓</span>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-3">Students</h3>
            <p class="text-gray-600 text-sm leading-relaxed">
                Enter coupon code to join a game, make business decisions, and compete for the highest cashflow
            </p>
        </div>
    </div>


</body>
</html>

