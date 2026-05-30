<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/gamification.php';
require_once 'includes/header.php';

require_login();

$user_id = $_SESSION['user_id'];

// Check for achievements and update streak
$achievement_messages = check_achievements($pdo, $user_id);
// Update and fetch streak
$new_streak = update_streak($pdo, $user_id);

// Sync/Fetch balance
$sync_result = sync_points_with_balance($pdo, $user_id);
$balance = $sync_result['balance'];
$is_negative = $sync_result['is_negative'];

// Fetch updated profile
$stmt = $pdo->prepare("SELECT points, badges, username, streak FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$points = (int)($user['points'] ?? 0);
$streak = (int)($user['streak'] ?? 0);
$user_badges = array_filter(explode(',', $user['badges'] ?? ''));

// Milestones & Levels
$level_info = get_user_level_info($points);
$milestone = $level_info['next'] ?? $level_info['min'];
$progress = $level_info['next'] ? min((($points - $level_info['min']) / ($level_info['next'] - $level_info['min'])) * 100, 100) : 100;

// All Possible Badges
$all_badges = [
    'No Spend Day' => ['icon' => '🌙', 'desc' => 'Had 0 expenses yesterday.'],
    'Budget Master' => ['icon' => '🛡️', 'desc' => 'Stayed under budget for 7 days.'],
    'Smart Saver' => ['icon' => '💡', 'desc' => 'Saved more than last week!'],
    'Consistency King' => ['icon' => '👑', 'desc' => 'Maintained a 7-day streak!'],
    'Big Earner' => ['icon' => '💰', 'desc' => 'Earned over ₹10,000 in one go!'],
    'Penny Pincher' => ['icon' => '🪙', 'desc' => 'Recorded an expense under ₹50.'],
    'Wealth Builder' => ['icon' => '🏛️', 'desc' => 'Reached a balance of ₹50,000!']
];


// Smart Suggestion
$suggestion = get_smart_suggestion($pdo, $user_id, $points);
?>

<div class="stats-grid">
    <!-- Point Card with Count-Up -->
    <div class="glass-card stat-card shadow-lg" style="text-align: center; padding: 40px; position: relative; overflow: hidden; border: 2px solid <?php echo $is_negative ? '#ff4d4d' : 'var(--glass-border)'; ?>;">
        <div style="position: absolute; top: -20px; right: -20px; font-size: 8rem; opacity: 0.05;">🏆</div>
        
        <div style="margin-bottom: 20px;">
            <span class="stat-title">Financial Health: </span>
            <span style="font-weight: 800; color: <?php echo $is_negative ? '#ff4d4d' : '#00d084'; ?>;">
                <?php echo $is_negative ? '⚠️ CRITICAL (OVERSPENT)' : '✅ HEALTHY'; ?>
            </span>
            <div style="font-size: 1.2rem; margin-top: 5px;">
                Balance: <strong>₹<?php echo number_format($balance, 2); ?></strong>
            </div>
        </div>

        <span class="stat-title">Current Rank</span>
        <h2 style="color: <?php echo $is_negative ? '#ff4d4d' : 'var(--accent-color)'; ?>; margin-top: 10px;"><?php echo $level_info['name']; ?></h2>
        
        <div style="margin: 20px 0;">
            <span id="points-display" class="stat-value" style="font-size: 5rem; font-weight: 800; background: <?php echo $is_negative ? 'linear-gradient(45deg, #ff4d4d, #f44336)' : 'var(--secondary-gradient)'; ?>; -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                0
            </span>
            <span style="font-size: 1.5rem; color: var(--text-secondary); margin-left: 5px;">pts</span>
        </div>

        <div class="streak-badge" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 20px; border-radius: 30px; background: rgba(255, 126, 95, 0.1); border: 1px solid rgba(255, 126, 95, 0.3);">
            <span style="font-size: 1.2rem;">🔥</span>
            <span style="font-weight: 700; color: #ff7e5f;"><?php echo $streak; ?> Day Streak</span>
        </div>
    </div>

    <!-- Badge Gallery -->
    <div class="glass-card" style="padding: 30px;">
        <h3 style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <span>Achievements</span>
            <span style="font-size: 0.8rem; background: rgba(255,255,255,0.1); padding: 4px 12px; border-radius: 20px;">
                <?php echo count($user_badges); ?> / <?php echo count($all_badges); ?>
            </span>
        </h3>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 15px;">
            <?php foreach ($all_badges as $name => $info): ?>
                <?php $is_unlocked = in_array($name, $user_badges); ?>
                <div class="badge-item <?php echo $is_unlocked ? 'unlocked' : 'locked'; ?>" 
                     title="<?php echo $info['desc']; ?>"
                     style="text-align: center; padding: 20px; border-radius: 20px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
                    <div class="badge-icon" style="font-size: 3rem; margin-bottom: 10px; filter: <?php echo $is_unlocked ? 'none' : 'grayscale(1) opacity(0.3)'; ?>;">
                        <?php echo $info['icon']; ?>
                    </div>
                    <div style="font-size: 0.85rem; font-weight: 600; color: <?php echo $is_unlocked ? 'white' : 'var(--text-secondary)'; ?>;">
                        <?php echo $name; ?>
                        <?php if (!$is_unlocked): ?> <br><span style="font-size: 0.7rem; opacity: 0.6;">🔒 Locked</span> <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Progress & Suggestion -->
<div class="glass-card" style="padding: 40px; margin-top: 30px;">
    <div style="display: flex; flex-direction: column; gap: 20px;">
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin: 0;">Next Milestone</h3>
                <span class="badge" style="background: rgba(255,255,255,0.1); color: var(--accent-color);">
                    <?php echo $points; ?> / <?php echo $milestone; ?> pts
                </span>
            </div>
            
            <div class="progress-wrapper" style="width: 100%; height: 16px; background: rgba(0,0,0,0.2); border-radius: 20px; overflow: hidden; padding: 3px;">
                <div id="progress-bar" style="width: 0%; height: 100%; background: var(--accent-color); border-radius: 20px; transition: width 1.5s cubic-bezier(0.1, 0, 0, 1);">
                </div>
            </div>
        </div>

        <div style="background: rgba(0, 208, 132, 0.05); border-left: 4px solid var(--accent-color); padding: 20px; border-radius: 0 15px 15px 0;">
            <p style="margin: 0; font-size: 0.95rem; line-height: 1.6;">
                <strong>Smart Suggestion:</strong><br>
                <?php echo $suggestion; ?>
            </p>
        </div>
    </div>
</div>

<!-- Toast Container for Achievements -->
<div id="toast-container" style="position: fixed; top: 100px; right: 30px; z-index: 1000; display: flex; flex-direction: column; gap: 15px;">
</div>

<style>
.badge-item.unlocked:hover {
    transform: scale(1.1) rotate(5deg);
    background: rgba(255,255,255,0.1);
    box-shadow: 0 0 20px var(--accent-color);
}

.badge-item.locked {
    cursor: help;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

@keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(100%); opacity: 0; }
}

.toast {
    background: var(--glass-bg);
    backdrop-filter: blur(15px);
    border: 1px solid var(--success-color);
    padding: 15px 25px;
    border-radius: 12px;
    color: white;
    box-shadow: 0 10px 40px rgba(0,0,0,0.4);
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.5s ease forwards;
}

.toast.fade-out {
    animation: slideOut 0.5s ease forwards;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Points Count-Up Animation
    const targetPoints = <?php echo $points; ?>;
    const pointsDisplay = document.getElementById('points-display');
    let currentCount = 0;
    const duration = 1500;
    const increment = targetPoints / (duration / 16);

    const animatePoints = () => {
        if (currentCount < targetPoints) {
            currentCount += increment;
            pointsDisplay.innerText = Math.floor(currentCount);
            requestAnimationFrame(animatePoints);
        } else {
            pointsDisplay.innerText = targetPoints;
        }
    };
    
    if (targetPoints > 0) animatePoints();
    else pointsDisplay.innerText = '0';

    // 2. Progress Bar Animation
    setTimeout(() => {
        document.getElementById('progress-bar').style.width = '<?php echo $progress; ?>%';
    }, 300);

    // 3. Toast Notifications for PHP achievement messages
    const toastContainer = document.getElementById('toast-container');
    const messages = <?php echo json_encode($achievement_messages); ?>;

    function showToast(msg) {
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.innerHTML = `<span>🎉</span> <span>${msg}</span>`;
        toastContainer.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('fade-out');
            setTimeout(() => toast.remove(), 500);
        }, 4000);
    }

    messages.forEach(msg => {
        setTimeout(() => showToast(msg), 500);
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
