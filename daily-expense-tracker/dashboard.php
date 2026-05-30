<?php
require_once 'includes/db.php';
require_once 'includes/auth.php'; // Ensure require_login is available

require_login();
$user_id = $_SESSION['user_id'];

// 0. Ensure budget_limit column exists (Self-healing migration)
try {
    $pdo->query("SELECT budget_limit FROM users LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE users ADD COLUMN budget_limit DECIMAL(10,2) DEFAULT 0.00");
}

// Handle Budget Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_budget'])) {
    $new_budget = filter_var($_POST['budget_limit'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $stmt = $pdo->prepare("UPDATE users SET budget_limit = ? WHERE id = ?");
    $stmt->execute([$new_budget, $user_id]);
    header("Location: dashboard.php?budget_updated=1");
    exit();
}

require_once 'includes/header.php';

// 1. Get total income
$stmt = $pdo->prepare("SELECT SUM(amount) as total_income FROM income WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_income = (float)($stmt->fetch()['total_income'] ?? 0);

// 2. Get total expense
$stmt = $pdo->prepare("SELECT SUM(amount) as total_expense FROM expenses WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_expense = (float)($stmt->fetch()['total_expense'] ?? 0);

// 2b. Get Current Month Expense for Budgeting
$current_month = date('Y-m');
$stmt = $pdo->prepare("SELECT SUM(amount) as monthly_expense FROM expenses WHERE user_id = ? AND date LIKE ?");
$stmt->execute([$user_id, "$current_month%"]);
$monthly_expense = (float)($stmt->fetch()['monthly_expense'] ?? 0);

// 2c. Get User's Budget Limit
$stmt = $pdo->prepare("SELECT budget_limit FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$budget_limit = (float)($stmt->fetch()['budget_limit'] ?? 0);

$balance = $total_income - $total_expense;

// 3. Get Top Expense Category (Smart Insight)
$stmt = $pdo->prepare("SELECT category, SUM(amount) as cost FROM expenses WHERE user_id = ? GROUP BY category ORDER BY cost DESC LIMIT 1");
$stmt->execute([$user_id]);
$top_cat = $stmt->fetch();

// 4. Calculate Financial Health Metrics
$savings_rate = $total_income > 0 ? (($total_income - $total_expense) / $total_income) * 100 : 0;
$health_status = 'Safe';
if ($total_expense > $total_income) {
    $health_status = 'Warning';
} elseif ($savings_rate < 10) {
    $health_status = 'Caution';
}

// Recent transactions logic
$stmt = $pdo->prepare("
    (SELECT 'Income' as type, amount, description as note, date, NULL as category FROM income WHERE user_id = ?)
    UNION ALL
    (SELECT 'Expense' as type, amount, note, date, category FROM expenses WHERE user_id = ?)
    ORDER BY date DESC LIMIT 5
");
$stmt->execute([$user_id, $user_id]);
$recent_transactions = $stmt->fetchAll();
?>

<div class="dashboard-header animate-fadeIn">
    <h1>Finance Dashboard</h1>
    <p class="subtitle">Welcome back, <?php echo $_SESSION['username']; ?>! Here's your financial summary.</p>
</div>

<!-- 3 Main Metric Cards -->
<div class="stats-grid">
    <div class="glass-card stat-card">
        <span class="stat-title">Total Income</span>
        <span class="stat-value count-up" style="color: var(--success-color);" data-target="<?php echo $total_income; ?>">0</span>
        <div style="font-size: 0.8rem; opacity: 0.6; margin-top: 10px;">Lifetime Earnings</div>
    </div>
    
    <div class="glass-card stat-card">
        <span class="stat-title">Total Expense</span>
        <span class="stat-value count-up" style="color: var(--error-color);" data-target="<?php echo $total_expense; ?>">0</span>
        <div style="font-size: 0.8rem; opacity: 0.6; margin-top: 10px;">Lifetime Spending</div>
    </div>

    <div class="glass-card stat-card" style="background: rgba(255, 215, 0, 0.1); border-color: rgba(255, 215, 0, 0.2);">
        <span class="stat-title" style="color: var(--accent-color);">Net Savings</span>
        <span class="stat-value count-up" style="color: var(--accent-color);" data-target="<?php echo $balance; ?>">0</span>
        <div style="font-size: 0.8rem; opacity: 0.6; margin-top: 10px;">Current Balance</div>
    </div>
</div>

<!-- Action Hub -->
<div class="action-hub animate-fadeIn" style="animation-delay: 0.2s;">
    <a href="add_income.php" class="btn-action btn-income">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Add Income
    </a>
    <a href="add_expense.php" class="btn-action btn-expense">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Add Expense
    </a>
</div>

<div class="stats-grid dashboard-bottom-grid animate-fadeIn" style="margin-top: 20px; animation-delay: 0.4s;">
    <!-- Recent Transactions Table -->
    <div class="glass-card table-card">
        <div class="table-card-header">
            <h3>Recent Transactions</h3>
            <a href="expense_history.php" class="view-all-link">View All Activity →</a>
        </div>
        
        <div class="table-responsive">
            <table class="premium-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_transactions as $tx): ?>
                    <?php 
                        $is_income = ($tx['type'] === 'Income');
                        $badge_class = $is_income ? 'badge-income' : 'badge-expense';
                        $amount_class = $is_income ? 'amount-income' : 'amount-expense';
                        $type_icon = $is_income ? '↙️' : '↗️';
                    ?>
                    <tr>
                        <td>
                            <span class="badge-modern <?php echo $badge_class; ?>">
                                <?php echo $type_icon . ' ' . $tx['type']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($tx['category']): ?>
                                <span class="badge-modern badge-category">
                                    <?php echo $tx['category']; ?>
                                </span>
                            <?php else: ?>
                                <span style="opacity: 0.3;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="amount-modern <?php echo $amount_class; ?>">
                                <?php echo ($is_income ? '+' : '-') . ' ₹' . number_format($tx['amount']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="date-text">
                                <?php echo date('d M, Y', strtotime($tx['date'])); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recent_transactions)): ?>
                    <tr><td colspan="4" style="text-align:center; padding: 60px; opacity: 0.5;">No transactions found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>



    <!-- Smart Insights Panel -->
    <div class="glass-card" style="padding: 30px; display: flex; flex-direction: column; gap: 20px;">
        <h3 style="margin: 0; display: flex; align-items: center; gap: 10px; font-size: 1.2rem;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--accent-color);"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            Financial Health
        </h3>

        <!-- Overall Status -->
        <div style="padding: 25px; border-radius: 20px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.03); text-align: center;">
            <?php if ($health_status == 'Safe'): ?>
                <div style="color: var(--success-color); font-size: 1.6rem; font-weight: 700;">Healthy ✅</div>
                <p style="font-size: 0.85rem; opacity: 0.7; margin-top: 8px;">Efficiency: <?php echo number_format($savings_rate, 0); ?>% Saved</p>
            <?php elseif ($health_status == 'Caution'): ?>
                <div style="color: #ffb93b; font-size: 1.6rem; font-weight: 700;">Caution ⚠️</div>
                <p style="font-size: 0.85rem; opacity: 0.7; margin-top: 8px;">Low Savings (<?php echo number_format($savings_rate, 0); ?>%)</p>
            <?php else: ?>
                <div style="color: var(--error-color); font-size: 1.6rem; font-weight: 700;">Overspent 🚨</div>
                <p style="font-size: 0.85rem; opacity: 0.7; margin-top: 8px;">Expenses exceed Income</p>
            <?php endif; ?>
        </div>

        <!-- Top Spend -->
        <div style="padding: 20px; border-radius: 20px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.03);">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; opacity: 0.5; margin-bottom: 12px;">Biggest Money Drain</div>
            <?php if ($top_cat): ?>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-weight: 600; font-size: 1.1rem;"><?php echo $top_cat['category']; ?></span>
                    <span style="color: var(--error-color); font-weight: 700;">₹<?php echo number_format($top_cat['cost']); ?></span>
                </div>
                <div style="height: 6px; width: 100%; background: rgba(255,255,255,0.1); border-radius: 10px; margin-top: 12px; overflow: hidden;">
                    <div style="width: <?php echo min(100, ($top_cat['cost'] / ($total_expense ?: 1)) * 100); ?>%; height: 100%; background: var(--error-color);"></div>
                </div>
            <?php else: ?>
                <p style="opacity: 0.5; font-size: 0.9rem;">Start tracking to see insights.</p>
            <?php endif; ?>
        </div>

        <!-- Budget Settings -->
        <div style="padding: 20px; border-radius: 20px; border: 1px solid rgba(255, 215, 0, 0.2); background: rgba(255, 215, 0, 0.03);">
            <h4 style="margin: 0 0 15px 0; font-size: 0.9rem; color: var(--accent-color); display: flex; align-items: center; gap: 8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                Monthly Budget
            </h4>
            
            <form action="dashboard.php" method="POST" style="display: flex; gap: 10px;">
                <input type="number" name="budget_limit" step="0.01" class="form-control-modern" 
                       style="padding: 8px 12px; font-size: 0.9rem; height: 38px; background: rgba(0,0,0,0.2) !important;" 
                       placeholder="Set Limit" value="<?php echo $budget_limit; ?>">
                <button type="submit" name="update_budget" class="btn-primary" 
                        style="padding: 0 15px; border-radius: 8px; font-size: 0.8rem; white-space: nowrap; width: auto; margin: 0;">
                    Update
                </button>
            </form>

            <?php if ($budget_limit > 0): ?>
                <?php 
                    $percent = min(100, ($monthly_expense / $budget_limit) * 100);
                    $bar_color = $percent > 90 ? 'var(--error-color)' : ($percent > 70 ? '#ffb93b' : 'var(--success-color)');
                ?>
                <div style="margin-top: 15px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.75rem; margin-bottom: 5px;">
                        <span style="opacity: 0.7;">Used: ₹<?php echo number_format($monthly_expense); ?></span>
                        <span style="font-weight: 700; color: <?php echo $bar_color; ?>;"><?php echo round($percent); ?>%</span>
                    </div>
                    <div style="height: 6px; width: 100%; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden;">
                        <div style="width: <?php echo $percent; ?>%; height: 100%; background: <?php echo $bar_color; ?>; transition: width 0.5s ease;"></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div style="margin-top: auto; padding: 15px; border-radius: 15px; background: rgba(255, 215, 0, 0.05); border: 1px dashed rgba(255, 215, 0, 0.2); text-align: center;">
            <p style="font-size: 0.8rem; font-style: italic; opacity: 0.8; color: var(--accent-color); margin: 0;">
                "A penny saved is a penny earned."
            </p>
        </div>
    </div>
</div>

<script>
// Number Count-Up Animation
function animateValue(obj, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        const value = Math.floor(progress * (end - start) + start);
        obj.innerHTML = "₹" + value.toLocaleString();
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

document.addEventListener('DOMContentLoaded', () => {
    const counters = document.querySelectorAll('.count-up');
    counters.forEach(counter => {
        const target = parseFloat(counter.getAttribute('data-target'));
        animateValue(counter, 0, target, 1500);
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>