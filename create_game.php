<?php
require_once 'config.php';
require_once 'functions.php';

requireRole('teacher');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: teacher_dashboard.php');
    exit;
}

$teacherId = getUserId();
$serverName = sanitizeInput($_POST['server_name'] ?? '');
$password = $_POST['password'] ?? '';

$params = [
    'initial_cash' => floatval($_POST['initial_cash'] ?? DEFAULT_INITIAL_CASH),
    'lemon_price' => floatval($_POST['lemon_price'] ?? DEFAULT_LEMON_PRICE),
    'sugar_price' => floatval($_POST['sugar_price'] ?? DEFAULT_SUGAR_PRICE),
    'barista_wage' => floatval($_POST['barista_wage'] ?? DEFAULT_BARISTA_WAGE),
    'barista_capacity' => intval($_POST['barista_capacity'] ?? DEFAULT_BARISTA_CAPACITY),
    'fixed_monthly_cost' => floatval($_POST['fixed_monthly_cost'] ?? DEFAULT_FIXED_COST),
    'round_duration' => intval($_POST['round_duration'] ?? DEFAULT_ROUND_DURATION),
    'total_rounds' => intval($_POST['total_rounds'] ?? DEFAULT_TOTAL_ROUNDS),
    'demand_mode' => sanitizeInput($_POST['demand_mode'] ?? 'preset'),
    'base_demand' => intval($_POST['base_demand'] ?? DEFAULT_BASE_DEMAND),
];

if (empty($serverName) || empty($password)) {
    $_SESSION['error'] = 'Server name and password are required';
    header('Location: teacher_dashboard.php');
    exit;
}

$result = createGame($teacherId, $serverName, $password, $params);

if ($result) {
    $_SESSION['success'] = 'Game server created successfully! Coupon Code: ' . $result['coupon_code'];
    header('Location: manage_game.php?id=' . $result['game_id']);
} else {
    $_SESSION['error'] = 'Failed to create game server';
    header('Location: teacher_dashboard.php');
}
exit;
?>

