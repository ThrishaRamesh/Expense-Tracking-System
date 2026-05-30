<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/header.php';

require_login();

$user_id = $_SESSION['user_id'];
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Handle Delete
$success_msg = '';
$error_msg = '';
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$id, $user_id])) {
        $success_msg = "Expense record deleted successfully!";
    } else {
        $error_msg = "Failed to delete record.";
    }
}

// Build filters
$where = "user_id = ?";
$params = [$user_id];

if ($from_date && $to_date) {
    $where .= " AND date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
}

if ($category_filter) {
    $where .= " AND category = ?";
    $params[] = $category_filter;
}

// 1. Get total expenses for selected range
$total_query = "SELECT SUM(amount) as total FROM expenses WHERE $where";
$stmt = $pdo->prepare($total_query);
$stmt->execute($params);
$range_total = $stmt->fetch()['total'] ?? 0;

// 2. Fetch all expense records for the selected period
$query = "SELECT * FROM expenses WHERE $where ORDER BY date DESC, created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$all_expenses = $stmt->fetchAll();

// Grouping logic in PHP for efficient display
$grouped_expenses = [];
foreach ($all_expenses as $expense) {
    $date = $expense['date'];
    if (!isset($grouped_expenses[$date])) {
        $grouped_expenses[$date] = [
            'total' => 0,
            'entries' => []
        ];
    }
    $grouped_expenses[$date]['total'] += $expense['amount'];
    $grouped_expenses[$date]['entries'][] = $expense;
}
?>

<div class="expense-history-container animate-fadeIn">
    <div class="glass-card" style="padding: 30px; margin-bottom: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
            <div>
                <h2 style="margin: 0;">Expense History</h2>
                <p class="subtitle" style="margin: 5px 0 0 0;">View and manage your spending</p>
            </div>
            
            <!-- Date & Category Filter Form -->
            <form action="expense_history.php" method="GET" style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 0.8rem; opacity: 0.8;">From Date</label>
                    <input type="date" name="from_date" value="<?php echo $from_date; ?>" style="padding: 8px; width: 160px;">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 0.8rem; opacity: 0.8;">To Date</label>
                    <input type="date" name="to_date" value="<?php echo $to_date; ?>" style="padding: 8px; width: 160px;">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 0.8rem; opacity: 0.8;">Category</label>
                    <select name="category" style="padding: 8px; width: 140px; border-radius: 10px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.1); color: white;">
                        <option value="">All Categories</option>
                        <?php 
                        $categories = get_categories($pdo, 'expense');
                        foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $category_filter == $cat ? 'selected' : ''; ?>>
                                <?php echo $cat; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width: auto; padding: 10px 20px;">Filter</button>
                <?php if ($from_date || $to_date || $category_filter): ?>
                    <a href="expense_history.php" class="btn" style="width: auto; padding: 10px 20px; background: rgba(255,255,255,0.1); color: white; text-decoration: none; border: 1px solid var(--glass-border);">Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if ($success_msg): ?>
        <div class="alert alert-success animate-fadeIn"><?php echo $success_msg; ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-error animate-fadeIn"><?php echo $error_msg; ?></div>
    <?php endif; ?>

    <!-- Summary Total Card -->
    <div class="glass-card stat-card animate-scaleIn" style="margin-bottom: 30px; border-left: 5px solid var(--error-color);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <span class="stat-title">Total Expense <?php echo $category_filter ? "($category_filter)" : "(Selected Period)"; ?></span>
                <span class="stat-value" style="color: var(--error-color);">₹<?php echo number_format($range_total, 2); ?></span>
            </div>
            <?php if ($category_filter): ?>
                <div style="text-align: right; opacity: 0.8;">
                    <span style="font-size: 0.9rem; display: block;">Showing results for:</span>
                    <strong style="font-size: 1.2rem; color: var(--accent-color);"><?php echo $category_filter; ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Grouped Expense List -->
    <?php if (empty($grouped_expenses)): ?>
        <div class="glass-card animate-fadeIn" style="padding: 50px; text-align: center;">
            <p style="opacity: 0.6; font-size: 1.2rem;">No expenses found for the selected period.</p>
            <a href="add_expense.php" class="btn btn-primary" style="width: auto; margin-top: 20px; display: inline-block; text-decoration: none;">Add Your First Expense</a>
        </div>
    <?php else: ?>
        <div class="expense-list">
            <?php foreach ($grouped_expenses as $date => $data): ?>
                <div class="date-group glass-card animate-fadeIn" style="margin-bottom: 25px; overflow: hidden;">
                    <div class="date-header" style="background: rgba(255,255,255,0.05); padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--glass-border);">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <span style="font-size: 1.1rem; font-weight: 600;"><?php echo date('d M Y', strtotime($date)); ?></span>
                            <?php if ($data['total'] > 1000): ?>
                                <span class="badge" style="background: rgba(255, 77, 77, 0.2); color: #ff4d4d; font-size: 0.7rem;">High Spending Day ⚠️</span>
                            <?php endif; ?>
                        </div>
                        <div style="text-align: right;">
                            <span style="display: block; font-size: 0.8rem; opacity: 0.7; text-transform: uppercase;">Daily Total</span>
                            <span style="font-size: 1.3rem; font-weight: 600; color: var(--error-color);">₹<?php echo number_format($data['total'], 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="entries-list" style="padding: 10px 0;">
                        <?php foreach ($data['entries'] as $entry): ?>
                            <div class="expense-item" style="display: flex; justify-content: space-between; align-items: center; padding: 15px 25px;">
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span style="font-weight: 500;"><?php echo htmlspecialchars($entry['note'] ?: 'No description'); ?></span>
                                        <span class="badge" style="background: rgba(255,255,255,0.1); font-size: 0.7rem; border: 1px solid var(--glass-border);"><?php echo $entry['category']; ?></span>
                                    </div>
                                    <span style="font-size: 0.8rem; opacity: 0.5;"><?php echo date('h:i A', strtotime($entry['created_at'])); ?></span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 20px;">
                                    <span style="font-size: 1.1rem; font-weight: 600; color: #ffeb3b;">₹<?php echo number_format($entry['amount'], 2); ?></span>
                                    <div class="actions" style="display: flex; gap: 10px;">
                                        <a href="edit_expense.php?id=<?php echo $entry['id']; ?>" class="action-btn edit" title="Edit">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </a>
                                        <a href="expense_history.php?delete_id=<?php echo $entry['id']; ?>&from_date=<?php echo $from_date; ?>&to_date=<?php echo $to_date; ?>" 
                                           class="action-btn delete" title="Delete" 
                                           onclick="return confirm('Are you sure you want to delete this expense record?')">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.expense-item {
    border-left: 3px solid transparent;
    transition: all 0.3s ease;
}
.expense-item:hover {
    border-left: 3px solid var(--error-color);
    background: rgba(255, 255, 255, 0.03);
}
@media (max-width: 600px) {
    .date-header { flex-direction: column; align-items: flex-start !important; gap: 10px; }
    .date-header div:last-child { text-align: left !important; }
    .expense-item { flex-direction: column; align-items: flex-start !important; gap: 10px; }
    .expense-item div:last-child { width: 100%; justify-content: space-between; }
}
</style>

<?php require_once 'includes/footer.php'; ?>
