-- Lemonade Cashflow Game Database Schema
-- MySQL Database Setup

CREATE DATABASE IF NOT EXISTS lemonade_game CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lemonade_game;

-- Users table (Teachers and Students)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    role ENUM('teacher', 'student') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- Game servers (created by teachers)
CREATE TABLE games (
    id INT PRIMARY KEY AUTO_INCREMENT,
    teacher_id INT NOT NULL,
    server_name VARCHAR(255) NOT NULL,
    coupon_code VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    status ENUM('setup', 'active', 'paused', 'completed') DEFAULT 'setup',
    current_round INT DEFAULT 0,
    total_rounds INT DEFAULT 12,
    
    -- Game parameters
    initial_cash DECIMAL(10,2) DEFAULT 500.00,
    lemon_price DECIMAL(10,2) DEFAULT 1.00,
    sugar_price DECIMAL(10,2) DEFAULT 0.50,
    barista_wage DECIMAL(10,2) DEFAULT 50.00,
    barista_capacity INT DEFAULT 300,
    fixed_monthly_cost DECIMAL(10,2) DEFAULT 20.00,
    round_duration_seconds INT DEFAULT 300,
    
    -- Demand settings
    demand_mode ENUM('preset', 'random', 'seasonal') DEFAULT 'preset',
    base_demand INT DEFAULT 200,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_coupon (coupon_code),
    INDEX idx_teacher (teacher_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Teams (students join games as teams)
CREATE TABLE teams (
    id INT PRIMARY KEY AUTO_INCREMENT,
    game_id INT NOT NULL,
    team_name VARCHAR(255) NOT NULL,
    student_id INT NOT NULL,
    cash_balance DECIMAL(10,2) DEFAULT 0.00,
    total_revenue DECIMAL(10,2) DEFAULT 0.00,
    total_costs DECIMAL(10,2) DEFAULT 0.00,
    total_waste INT DEFAULT 0,
    is_eliminated BOOLEAN DEFAULT FALSE,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_team_game (game_id, team_name),
    INDEX idx_game (game_id),
    INDEX idx_student (student_id),
    INDEX idx_cash (cash_balance)
) ENGINE=InnoDB;

-- Rounds data (tracks each round's parameters)
CREATE TABLE rounds (
    id INT PRIMARY KEY AUTO_INCREMENT,
    game_id INT NOT NULL,
    round_number INT NOT NULL,
    demand_quantity INT NOT NULL,
    lemon_price DECIMAL(10,2) NOT NULL,
    sugar_price DECIMAL(10,2) NOT NULL,
    barista_wage DECIMAL(10,2) NOT NULL,
    fixed_cost DECIMAL(10,2) NOT NULL,
    
    status ENUM('pending', 'active', 'paused', 'completed') DEFAULT 'pending',
    started_at TIMESTAMP NULL,
    ends_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    
    special_event VARCHAR(500) NULL,
    
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    UNIQUE KEY unique_game_round (game_id, round_number),
    INDEX idx_game_round (game_id, round_number),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Team bids/orders for each round
CREATE TABLE team_bids (
    id INT PRIMARY KEY AUTO_INCREMENT,
    round_id INT NOT NULL,
    team_id INT NOT NULL,
    
    -- Purchases
    lemons_purchased INT DEFAULT 0,
    sugar_purchased INT DEFAULT 0,
    baristas_hired INT DEFAULT 0,
    
    -- Production decision
    production_quantity INT DEFAULT 0,
    selling_price DECIMAL(10,2) DEFAULT 0.00,
    
    -- Results (calculated after round ends)
    glasses_sold INT DEFAULT 0,
    glasses_wasted INT DEFAULT 0,
    revenue DECIMAL(10,2) DEFAULT 0.00,
    
    -- Costs breakdown
    lemon_cost DECIMAL(10,2) DEFAULT 0.00,
    sugar_cost DECIMAL(10,2) DEFAULT 0.00,
    barista_cost DECIMAL(10,2) DEFAULT 0.00,
    fixed_cost DECIMAL(10,2) DEFAULT 0.00,
    total_cost DECIMAL(10,2) DEFAULT 0.00,
    
    net_earnings DECIMAL(10,2) DEFAULT 0.00,
    cash_after_round DECIMAL(10,2) DEFAULT 0.00,
    
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed BOOLEAN DEFAULT FALSE,
    
    FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    UNIQUE KEY unique_team_round (team_id, round_id),
    INDEX idx_round (round_id),
    INDEX idx_team (team_id),
    INDEX idx_price (selling_price)
) ENGINE=InnoDB;

-- Inventory tracking (current stock for each team)
CREATE TABLE team_inventory (
    team_id INT PRIMARY KEY,
    lemons INT DEFAULT 0,
    sugar INT DEFAULT 0,
    baristas INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Transaction log (audit trail)
CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_id INT NOT NULL,
    round_id INT NULL,
    transaction_type ENUM('initial_cash', 'purchase', 'sale', 'cost', 'adjustment') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description VARCHAR(500),
    balance_after DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE CASCADE,
    INDEX idx_team (team_id),
    INDEX idx_round (round_id),
    INDEX idx_type (transaction_type)
) ENGINE=InnoDB;

-- Game events/special events
CREATE TABLE game_events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    game_id INT NOT NULL,
    round_number INT NOT NULL,
    event_type ENUM('demand_shift', 'price_spike', 'wage_change', 'custom') NOT NULL,
    event_description TEXT,
    impact_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    INDEX idx_game_round (game_id, round_number)
) ENGINE=InnoDB;

-- Session tracking for real-time features
CREATE TABLE active_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    game_id INT NULL,
    team_id INT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    INDEX idx_token (session_token),
    INDEX idx_user (user_id),
    INDEX idx_game (game_id)
) ENGINE=InnoDB;

-- Insert default admin user (password: admin123 - change this!)
INSERT INTO users (username, password_hash, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@z2m.org', 'teacher');

-- Sample teacher for testing
INSERT INTO users (username, password_hash, email, role) VALUES 
('teacher1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher@z2m.org', 'teacher');

