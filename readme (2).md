🎮 Game Design & Development Guideline Document

Game Title: Lemonade Cashflow Game
Platform: www.z2m.org/lemonade

1. Game Description

The Lemonade Cashflow Game is a 12-round online simulation where student teams run a virtual lemonade business. Each round represents one month. Students must make decisions on purchasing ingredients, hiring baristas, setting production levels, and pricing.

The game teaches cashflow management, supply-demand economics, and strategic decision-making.

2. Game Importance (Educational Objective)

Understand cashflow vs profit.

Learn resource allocation (ingredients, labor).

Experience competition and pricing strategy.

Manage waste, risk, and market shocks.

Apply business principles in an interactive, classroom-friendly format.

3. Roles & Permissions
Teacher (Admin)

Create game server (Coupon Code, Server Name, Password).

Configure parameters:

Initial Cash.

Ingredient prices.

Barista wage.

Fixed monthly cost.

Round duration.

Seasonal demand (preset or random).

Control:

Start/Pause/Reset round.

Override demand if needed.

View team status in dashboard.

Student (Player)

Join server with password + Team Name.

Input:

Ingredient purchases.

Baristas hired.

Production quantity.

Selling price per glass.

View:

Own inventory, costs, revenue, cash balance.

Leaderboard (cash balances only).

4. Game Flow
Setup

Teacher creates server with coupon code.

Students join with team names.

Teacher confirms all teams and sets starting parameters.

Monthly Round (Loop)

Students purchase inputs (lemons, sugar, baristas).

Students decide production quantity (limited by ingredients + barista capacity).

Students decide selling price per glass.

System allocates demand (lowest price wins; ties split fairly).

Unsold lemonade wasted; inventory updated.

Financials calculated (revenue, costs, margins, fixed cost).

Cash balance updated.

End of Game (After 12 Rounds)

Final leaderboard (ranked by Cash Balance).

Full reports revealed.

Reflection summary generated for each team.

5. Game Logic
Recipe

1 Lemon + 1 Sugar + 1 Barista Capacity = 1 glass lemonade.

Costs

Lemon: $1 each.

Sugar: $0.5 each.

Barista: $50/month (capacity = 300 glasses/month).

Fixed monthly cost: $20 baseline (rent/utilities).

Demand Allocation

System fulfills cheapest offers first.

If multiple bids at same price:

Split proportionally.

Example:

Team A: 50 @$1

Team B: 25 @$1

Team C: 75 @$1

First 75 split evenly (25 each).

Next 50 split (25 A, 25 C).

Last 25 → C.

Cashflow

Revenue = Glasses Sold × Price.

Variable Cost = Lemons + Sugar.

Labor Cost = Baristas × Wage.

Fixed Cost = Rent/Utilities.

Net Earnings = Revenue – (Variable + Labor + Fixed).

Cash Balance = Previous Cash + Net Earnings.

Special Events (Optional)

Seasonal demand shifts.

Ingredient price spikes.

Barista wage fluctuation.

6. Example Flow (Round)

Demand = 200 glasses.

Team A bids 50 @$1.5.

Team B bids 100 @$1.0.

Team C bids 150 @$0.8.

Result:

Cheapest first: Team C sells 150 @$0.8.

Remaining demand 50 → Team B sells 50 @$1.0.

Team A sells 0 (too expensive).

Team B wastes 50 unsold.

7. Reports in Detail
Per Round (for each team)

Orders placed.

Glasses produced.

Glasses sold.

Waste.

Revenue.

Costs (lemons, sugar, barista, fixed).

Net earnings.

Cash balance.

End of Game Report

Final Cash Balance.

Total Revenue.

ROI %.

Efficiency (waste %).

Gross Margin %.

Leaderboard.

Graphs:

Cash balance over 12 months.

Profit/Loss per round.

Demand vs Supply.

8. End-of-Game Statement (Auto-Generated)

Example Output for Team X:

“Your team started with $500. Over 12 months, you produced 1,200 glasses, sold 1,000, and wasted 200. You generated total revenue of $1,800, with $1,000 costs, leaving you a final cash balance of $800. Your efficiency was 83% and ROI was 60%. Your strategy leaned towards aggressive pricing. In real markets, this would represent a cost-leader model.”

9. Pros & Cons Reflection (For Students)

Pros: What worked (pricing, cost control, inventory strategy).

Cons: What didn’t (overproduction, high fixed cost burden, wrong pricing).

Encourages self-assessment + teacher discussion.

10. Technical Notes
User Interface (Minimalistic Design)

Clickable Buttons (highlighted): Purchase, Hire Baristas, Set Price, Confirm Bid.

Information (grey or read-only): Inventory count, Cash Balance, Market News.

Timer (always visible, top bar).

Leaderboard (cash balances only, side panel).

Reports Export

Teams can download PDF/Excel report of their own results.

Teacher can download consolidated report of all teams.

Edge Cases

No action before timer = 0 bid.

Overspending attempt = system error, bid rejected.

Negative cash = allow debt or eliminate team (configurable).

✅ Final Checklist for IT Team

 Multi-user real-time (teacher + student logins).

 Server creation + coupon system.

 Student join flow with team names.

 Admin + Student dashboards (minimal, intuitive).

 Demand allocation algorithm.

 Round timer + auto-resolve.

 Reports + leaderboard system.

 End-game narrative generator.

 Export (PDF/Excel).