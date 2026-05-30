<?php
/**
 * Gamification System Core Logic
 */

/**
 * Add points to a user's total
 */
function add_points($pdo, $user_id, $points) {
    $stmt = $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?");
    return $stmt->execute([$points, $user_id]);
}

/**
 * Deduct points from a user's total (Never below 0)
 */
function deduct_points($pdo, $user_id, $points) {
    $stmt = $pdo->prepare("UPDATE users SET points = GREATEST(points - ?, 0) WHERE id = ?");
    return $stmt->execute([$points, $user_id]);
}

/**
 * Assign a badge to a user if they don't already have it
 */
function assign_badge($pdo, $user_id, $badge_name) {
    // Fetch current badges
    $stmt = $pdo->prepare("SELECT badges FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $current_badges_str = $stmt->fetchColumn() ?: "";
    
    $current_badges = array_filter(explode(',', $current_badges_str));
    
    if (!in_array($badge_name, $current_badges)) {
        $current_badges[] = $badge_name;
        $new_badges_str = implode(',', $current_badges);
        
        $stmt = $pdo->prepare("UPDATE users SET badges = ? WHERE id = ?");
        $stmt->execute([$new_badges_str, $user_id]);
        return true; // New badge assigned
    }
    return false; // Badge already exists
}

/**
 * Remove a badge from a user's collection
 */
function remove_badge($pdo, $user_id, $badge_name) {
    $stmt = $pdo->prepare("SELECT badges FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $current_badges_str = $stmt->fetchColumn() ?: "";
    
    $current_badges = array_filter(explode(',', $current_badges_str));
    
    if (($key = array_search($badge_name, $current_badges)) !== false) {
        unset($current_badges[$key]);
        $new_badges_str = implode(',', $current_badges);
        
        $stmt = $pdo->prepare("UPDATE users SET badges = ? WHERE id = ?");
        $stmt->execute([$new_badges_str, $user_id]);
        return true; 
    }
    return false;
}

/**
 * Check and assign badges based on spending history
 */
function check_achievements($pdo, $user_id) {
    $messages = [];

    // 1. No Spend Day (Check Yesterday)
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE user_id = ? AND date = ?");
    $stmt->execute([$user_id, $yesterday]);
    if ($stmt->fetchColumn() == 0) {
        if (assign_badge($pdo, $user_id, 'No Spend Day')) {
            add_points($pdo, $user_id, 50);
            $messages[] = "🏆 New Badge: No Spend Day! (+50 Points)";
        }
    }

    // 2. Budget Master (Stayed under budget for 7 consecutive days)
    $daily_limit = 1000; 
    $stmt = $pdo->prepare("
        SELECT date, SUM(amount) as daily_total 
        FROM expenses 
        WHERE user_id = ? AND date >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY) 
        GROUP BY date
    ");
    $stmt->execute([$user_id]);
    $history = $stmt->fetchAll();
    
    $is_master = (count($history) >= 1); 
    foreach ($history as $day) {
        if ($day['daily_total'] > $daily_limit) {
            $is_master = false;
            break;
        }
    }
    
    if ($is_master && count($history) > 0) {
        if (assign_badge($pdo, $user_id, 'Budget Master')) {
            add_points($pdo, $user_id, 100);
            $messages[] = "🏆 New Badge: Budget Master! (+100 Points)";
        }
    }

    // 3. Smart Saver (Spent less this week than last week)
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN date >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY) THEN amount ELSE 0 END) as current_week,
            SUM(CASE WHEN date >= DATE_SUB(CURRENT_DATE, INTERVAL 14 DAY) AND date < DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY) THEN amount ELSE 0 END) as previous_week
        FROM expenses 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $comparison = $stmt->fetch();
    
    if ($comparison['current_week'] < $comparison['previous_week'] && $comparison['previous_week'] > 0) {
        if (assign_badge($pdo, $user_id, 'Smart Saver')) {
            add_points($pdo, $user_id, 75);
            $messages[] = "🏆 New Badge: Smart Saver! (+75 Points)";
        }
    }

    // --- NEW BADGES ---

    // 4. Consistency King (7 Day Streak)
    $stmt = $pdo->prepare("SELECT streak FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->fetchColumn() >= 7) {
        if (assign_badge($pdo, $user_id, 'Consistency King')) {
            add_points($pdo, $user_id, 150);
            $messages[] = "🏆 New Badge: Consistency King! (+150 Points)";
        }
    }

    // 5. Big Earner (Single income > 10,000)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM income WHERE user_id = ? AND amount >= 10000");
    $stmt->execute([$user_id]);
    if ($stmt->fetchColumn() > 0) {
        if (assign_badge($pdo, $user_id, 'Big Earner')) {
            add_points($pdo, $user_id, 200);
            $messages[] = "🏆 New Badge: Big Earner! (+200 Points)";
        }
    }

    // 6. Penny Pincher (Recorded an expense < 50)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE user_id = ? AND amount < 50");
    $stmt->execute([$user_id]);
    if ($stmt->fetchColumn() > 0) {
        if (assign_badge($pdo, $user_id, 'Penny Pincher')) {
            add_points($pdo, $user_id, 30);
            $messages[] = "🏆 New Badge: Penny Pincher! (+30 Points)";
        }
    }

    // 7. Wealth Builder (Balance over 50,000)
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COALESCE(SUM(amount), 0) FROM income WHERE user_id = ?) - 
            (SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE user_id = ?) 
        as balance
    ");
    $stmt->execute([$user_id, $user_id]);
    if ($stmt->fetchColumn() >= 50000) {
        if (assign_badge($pdo, $user_id, 'Wealth Builder')) {
            add_points($pdo, $user_id, 500);
            $messages[] = "🏆 New Badge: Wealth Builder! (+500 Points)";
        }
    }

    return $messages;
}


/**
 * Update the user's daily streak
 */
function update_streak($pdo, $user_id) {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT last_activity, streak FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    $last_activity = $user['last_activity'];
    $current_streak = $user['streak'] ?? 0;
    
    if (!$last_activity) {
        // First activity ever
        $new_streak = 1;
    } else {
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        if ($last_activity == $yesterday) {
            $new_streak = $current_streak + 1;
        } elseif ($last_activity == $today) {
            $new_streak = $current_streak; // Already updated today
        } else {
            $new_streak = 1; // Streak broken
        }
    }
    
    if ($last_activity != $today) {
        $stmt = $pdo->prepare("UPDATE users SET streak = ?, last_activity = ? WHERE id = ?");
        $stmt->execute([$new_streak, $today, $user_id]);
        
        // Award points for streak milestones
        if ($new_streak % 5 == 0) {
            add_points($pdo, $user_id, 20); // Bonus for every 5 days
        }
    }
    
    return $new_streak;
}

/**
 * Fetch top 10 users by points
 */
function get_leaderboard($pdo) {
    $stmt = $pdo->query("SELECT username, points, streak FROM users ORDER BY points DESC LIMIT 10");
    return $stmt->fetchAll();
}

/**
 * Get the current rank level based on points
 */
function get_user_level_info($points) {
    if ($points >= 1000) return ['name' => 'Financial Legend', 'min' => 1000, 'next' => null];
    if ($points >= 500) return ['name' => 'Pro Saver', 'min' => 500, 'next' => 1000];
    if ($points >= 300) return ['name' => 'Expert Saver', 'min' => 300, 'next' => 500];
    if ($points >= 100) return ['name' => 'Saver', 'min' => 100, 'next' => 300];
    return ['name' => 'Beginner', 'min' => 0, 'next' => 100];
}

/**
 * Generate a smart suggestion to help the user reach the next level
 */
function get_smart_suggestion($pdo, $user_id, $points) {
    $level = get_user_level_info($points);
    if (!$level['next']) return "🔥 You've reached the highest rank! Keep it up!";
    
    $needed = $level['next'] - $points;
    $expenses_needed = ceil($needed / 10);
    
    // Check top category
    $stmt = $pdo->prepare("SELECT category, SUM(amount) as cost FROM expenses WHERE user_id = ? GROUP BY category ORDER BY cost DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $top = $stmt->fetch();
    
    if ($top) {
        return "💰 You need $needed more points for the next rank. Try avoiding just ₹200 extra spending on **" . $top['category'] . "** to reach it faster!";
    }
    
    return "🚀 You're $needed points away from becoming a " . (get_user_level_info($level['next'])['name'] ?? 'next level') . "! Add $expenses_needed more expenses to level up!";
}

/**
 * Check if the user's spending today is lower than yesterday
 */
function check_daily_savings($pdo, $user_id) {
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    // Today's total
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE user_id = ? AND date = ?");
    $stmt->execute([$user_id, $today]);
    $spent_today = (float)($stmt->fetchColumn() ?: 0);

    // Yesterday's total
    $stmt->execute([$user_id, $yesterday]);
    $spent_yesterday = (float)($stmt->fetchColumn() ?: 0);

    if ($spent_yesterday > 0 && $spent_today < $spent_yesterday) {
        add_points($pdo, $user_id, 10);
        return "💰 Savings Bonus: +10 Points! (Spent less than yesterday)"; 
    }
    return false;
}

/**
 * Check if the user had no expenses yesterday
 */
function check_no_spend_yesterday($pdo, $user_id) {
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE user_id = ? AND date = ?");
    $stmt->execute([$user_id, $yesterday]);
    $count = (int)$stmt->fetchColumn();
    
    if ($count === 0) {
        add_points($pdo, $user_id, 10);
        return "🎉 First Expense Today! +10 Points for no spending yesterday.";
    }
    return false;
}

/**
 * Check if total income exceeds total expenses for current month
 */


/**
 * Sync points based on total lifetime financial balance
 */
function sync_points_with_balance($pdo, $user_id) {
    // 1. Calculate Balance
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM income WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $income = (float)($stmt->fetchColumn() ?: 0);
    
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $expenses = (float)($stmt->fetchColumn() ?: 0);
    
    $balance = $income - $expenses;
    $messages = [];
    
    if ($balance < 0) {
        // Penalty logic
        deduct_points($pdo, $user_id, 30);
        // Strong rule: Additional penalty if deeply negative
        if ($balance < -500) {
            deduct_points($pdo, $user_id, 20);
        }
        
        // Remove badge
        if (remove_badge($pdo, $user_id, 'Smart Saver')) {
            $messages[] = "⚠️ Badge Revoked: Smart Saver (Due to negative balance)";
        }
        $messages[] = "⚠️ Penalty: -30 Points (Financial balance is negative!)";
    } elseif ($balance > 0) {
        // Reward logic
        add_points($pdo, $user_id, 20);
        $messages[] = "💵 Balance Reward: +20 Points!";
    }
    
    return [
        'balance' => $balance,
        'messages' => $messages,
        'is_negative' => ($balance < 0)
    ];
}
?>
