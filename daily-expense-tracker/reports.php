<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

require_login();

$user_id = $_SESSION['user_id'];

// Check if export is requested
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    $filename = "transactions_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Type', 'Category', 'Description/Note', 'Amount (₹)', 'Date']);

    // Fetch all records for export
    $stmt = $pdo->prepare("
        (SELECT 'Income' as type, NULL as category, description as note, amount, date FROM income WHERE user_id = ?)
        UNION ALL
        (SELECT 'Expense' as type, category, note, amount, date FROM expenses WHERE user_id = ?)
        ORDER BY date DESC
    ");
    $stmt->execute([$user_id, $user_id]);
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, [$row['type'], $row['category'] ?? '-', $row['note'] ?? '-', $row['amount'], $row['date']]);
    }
    fclose($output);
    exit;
}

require_once 'includes/header.php';

// 1. Fetch monthly summary for the table (actual recorded months only)
$stmt = $pdo->prepare("
    SELECT 
        MONTHNAME(date) as month, 
        SUM(CASE WHEN type = 'Income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'Expense' THEN amount ELSE 0 END) as expense
    FROM (
        SELECT 'Income' as type, amount, date FROM income WHERE user_id = ? AND YEAR(date) = YEAR(CURRENT_DATE)
        UNION ALL
        SELECT 'Expense' as type, amount, date FROM expenses WHERE user_id = ? AND YEAR(date) = YEAR(CURRENT_DATE)
    ) as t
    GROUP BY MONTH(date)
    ORDER BY MONTH(date)
");
$stmt->execute([$user_id, $user_id]);
$monthly_stats = $stmt->fetchAll();

// 2. Prepare 12-month data for the Line Chart (mapping months 1-12)
$income_data = array_fill(1, 12, 0);
$expense_data = array_fill(1, 12, 0);

$chart_stmt = $pdo->prepare("
    SELECT MONTH(date) as m, SUM(amount) as total FROM income 
    WHERE user_id = ? AND YEAR(date) = YEAR(CURRENT_DATE) GROUP BY MONTH(date)
");
$chart_stmt->execute([$user_id]);
while($row = $chart_stmt->fetch()) { $income_data[$row['m']] = (float)$row['total']; }

$chart_stmt = $pdo->prepare("
    SELECT MONTH(date) as m, SUM(amount) as total FROM expenses 
    WHERE user_id = ? AND YEAR(date) = YEAR(CURRENT_DATE) GROUP BY MONTH(date)
");
$chart_stmt->execute([$user_id]);
while($row = $chart_stmt->fetch()) { $expense_data[$row['m']] = (float)$row['total']; }

// Static month labels
$month_labels = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];

// Category Analysis
$stmt = $pdo->prepare("SELECT category, SUM(amount) as total FROM expenses WHERE user_id = ? GROUP BY category");
$stmt->execute([$user_id]);
$category_stats = $stmt->fetchAll();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <h2 style="font-size: 2.2rem; font-weight: 700; letter-spacing: -1px;">Financial Reports</h2>
    <a href="reports.php?export=csv" class="btn btn-primary" style="width: auto; padding: 12px 25px; border-radius: 12px; font-weight: 600;">Export to CSV</a>
</div>

<!-- Top Section: 2 Column Grid -->
<div class="stats-grid dashboard-bottom-grid" style="align-items: stretch; gap: 30px;">
    <!-- 1. Monthly Summary -->
    <div class="glass-card table-card" style="height: 100%;">
        <div class="table-card-header">
            <h3>Monthly Summary</h3>
        </div>
        <div class="table-responsive">
            <table class="premium-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Income</th>
                        <th>Expense</th>
                        <th>Savings</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monthly_stats as $stat): ?>
                    <tr>
                        <td><span style="font-weight: 600;"><?php echo $stat['month']; ?></span></td>
                        <td><span class="amount-modern amount-income">₹<?php echo number_format($stat['income']); ?></span></td>
                        <td><span class="amount-modern amount-expense">₹<?php echo number_format($stat['expense']); ?></span></td>
                        <td>
                            <?php $sav = $stat['income'] - $stat['expense']; ?>
                            <span class="amount-modern" style="color: <?php echo $sav >= 0 ? '#00d084' : '#ff4d4d'; ?>;">
                                ₹<?php echo number_format($sav); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($monthly_stats)): ?>
                    <tr><td colspan="4" style="text-align:center; padding: 40px; opacity: 0.5;">No data recorded this year.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. Category Analysis -->
    <div class="glass-card table-card" style="height: 100%;">
        <div class="table-card-header">
            <h3>Category Analysis</h3>
        </div>
        <div class="table-responsive">
            <table class="premium-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th style="text-align: right;">Total Spent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($category_stats as $stat): ?>
                    <tr>
                        <td>
                            <span class="badge-modern badge-category" style="padding: 8px 15px;">
                                <?php echo $stat['category']; ?>
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <span class="amount-modern amount-expense">₹<?php echo number_format($stat['total']); ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($category_stats)): ?>
                    <tr><td colspan="2" style="text-align:center; padding: 40px; opacity: 0.5;">No expenses tracked.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bottom Section: Full Width Trend -->
<div class="glass-card table-card" style="margin-top: 30px; padding: 40px;">
    <div class="table-card-header">
        <h3>Financial Trend (Monthly)</h3>
    </div>
    <div style="height: 400px; width: 100%; margin-top: 20px;">
        <canvas id="yearlyChart"></canvas>
    </div>
</div>


<script>
const ctx = document.getElementById('yearlyChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($month_labels); ?>,
        datasets: [
            {
                label: 'Income',
                data: <?php echo json_encode(array_values($income_data)); ?>,
                borderColor: '#4CAF50',
                backgroundColor: 'rgba(76,175,80,0.1)',
                borderWidth: 3,
                tension: 0.4,
                pointRadius: 5,
                pointBackgroundColor: '#4CAF50',
                fill: true
            },
            {
                label: 'Expense',
                data: <?php echo json_encode(array_values($expense_data)); ?>,
                borderColor: '#ff4d4d',
                backgroundColor: 'rgba(255,77,77,0.1)',
                borderWidth: 3,
                tension: 0.4,
                pointRadius: 5,
                pointBackgroundColor: '#ff4d4d',
                fill: true
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { labels: { color: 'white', font: { family: 'Outfit', size: 14 } } },
            tooltip: { mode: 'index', intersect: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(255,255,255,0.05)' },
                ticks: { color: 'white', callback: function(value) { return '₹' + value.toLocaleString(); } }
            },
            x: {
                grid: { display: false },
                ticks: { color: 'white' }
            }
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>