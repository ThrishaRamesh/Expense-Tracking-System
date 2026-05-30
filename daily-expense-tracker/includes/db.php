<?php
$host = '127.0.0.1';
$dbname = 'daily_expense_tracker';
$username = 'root';
$password = '';

try {
    // Using persistent connection to prevent "MySQL server has gone away" errors
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_PERSISTENT => true
    ]);

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    die("Connection failed: " . $e->getMessage());
}

/**
 * Fetch categories by type (income/expense)
 * If type is null, fetch all unique categories
 */
function get_categories($pdo, $type = null) {
    if ($type) {
        $stmt = $pdo->prepare("SELECT DISTINCT name FROM categories WHERE type = ? ORDER BY name ASC");
        $stmt->execute([$type]);
    } else {
        $stmt = $pdo->query("SELECT DISTINCT name FROM categories ORDER BY name ASC");
    }
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
