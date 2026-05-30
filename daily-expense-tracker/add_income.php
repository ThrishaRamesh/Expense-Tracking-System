<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/header.php';

require_login();

$error = '';
$success = '';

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
        $stmt = $pdo->prepare("INSERT INTO income (user_id, amount, category, description, date) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$_SESSION['user_id'], $amount, $category, $description, $date])) {
            require_once 'includes/gamification.php';
            sync_points_with_balance($pdo, $_SESSION['user_id']);
            $success = "Income added successfully!";
        } else {
            $error = "Failed to add income. Please try again.";
        }
    }
}

$csrf_token = generate_csrf_token();
$v_amount = $_GET['amount'] ?? '';
$v_category = $_GET['category'] ?? '';
?>

<div class="full-screen-container animate-fadeIn">
    <div class="form-glass-card">
        <div class="form-header">
            <h1 style="font-size: 2.5rem; margin-bottom: 0.5rem;">Add Income</h1>
            <p class="subtitle">Record your earnings to keep your balance updated.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form action="add_income.php" method="POST" style="margin-top: 2rem;">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <!-- Amount -->
                <div class="form-group-modern">
                    <label>Amount (₹)</label>
                    <div class="input-with-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                        <input type="number" step="0.01" name="amount" required class="form-control-modern" placeholder="0.00" value="<?php echo htmlspecialchars($v_amount); ?>">
                    </div>
                </div>

                <!-- Category -->
                <div class="form-group-modern">
                    <label>Category</label>
                    <div class="input-with-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                        <select name="category" required class="form-control-modern" style="padding-left: 45px;">
                            <?php 
                            $categories = get_categories($pdo, 'income');
                            foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo ($v_category == $cat || ($v_category == '' && $cat == 'Others')) ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr; gap: 2rem; margin-top: 1rem;">
                <!-- Date -->
                <div class="form-group-modern">
                    <label>Date</label>
                    <div class="input-with-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        <input type="date" name="date" required class="form-control-modern" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <!-- Description -->
                <div class="form-group-modern">
                    <label>Description (Optional)</label>
                    <div class="input-with-icon" style="align-items: flex-start;">
                        <svg style="top: 15px;" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        <textarea name="description" rows="4" class="form-control-modern" placeholder="Where did this money come from?" style="padding-left: 45px;"></textarea>
                    </div>
                </div>
            </div>

            <div style="margin-top: 3rem; display: flex; gap: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="flex: 2; padding: 1.2rem; font-size: 1.2rem; border-radius: 15px;">
                    Confirm & Save Income
                </button>
                <a href="dashboard.php" class="btn" style="flex: 1; padding: 1.2rem; background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--glass-border); border-radius: 15px; text-decoration: none; text-align: center;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<?php if (isset($_GET['voice']) && $_GET['voice'] == 1 && !$success && !$error): ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('form');
        const submitBtn = form.querySelector('button[type="submit"]');
        let countdown = 3;
        
        const banner = document.createElement('div');
        banner.style.cssText = 'position:fixed; top:20px; left:50%; transform:translateX(-50%); background:var(--accent-color); color:#000; padding:15px 30px; border-radius:12px; font-weight:bold; z-index:9999; box-shadow:0 10px 25px rgba(0,0,0,0.2); display:flex; align-items:center; gap:15px;';
        banner.innerHTML = `<span>Voice Command Detected. Saving in <span id="voice-timer">${countdown}</span>s...</span><button id="cancel-voice" style="background:#000; color:#fff; border:none; padding:5px 12px; border-radius:6px; cursor:pointer; font-size:0.8rem;">Cancel</button>`;
        document.body.appendChild(banner);

        const timerInterval = setInterval(() => {
            countdown--;
            document.getElementById('voice-timer').innerText = countdown;
            if (countdown <= 0) {
                clearInterval(timerInterval);
                submitBtn.innerHTML = "Saving...";
                form.submit();
            }
        }, 1000);

        document.getElementById('cancel-voice').addEventListener('click', () => {
            clearInterval(timerInterval);
            banner.remove();
        });
    });
</script>
<?php endif; ?>