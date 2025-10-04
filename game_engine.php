<?php
// Core Game Engine - Round Processing and Demand Allocation

require_once 'config.php';
require_once 'db.php';

class GameEngine {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Start a new round
     */
    public function startRound($gameId) {
        $this->db->beginTransaction();
        
        try {
            // Get game details
            $game = $this->getGame($gameId);
            
            if ($game['status'] !== 'active' && $game['status'] !== 'setup') {
                throw new Exception('Game is not active');
            }
            
            $currentRound = $game['current_round'] + 1;
            
            if ($currentRound > $game['total_rounds']) {
                throw new Exception('Game has reached maximum rounds');
            }
            
            // Calculate demand for this round
            $demand = $this->calculateDemand($game, $currentRound);
            
            // Create round record
            $stmt = $this->db->prepare("
                INSERT INTO rounds (game_id, round_number, demand_quantity, lemon_price, 
                    sugar_price, barista_wage, fixed_cost, status, started_at, ends_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW(), DATE_ADD(NOW(), INTERVAL ? SECOND))
            ");
            
            $stmt->bind_param("iidddddi", $gameId, $currentRound, $demand, 
                $game['lemon_price'], $game['sugar_price'], $game['barista_wage'], 
                $game['fixed_monthly_cost'], $game['round_duration_seconds']);
            
            $stmt->execute();
            $roundId = $this->db->lastInsertId();
            
            // Update game status and current round
            $updateStmt = $this->db->prepare("UPDATE games SET status = 'active', current_round = ? WHERE id = ?");
            $updateStmt->bind_param("ii", $currentRound, $gameId);
            $updateStmt->execute();
            
            $this->db->commit();
            return $roundId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Pause the current round
     */
    public function pauseRound($gameId) {
        $this->db->beginTransaction();
        
        try {
            $game = $this->getGame($gameId);
            
            if ($game['status'] !== 'active') {
                throw new Exception('Game is not active');
            }
            
            // Update game status to paused
            $stmt = $this->db->prepare("UPDATE games SET status = 'paused' WHERE id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            
            // Update current round status to paused
            if ($game['current_round'] > 0) {
                $roundStmt = $this->db->prepare("UPDATE rounds SET status = 'paused' WHERE game_id = ? AND round_number = ?");
                $roundStmt->bind_param("ii", $gameId, $game['current_round']);
                $roundStmt->execute();
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Resume the current round
     */
    public function resumeRound($gameId) {
        $this->db->beginTransaction();
        
        try {
            $game = $this->getGame($gameId);
            
            if ($game['status'] !== 'paused') {
                throw new Exception('Game is not paused');
            }
            
            // Update game status to active
            $stmt = $this->db->prepare("UPDATE games SET status = 'active' WHERE id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            
            // Update current round status to active
            if ($game['current_round'] > 0) {
                $roundStmt = $this->db->prepare("UPDATE rounds SET status = 'active' WHERE game_id = ? AND round_number = ?");
                $roundStmt->bind_param("ii", $gameId, $game['current_round']);
                $roundStmt->execute();
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Calculate demand based on game settings
     */
    private function calculateDemand($game, $roundNumber) {
        $baseDemand = $game['base_demand'];
        
        switch ($game['demand_mode']) {
            case 'random':
                // +/- 30% variation
                return round($baseDemand * (0.7 + (rand(0, 60) / 100)));
                
            case 'seasonal':
                // Seasonal pattern (higher in summer months)
                $seasonalMultipliers = [0.6, 0.7, 0.8, 0.9, 1.0, 1.2, 1.3, 1.2, 1.0, 0.9, 0.8, 0.7];
                $multiplier = $seasonalMultipliers[($roundNumber - 1) % 12];
                return round($baseDemand * $multiplier);
                
            case 'preset':
            default:
                return $baseDemand;
        }
    }
    
    /**
     * Check if team should be eliminated due to insufficient cash
     */
    public function checkTeamElimination($teamId) {
        $team = $this->getTeam($teamId);
        
        if (!$team) {
            return false;
        }
        
        // Check if team is already eliminated
        if ($team['is_eliminated']) {
            return true;
        }
        
        // Check if cash is below minimum threshold
        if ($team['cash_balance'] < MINIMUM_CASH_THRESHOLD && !ALLOW_NEGATIVE_CASH) {
            $this->eliminateTeam($teamId);
            return true;
        }
        
        return false;
    }
    
    /**
     * Eliminate a team
     */
    public function eliminateTeam($teamId) {
        $stmt = $this->db->prepare("UPDATE teams SET is_eliminated = TRUE WHERE id = ?");
        $stmt->bind_param("i", $teamId);
        $stmt->execute();
        
        // Log the elimination
        $team = $this->getTeam($teamId);
        $this->logTransaction($teamId, 0, 'elimination', 0, 
            "Team eliminated due to insufficient cash balance", $team['cash_balance']);
        
        return true;
    }
    
    /**
     * Get team status with elimination check
     */
    public function getTeamStatus($teamId) {
        $team = $this->getTeam($teamId);
        
        if (!$team) {
            return ['status' => 'not_found'];
        }
        
        $isEliminated = $team['is_eliminated'];
        $isLowCash = $team['cash_balance'] < ELIMINATION_WARNING_THRESHOLD;
        
        return [
            'status' => $isEliminated ? 'eliminated' : ($isLowCash ? 'warning' : 'active'),
            'cash_balance' => $team['cash_balance'],
            'is_eliminated' => $isEliminated,
            'is_low_cash' => $isLowCash
        ];
    }
    
    /**
     * Submit team bid for current round
     */
    public function submitBid($teamId, $roundId, $bidData) {
        $this->db->beginTransaction();
        
        try {
            // Get team and round info
            $team = $this->getTeam($teamId);
            $round = $this->getRound($roundId);
            
            if ($round['status'] !== 'active') {
                throw new Exception('Round is not active');
            }
            
            // Get inventory
            $inventory = $this->getInventory($teamId);
            
            // Calculate costs
            $lemonCost = $bidData['lemons_purchased'] * $round['lemon_price'];
            $sugarCost = $bidData['sugar_purchased'] * $round['sugar_price'];
            $baristaCost = $bidData['baristas_hired'] * $round['barista_wage'];
            $fixedCost = $round['fixed_cost'];
            $totalCost = $lemonCost + $sugarCost + $baristaCost + $fixedCost;
            
            // Check if team can afford this
            if ($team['cash_balance'] < $totalCost) {
                if (!ALLOW_NEGATIVE_CASH) {
                    throw new Exception('Insufficient cash balance. You need ' . formatCurrency($totalCost - $team['cash_balance']) . ' more.');
                } else {
                    // Allow negative cash (debt) - show warning but allow submission
                    $debtAmount = $totalCost - $team['cash_balance'];
                    // Log the debt warning
                    error_log("Team {$teamId} going into debt: " . formatCurrency($debtAmount));
                }
            }
            
            // Check if team is eliminated
            if ($this->checkTeamElimination($teamId)) {
                throw new Exception('Team has been eliminated due to insufficient funds');
            }
            
            // Check production capacity
            $totalBaristas = $inventory['baristas'] + $bidData['baristas_hired'];
            $maxProduction = $totalBaristas * $this->getBaristaCapacity($round['game_id']);
            
            if ($bidData['production_quantity'] > $maxProduction) {
                throw new Exception('Production exceeds barista capacity');
            }
            
            // Check ingredient availability
            $totalLemons = $inventory['lemons'] + $bidData['lemons_purchased'];
            $totalSugar = $inventory['sugar'] + $bidData['sugar_purchased'];
            
            if ($bidData['production_quantity'] > $totalLemons || $bidData['production_quantity'] > $totalSugar) {
                throw new Exception('Insufficient ingredients for production');
            }
            
            // Insert or update bid
            $stmt = $this->db->prepare("
                INSERT INTO team_bids (round_id, team_id, lemons_purchased, sugar_purchased, 
                    baristas_hired, production_quantity, selling_price, lemon_cost, sugar_cost, 
                    barista_cost, fixed_cost, total_cost)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    lemons_purchased = VALUES(lemons_purchased),
                    sugar_purchased = VALUES(sugar_purchased),
                    baristas_hired = VALUES(baristas_hired),
                    production_quantity = VALUES(production_quantity),
                    selling_price = VALUES(selling_price),
                    lemon_cost = VALUES(lemon_cost),
                    sugar_cost = VALUES(sugar_cost),
                    barista_cost = VALUES(barista_cost),
                    fixed_cost = VALUES(fixed_cost),
                    total_cost = VALUES(total_cost),
                    submitted_at = NOW()
            ");
            
            $stmt->bind_param("iiiiiidddddd", $roundId, $teamId, 
                $bidData['lemons_purchased'], $bidData['sugar_purchased'], 
                $bidData['baristas_hired'], $bidData['production_quantity'], 
                $bidData['selling_price'], $lemonCost, $sugarCost, $baristaCost, $fixedCost, $totalCost);
            
            $stmt->execute();
            
            // Update inventory (add purchases, don't deduct production yet - that happens when round ends)
            $this->updateInventory($teamId, [
                'lemons' => $totalLemons,
                'sugar' => $totalSugar,
                'baristas' => $totalBaristas
            ]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Process round end - demand allocation algorithm
     */
    public function processRoundEnd($roundId) {
        $this->db->beginTransaction();
        
        try {
            $round = $this->getRound($roundId);
            
            if ($round['status'] !== 'active') {
                throw new Exception('Round is not active');
            }
            
            // Get all bids for this round, ordered by price (lowest first)
            $stmt = $this->db->prepare("
                SELECT * FROM team_bids 
                WHERE round_id = ? AND processed = FALSE
                ORDER BY selling_price ASC, submitted_at ASC
            ");
            $stmt->bind_param("i", $roundId);
            $stmt->execute();
            $bids = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // Allocate demand
            $remainingDemand = $round['demand_quantity'];
            $allocationResults = [];
            
            // Group bids by price
            $bidsByPrice = [];
            foreach ($bids as $bid) {
                $price = $bid['selling_price'];
                if (!isset($bidsByPrice[$price])) {
                    $bidsByPrice[$price] = [];
                }
                $bidsByPrice[$price][] = $bid;
            }
            
            // Process each price level
            foreach ($bidsByPrice as $price => $priceBids) {
                if ($remainingDemand <= 0) break;
                
                // Calculate total supply at this price
                $totalSupply = array_sum(array_column($priceBids, 'production_quantity'));
                
                if ($totalSupply <= $remainingDemand) {
                    // All bids at this price fulfilled completely
                    foreach ($priceBids as $bid) {
                        $allocationResults[$bid['id']] = $bid['production_quantity'];
                        $remainingDemand -= $bid['production_quantity'];
                    }
                } else {
                    // Partial fulfillment - split proportionally
                    foreach ($priceBids as $bid) {
                        $proportion = $bid['production_quantity'] / $totalSupply;
                        $allocated = floor($remainingDemand * $proportion);
                        $allocationResults[$bid['id']] = $allocated;
                    }
                    $remainingDemand = 0;
                }
            }
            
            // Update each bid with results
            foreach ($bids as $bid) {
                $glassesSold = $allocationResults[$bid['id']] ?? 0;
                $glassesWasted = $bid['production_quantity'] - $glassesSold;
                $revenue = $glassesSold * $bid['selling_price'];
                $netEarnings = $revenue - $bid['total_cost'];
                
                // Get team current cash
                $team = $this->getTeam($bid['team_id']);
                $newCash = $team['cash_balance'] + $netEarnings;
                
                // Update bid record
                $updateBidStmt = $this->db->prepare("
                    UPDATE team_bids 
                    SET glasses_sold = ?, glasses_wasted = ?, revenue = ?, 
                        net_earnings = ?, cash_after_round = ?, processed = TRUE
                    WHERE id = ?
                ");
                $updateBidStmt->bind_param("iidddi", $glassesSold, $glassesWasted, $revenue, 
                    $netEarnings, $newCash, $bid['id']);
                $updateBidStmt->execute();
                
                // Update team cash and totals
                $updateTeamStmt = $this->db->prepare("
                    UPDATE teams 
                    SET cash_balance = ?, total_revenue = total_revenue + ?, 
                        total_costs = total_costs + ?, total_waste = total_waste + ?
                    WHERE id = ?
                ");
                $updateTeamStmt->bind_param("dddii", $newCash, $revenue, $bid['total_cost'], 
                    $glassesWasted, $bid['team_id']);
                $updateTeamStmt->execute();
                
                // Check if team should be eliminated after this round
                if (!$ALLOW_NEGATIVE_CASH && $newCash < MINIMUM_CASH_THRESHOLD) {
                    $this->eliminateTeam($bid['team_id']);
                }
                
                // Update inventory (deduct used ingredients)
                $inventory = $this->getInventory($bid['team_id']);
                $this->updateInventory($bid['team_id'], [
                    'lemons' => $inventory['lemons'] - $bid['production_quantity'],
                    'sugar' => $inventory['sugar'] - $bid['production_quantity'],
                    'baristas' => $inventory['baristas'] // Baristas stay
                ]);
                
                // Log transactions
                if ($revenue > 0) {
                    $this->logTransaction($bid['team_id'], $roundId, 'sale', $revenue, 
                        "Sales revenue (Round " . $round['round_number'] . ")", $newCash);
                }
                if ($bid['total_cost'] > 0) {
                    $this->logTransaction($bid['team_id'], $roundId, 'cost', -$bid['total_cost'], 
                        "Round costs (Round " . $round['round_number'] . ")", $newCash);
                }
            }
            
            // Mark round as completed
            $completeRoundStmt = $this->db->prepare("UPDATE rounds SET status = 'completed', completed_at = NOW() WHERE id = ?");
            $completeRoundStmt->bind_param("i", $roundId);
            $completeRoundStmt->execute();
            
            // Check if game is complete
            $game = $this->getGame($round['game_id']);
            if ($game['current_round'] >= $game['total_rounds']) {
                // Game is complete - mark as completed
                $completeGameStmt = $this->db->prepare("UPDATE games SET status = 'completed', completed_at = NOW() WHERE id = ?");
                $completeGameStmt->bind_param("i", $round['game_id']);
                $completeGameStmt->execute();
                
                $this->db->commit();
                return ['status' => 'completed', 'message' => 'Game completed! All 12 rounds finished.'];
            } else {
                // Game continues - just end current round, don't auto-start next round
                $this->db->commit();
                return ['status' => 'round_ended', 'message' => "Round {$game['current_round']} ended successfully! Click 'Start Round " . ($game['current_round'] + 1) . "' to begin the next round."];
            }
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    // Helper functions
    
    private function getGame($gameId) {
        $stmt = $this->db->prepare("SELECT * FROM games WHERE id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    private function getTeam($teamId) {
        $stmt = $this->db->prepare("SELECT * FROM teams WHERE id = ?");
        $stmt->bind_param("i", $teamId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    private function getRound($roundId) {
        $stmt = $this->db->prepare("SELECT * FROM rounds WHERE id = ?");
        $stmt->bind_param("i", $roundId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    private function getInventory($teamId) {
        $stmt = $this->db->prepare("SELECT * FROM team_inventory WHERE team_id = ?");
        $stmt->bind_param("i", $teamId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    private function updateInventory($teamId, $amounts) {
        $stmt = $this->db->prepare("
            UPDATE team_inventory 
            SET lemons = ?, sugar = ?, baristas = ?
            WHERE team_id = ?
        ");
        $stmt->bind_param("iiii", $amounts['lemons'], $amounts['sugar'], $amounts['baristas'], $teamId);
        return $stmt->execute();
    }
    
    private function getBaristaCapacity($gameId) {
        $game = $this->getGame($gameId);
        return $game['barista_capacity'];
    }
    
    private function logTransaction($teamId, $roundId, $type, $amount, $description, $balanceAfter) {
        $stmt = $this->db->prepare("
            INSERT INTO transactions (team_id, round_id, transaction_type, amount, description, balance_after)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iisdsd", $teamId, $roundId, $type, $amount, $description, $balanceAfter);
        return $stmt->execute();
    }
}
?>

