<?php
require_once 'auth.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Expense Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="icon" type="image/png" href="assets/images/logo.png">
</head>
<body>
    <nav>
        <a href="dashboard.php" class="nav-logo">
            <img src="assets/images/logo.png" alt="Logo" style="height: 35px; width: auto; vertical-align: middle; margin-right: 10px;">
            ExpenseTracker
        </a>
        <ul class="nav-links">
            <li><a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
            <li><a href="add_income.php" class="<?php echo $current_page == 'add_income.php' ? 'active' : ''; ?>">Income</a></li>
            <li><a href="add_expense.php" class="<?php echo $current_page == 'add_expense.php' ? 'active' : ''; ?>" >Expense</a></li>
            <li><a href="manage_income.php" class="<?php echo $current_page == 'manage_income.php' ? 'active' : ''; ?>">Income History</a></li>
            <li><a href="expense_history.php" class="<?php echo $current_page == 'expense_history.php' ? 'active' : ''; ?>">Expense History</a></li>
            <li><a href="reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">Reports</a></li>
            <li><a href="chat.php" class="<?php echo $current_page == 'chat.php' ? 'active' : ''; ?>">Finance Bot</a></li>
            <li><a href="achievements.php" class="<?php echo $current_page == 'achievements.php' ? 'active' : ''; ?>">Achievements</a></li>
            <li><a href="leaderboard.php" class="<?php echo $current_page == 'leaderboard.php' ? 'active' : ''; ?>">Leaderboard</a></li>
        </ul>
         <div class="user-profile">
            <span>Welcome, <strong><?php echo $_SESSION['username']; ?></strong></span>
            
            <button id="themeToggle" class="theme-toggle" title="Toggle Theme">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="moon-icon"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sun-icon" style="display:none;"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
            </button>

            <a href="logout.php" class="btn-logout">Log Out</a>
        </div>
    </nav>

    <script>
        // Theme Management
        const body = document.body;
        const themeBtn = document.getElementById('themeToggle');
        const sunIcon = themeBtn.querySelector('.sun-icon');
        const moonIcon = themeBtn.querySelector('.moon-icon');

        const currentTheme = localStorage.getItem('theme');
        if (currentTheme === 'dark') {
            body.classList.add('dark');
            sunIcon.style.display = 'block';
            moonIcon.style.display = 'none';
        }

        themeBtn.addEventListener('click', () => {
            body.classList.toggle('dark');
            const isDark = body.classList.contains('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            
            sunIcon.style.display = isDark ? 'block' : 'none';
            moonIcon.style.display = isDark ? 'none' : 'block';
        });
    </script>
    <div class="main-wrapper">
<!-- Professional Floating Voice Assistant -->
<div class="floating-voice-btn" id="voiceBtn">
    <svg class="mic-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
        <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
        <line x1="12" y1="19" x2="12" y2="22"></line>
    </svg>
    <span class="voice-text">Voice</span>
</div>

<!-- Voice Assistant Overlay -->
<div class="voice-assistant-overlay" id="voiceAssistantOverlay">
    <div class="voice-overlay-content">
        <div class="assistant-status" id="assistantStatus">Ready to help</div>
        <div class="mic-container">
            <div class="mic-glow"></div>
            <div class="mic-glow"></div>
            <div class="mic-glow"></div>
            <div class="mic-main">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
                    <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                    <line x1="12" y1="19" x2="12" y2="22"></line>
                </svg>
            </div>
        </div>
        <div class="transcript-container">
            <div class="interim-text" id="interimTranscript"></div>
            <div class="final-text" id="finalTranscript">"Try saying: Spent 500 for lunch"</div>
        </div>
    </div>
</div>

    <script src="assets/js/voice-assistant.js"></script>
