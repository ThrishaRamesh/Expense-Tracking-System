<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Session already started in auth.php, but ensure lang is set
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'english';
}

// Set JSON header
header('Content-Type: application/json');

// Ensure user is logged in
if (!is_logged_in()) {
    echo json_encode(['reply' => 'Please log in to chat with me.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$input_data = json_decode(file_get_contents('php://input'), true);
$raw_message = $input_data['message'] ?? ($_POST['message'] ?? '');
$message = mb_strtolower(trim($raw_message), 'UTF-8');

if (empty($message)) {
    echo json_encode(['reply' => 'I didn\'t catch that. Could you say something?']);
    exit;
}

// --- 1. Language Switching Detection ---
if (strpos($message, 'tamil') !== false || strpos($message, 'tanglish') !== false) {
    $_SESSION['lang'] = 'tamil';
    echo json_encode(['reply' => "Kandipa! Ippo naan Tamil-la pesuven. Neenga enna keka poringa? 😊"]);
    exit;
} elseif (strpos($message, 'english') !== false) {
    $_SESSION['lang'] = 'english';
    echo json_encode(['reply' => "Sure! I will speak in English now. How can I help you? 😊"]);
    exit;
}

$current_lang = $_SESSION['lang'];

// --- 2. Fetch User Financial Data ---
// Total Income
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_income = $stmt->fetch()['total'] ?? 0;

// Total Expense
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_expense = $stmt->fetch()['total'] ?? 0;

// Balance
$balance = $total_income - $total_expense;

// Top Category
$stmt = $pdo->prepare("SELECT category, SUM(amount) as total FROM expenses WHERE user_id = ? GROUP BY category ORDER BY total DESC LIMIT 1");
$stmt->execute([$user_id]);
$top_expense = $stmt->fetch();

// --- 3. Intent Detection Logic ---
$intent = 'fallback';
$keywords = [
    'balance' => ['balance', 'status', 'money', 'current', 'evlo', 'balance', 'panam'],
    'savings' => ['save', 'saving', 'semika', 'semipu', 'profit', 'am i saving', 'nalla save panrena'],
    'spending' => ['spend', 'expense', 'selavu', 'adhigam', 'spent', 'billing', 'top spent', 'enga adhigama', 'where am i spending'],
    'income' => ['income', 'total income', 'earnings', 'earn', 'varumanam', 'sampalam', 'salary'],
    'tips' => ['tip', 'advice', 'help', 'idea', 'tips', 'solunga', 'suggest']
];

foreach ($keywords as $cat => $kws) {
    foreach ($kws as $kw) {
        if (mb_strpos($message, $kw) !== false) {
            $intent = $cat;
            break 2;
        }
    }
}

// --- 4. Dynamic Response Generator ---
$reply = "";

if ($current_lang == 'tamil') {
    switch ($intent) {
        case 'balance':
            $reply = "📊 Ungaloda current status:\n💰 Total Varumanam: ₹" . number_format($total_income) . "\n💸 Total Selavu: ₹" . number_format($total_expense) . "\n💳 Balance: ₹" . number_format($balance) . ".";
            break;
        case 'savings':
            if ($balance > 0) {
                $reply = "🔥 Neenga nalla save panreenga! Unga kitta ₹" . number_format($balance) . " savings irukku. Itha pathiye maintain pannunga! 👍";
            } else {
                $reply = "⚠️ Unga selavu varumanatha vida adhigama irukku (₹" . number_format(abs($balance)) . " deficit). Konjam control panna paarunga!";
            }
            break;
        case 'spending':
            if ($top_expense) {
                $reply = "📉 Neenga adhigama **" . $top_expense['category'] . "** (₹" . number_format($top_expense['total']) . ") la selavu panreenga. Intha category-ah weekly track pannunga.";
            } else {
                $reply = "Ippo mudiya neenga entha selavum record pannala. Start tracking now!";
            }
            break;
        case 'income':
            $reply = "💰 Intha masam ungaloda motha varumanam ₹" . number_format($total_income) . ". Innum adhigama record panna Add Income page punga.";
            break;
        case 'tips':
            $reply = "💡 Tip: 50/30/20 rule try pannunga. 50% needs, 30% wants, 20% savings. Inniku selavugalai ippo mudiye track pannunga! 😊";
            break;
        default:
            $reply = "🤔 Enaku puriyala. Neenga unga balance, savings tips, illa spending pathi kekaalam. Engil / Tamil rendulayu kekaalam!";
            break;
    }
} else {
    // English Logic
    switch ($intent) {
        case 'balance':
            $reply = "📊 Financial Summary:\n💰 Total Income: ₹" . number_format($total_income) . "\n💸 Total Expenses: ₹" . number_format($total_expense) . "\n💳 Net Balance: ₹" . number_format($balance) . ".";
            break;
        case 'savings':
            if ($balance > 0) {
                $reply = "🔥 Great job! You are saving money. Current savings: ₹" . number_format($balance) . ". Keep it up!";
            } else {
                $reply = "⚠️ Warning: Your spending exceeds your income by ₹" . number_format(abs($balance)) . ". Consider reducing non-essential costs.";
            }
            break;
        case 'spending':
            if ($top_expense) {
                $reply = "📉 You are spending the most on **" . $top_expense['category'] . "** (₹" . number_format($top_expense['total']) . "). Try to set a budget for this category.";
            } else {
                $reply = "You haven't recorded any expenses yet. Start tracking to see where your money goes!";
            }
            break;
        case 'income':
            $reply = "💰 Your total recorded income is ₹" . number_format($total_income) . ". Recording all income sources helps me give better advice!";
            break;
        case 'tips':
            $reply = "💡 Pro Tip: Apply the 50/30/20 rule. Allocate 50% to needs, 30% to wants, and 20% to savings. Tracking is the first step to wealth!";
            break;
        default:
            $reply = "🤔 I'm not sure how to answer that. You can ask me about your balance, saving tips, or where you spend the most. I speak English and Tamil!";
            break;
    }
}

echo json_encode(['reply' => $reply]);
?>
