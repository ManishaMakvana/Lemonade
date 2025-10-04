# Lemonade Cashflow Game - Installation Guide

## Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- XAMPP, WAMP, or similar (for local development)

## Installation Steps

### 1. Database Setup

1. Start your MySQL server
2. Open phpMyAdmin or MySQL command line
3. Import the database schema:
   ```sql
   mysql -u root -p < database.sql
   ```
   Or run the `database.sql` file in phpMyAdmin

### 2. Configuration

1. Open `config.php`
2. Update database credentials if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');  // Change if you have a password
   define('DB_NAME', 'lemonade_game');
   ```

### 3. File Permissions

Ensure your web server has read/write permissions for:
- All PHP files (read)
- Session directory (read/write)

### 4. Access the Application

1. Place all files in your web server root directory:
   - XAMPP: `C:\xampp\htdocs\cf\`
   - WAMP: `C:\wamp\www\cf\`

2. Access via browser:
   ```
   http://localhost/cf/
   ```

### 5. Default Login Credentials

#### Teacher Account
- Username: `teacher1`
- Password: `password`

#### Admin Account
- Username: `admin`
- Password: `admin123`

**⚠️ IMPORTANT: Change these passwords in production!**

## File Structure

```
cf/
├── config.php                 # Configuration settings
├── database.sql              # Database schema
├── db.php                    # Database connection handler
├── functions.php             # Utility functions
├── game_engine.php           # Game logic & round processing
├── index.php                 # Landing page
├── login.php                 # Login page
├── register.php              # Registration page
├── logout.php                # Logout handler
├── teacher_dashboard.php     # Teacher dashboard
├── student_dashboard.php     # Student dashboard
├── create_game.php           # Game creation handler
├── join_game.php             # Join game handler
├── manage_game.php           # Teacher game management
├── play_game.php             # Student gameplay interface
├── styles.css                # Stylesheet
└── INSTALLATION.md           # This file
```

## How to Use

### For Teachers

1. **Register/Login** as a teacher
2. **Create a Game Server**:
   - Set server name and password
   - Configure game parameters (prices, rounds, etc.)
   - Get a coupon code
3. **Share the Coupon Code** with students
4. **Manage the Game**:
   - Wait for students to join
   - Start each round manually
   - Monitor leaderboard
   - End rounds (or let timer expire)

### For Students

1. **Register/Login** as a student
2. **Join a Game**:
   - Enter coupon code from teacher
   - Enter server password
   - Choose team name
3. **Play Each Round**:
   - Purchase ingredients (lemons, sugar)
   - Hire baristas
   - Decide production quantity
   - Set selling price
   - Submit bid before timer ends
4. **View Results** after game completion

## Game Flow

1. **Setup Phase**: Teacher creates game, students join
2. **Round Loop** (1-12 rounds):
   - Teacher starts round
   - Timer begins (default: 5 minutes)
   - Students place bids
   - Round auto-ends or teacher manually ends
   - System allocates demand (lowest price first)
   - Results calculated, cash updated
3. **Completion**: Final leaderboard and reports

## Troubleshooting

### Database Connection Error
- Check MySQL server is running
- Verify credentials in `config.php`
- Ensure database `lemonade_game` exists

### Session Issues
- Check PHP session settings
- Ensure session directory is writable

### Page Not Loading
- Check file permissions
- Verify mod_rewrite is enabled (Apache)
- Check error logs

## Security Recommendations

1. **Change default passwords**
2. **Set strong database password**
3. **Disable error display in production**:
   ```php
   error_reporting(0);
   ini_set('display_errors', 0);
   ```
4. **Use HTTPS in production**
5. **Regularly backup database**

## Support

For issues or questions:
- Check error logs in browser console
- Review PHP error logs
- Verify database schema is complete

## Features

✅ Multi-user authentication
✅ Role-based access (teacher/student)
✅ Game server creation with coupon codes
✅ Real-time round timer
✅ Demand allocation algorithm
✅ Automatic cashflow calculations
✅ Leaderboard system
✅ Responsive design

## Next Steps

Future enhancements could include:
- PDF/Excel export for reports
- End-game narrative generator
- Charts and graphs
- Special events system
- Team chat/messaging
- Historical game archive

Enjoy the game! 🍋

