<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/gamification.php';
require_once 'includes/header.php';

require_login();

$leaderboard = get_leaderboard($pdo);
$user_id = $_SESSION['user_id'];
?>

<div class="glass-card table-card" style="max-width: 1000px; margin: 0 auto; position: relative;">
    <div style="position: absolute; top: -10px; left: -10px; font-size: 10rem; opacity: 0.03; font-weight: 800; pointer-events: none;">TOP</div>
    
    <div class="table-card-header" style="position: relative; z-index: 2;">
        <div>
            <h2 style="font-size: 2.5rem; margin: 0; letter-spacing: -1px;">Global Leaderboard</h2>
            <p class="subtitle" style="margin: 5px 0 0 0;">See how you rank against the smartest savers!</p>
        </div>
        <div style="text-align: right;">
            <span class="badge-modern" style="background: var(--accent-color); color: #000; padding: 10px 20px; font-size: 0.9rem; border-radius: 30px;">
                🏆 Community Total: <?php echo count($leaderboard); ?> Active
            </span>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="premium-table">
            <thead>
                <tr>
                    <th style="width: 100px;">Rank</th>
                    <th>Smart Saver</th>
                    <th>Points</th>
                    <th>Activity Streak</th>
                </tr>
            </thead>
            <tbody>
                <?php $rank = 1; foreach ($leaderboard as $entry): ?>
                    <?php $is_me = ($entry['username'] == $_SESSION['username']); ?>
                    <tr class="<?php echo $is_me ? 'me-row' : ''; ?>">
                        <td style="font-size: 1.3rem; font-weight: 800; text-align: center;">
                            <?php if ($rank == 1): ?>🥇
                            <?php elseif ($rank == 2): ?>🥈
                            <?php elseif ($rank == 3): ?>🥉
                            <?php else: ?> <span style="opacity: 0.4; font-size: 1.1rem;"><?php echo $rank; ?></span> 
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <div style="width: 45px; height: 45px; border-radius: 12px; background: <?php echo $is_me ? 'var(--accent-color)' : 'rgba(255,255,255,0.05)'; ?>; display: flex; align-items: center; justify-content: center; font-weight: 800; color: <?php echo $is_me ? '#000' : 'white'; ?>; font-size: 1.2rem; border: 1px solid rgba(255,255,255,0.1);">
                                    <?php echo strtoupper(substr($entry['username'], 0, 1)); ?>
                                </div>
                                <div style="display: flex; flex-direction: column;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span style="font-weight: 700; font-size: 1.1rem; color: white;"><?php echo htmlspecialchars($entry['username']); ?></span>
                                        <?php if ($is_me): ?> 
                                            <span class="badge-modern" style="background: var(--accent-color); color: #000; padding: 2px 8px; font-size: 0.65rem;">YOU</span> 
                                        <?php endif; ?>
                                    </div>
                                    <span style="font-size: 0.75rem; opacity: 0.5;">Active Member</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="display: flex; flex-direction: column;">
                                <span class="amount-modern" style="color: var(--accent-color); font-size: 1.3rem;"><?php echo number_format($entry['points']); ?></span>
                                <span style="font-size: 0.7rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600;">EXP POINTS</span>
                            </div>
                        </td>
                        <td>
                            <div class="badge-modern" style="background: rgba(255, 126, 95, 0.1); border: 1px solid rgba(255, 126, 95, 0.2); color: #ff7e5f; padding: 8px 16px;">
                                <span style="font-size: 1.1rem;">🔥</span>
                                <span style="font-weight: 800;"><?php echo $entry['streak']; ?> DAYS</span>
                            </div>
                        </td>
                    </tr>
                <?php $rank++; endforeach; ?>
            </tbody>
        </table>
    </div>
</div>


<style>
.leaderboard-table tr {
    transition: all 0.3s ease;
    border-radius: 15px;
}

.leaderboard-table tbody tr:hover {
    background: rgba(255,255,255,0.05);
    transform: scale(1.01);
}

.me-row {
    background: rgba(0, 208, 132, 0.05) !important;
    position: relative;
    z-index: 1;
}

.me-row:after {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    box-shadow: inset 0 0 15px rgba(0, 208, 132, 0.1);
    pointer-events: none;
    border-radius: 15px;
}

@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}
</style>

<?php require_once 'includes/footer.php'; ?>
