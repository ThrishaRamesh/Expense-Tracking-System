<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/header.php';

require_login();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if (!isset($_GET['id'])) {
    header("Location: manage_income.php");
    exit;
}

$id = $_GET['id'];

// Fetch existing data
$stmt = $pdo->prepare("SELECT * FROM income WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$income = $stmt->fetch();

if (!$income) {
    header("Location: manage_income.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = sanitize_input($_POST['amount']);
    $category = sanitize_input($_POST['category']);
    $description = sanitize_input($_POST['description']);
    $date = sanitize_input($_POST['date']);
    $csrf_token = $_POST['csrf_token'];

    if (!verify_csrf_token($csrf_token)) {
        $error = "CSRF token validation failed.";
    } elseif (empty($amount) || empty($date)) {
        $error = "Amount and Date are required.";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = "Please enter a valid amount.";
    } else {
        $stmt = $pdo->prepare("UPDATE income SET amount = ?, category = ?, description = ?, date = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$amount, $category, $description, $date, $id, $user_id])) {
            $success = "Income updated successfully! <a href='manage_income.php' style='color: white;'>View History</a>";
            // Refresh local data for display
            $income['amount'] = $amount;
            $income['category'] = $category;
            $income['description'] = $description;
            $income['date'] = $date;
        } else {
            $error = "Failed to update income.";
        }
    }
}

$csrf_token = generate_csrf_token();
?>

<div class="glass-card" style="max-width: 600px; margin: 0 auto; padding: 40px;">
    <h2>Edit Income</h2>
    <p class="subtitle">Modify your earnings detail</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form action="edit_income.php?id=<?php echo $id; ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        
        <div class="form-group">
            <label>Amount (₹)</label>
            <input type="number" step="0.01" name="amount" required value="<?php echo $income['amount']; ?>">
        </div>

        <div class="form-group">
            <label>Category</label>
            <select name="category" required>
                <?php 
                $categories = get_categories($pdo, 'income');
                foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo $income['category'] == $cat ? 'selected' : ''; ?>>
                        <?php echo $cat; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Date</label>
            <input type="date" name="date" required value="<?php echo $income['date']; ?>">
        </div>
        
        <div class="form-group">
            <label>Description (Optional)</label>
            <textarea name="description" rows="3"><?php echo htmlspecialchars($income['description']); ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">Update Income</button>
        <br><br>
        <a href="manage_income.php" style="color: var(--text-secondary); text-decoration: none; display: block; text-align: center;">Cancel</a>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
