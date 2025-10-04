-- Real-time Game Status Database Setup
-- Add this to your existing database

USE lemonade_game;

-- Create game_status table for real-time updates
CREATE TABLE IF NOT EXISTS game_status (
    id INT PRIMARY KEY AUTO_INCREMENT,
    game_id INT NOT NULL,
    round_status ENUM('waiting', 'started', 'paused', 'ended') DEFAULT 'waiting',
    current_round INT DEFAULT 0,
    total_rounds INT DEFAULT 12,
    time_remaining INT DEFAULT 0, -- seconds
    round_started_at TIMESTAMP NULL,
    round_ends_at TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    UNIQUE KEY unique_game_status (game_id),
    INDEX idx_game_id (game_id),
    INDEX idx_status (round_status)
) ENGINE=InnoDB;

-- Create a trigger to automatically create game_status when a game is created
DELIMITER //
CREATE TRIGGER IF NOT EXISTS create_game_status 
AFTER INSERT ON games 
FOR EACH ROW 
BEGIN
    INSERT INTO game_status (game_id, round_status, total_rounds) 
    VALUES (NEW.id, 'waiting', NEW.total_rounds);
END//
DELIMITER ;

-- Insert initial status for existing games (if any)
INSERT IGNORE INTO game_status (game_id, round_status, total_rounds)
SELECT id, status, total_rounds FROM games WHERE id NOT IN (SELECT game_id FROM game_status);
