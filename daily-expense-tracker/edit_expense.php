<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/header.php';

require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if (!isset($_GET['id'])) {
    header("Location: manage_expense.php");
    exit;
}

$id = $_GET['id'];

// Fetch existing data
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$expense = $stmt->fetch();

if (!$expense) {
    header("Location: manage_expense.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = sanitize_input($_POST['amount']);
    $category = sanitize_input($_POST['category']);
    $date = sanitize_input($_POST['date']);
    $note = sanitize_input($_POST['note']);
    $csrf_token = $_POST['csrf_token'];

    if (!verify_csrf_token($csrf_token)) {
        $error = "CSRF token validation failed.";
    } elseif (empty($amount) || empty($category) || empty($date)) {
        $error = "All mandatory fields (*) are required.";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = "Please enter a valid amount.";
    } else {
        $stmt = $pdo->prepare("UPDATE expenses SET amount = ?, category = ?, date = ?, note = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$amount, $category, $date, $note, $id, $user_id])) {
            $success = "Expense updated successfully! <a href='manage_expense.php' style='color: white;'>View History</a>";
        } else {
            $error = "Failed to update expense.";
        }
    }
}

$csrf_token = generate_csrf_token();
?>

<div class="glass-card" style="max-width: 600px; margin: 0 auto; padding: 40px;">
    <h2>Edit Expense</h2>
    <p class="subtitle">Modify your transaction details</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form action="edit_expense.php?id=<?php echo $id; ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        
        <div class="form-group">
            <label>Amount (₹) *</label>
            <input type="number" step="0.01" name="amount" required value="<?php echo $expense['amount']; ?>">
        </div>

        <div class="form-group">
            <label>Category *</label>
            <select name="category" required>
                <?php 
                $categories = get_categories($pdo, 'expense');
                foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo $expense['category'] == $cat ? 'selected' : ''; ?>>
                        <?php echo $cat; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Date *</label>
            <input type="date" name="date" required value="<?php echo $expense['date']; ?>">
        </div>
        
        <div class="form-group">
            <label>Note (Optional)</label>
            <textarea name="note" rows="3"><?php echo htmlspecialchars($expense['note']); ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">Update Expense</button>
        <br><br>
        <a href="manage_expense.php" style="color: var(--text-secondary); text-decoration: none; display: block; text-align: center;">Cancel</a>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
