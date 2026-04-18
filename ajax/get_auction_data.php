<?php
// ajax/get_auction_data.php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$auction_id = (int)$_GET['id'];

// Get highest bid
$stmt = $pdo->prepare("SELECT MAX(amount) as current_price FROM bids WHERE auction_id = ?");
$stmt->execute([$auction_id]);
$current_price_row = $stmt->fetch();
$current_price = $current_price_row['current_price'] ?? null;

// Get total bids count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bids WHERE auction_id = ?");
$stmt->execute([$auction_id]);
$bid_count = $stmt->fetchColumn();

// Get bid history
$stmt = $pdo->prepare("
    SELECT b.amount, b.created_at, u.first_name, u.role
    FROM bids b
    JOIN users u ON b.user_id = u.id
    WHERE b.auction_id = ?
    ORDER BY b.amount DESC
    LIMIT 10
");
$stmt->execute([$auction_id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format history for JS
$formatted_history = [];
foreach($history as $bid) {
    // Obfuscate name
    $alias = substr($bid['first_name'], 0, 1) . '***' . ($bid['role'] === 'staff' ? ' (Staff)' : '');
    $formatted_history[] = [
        'amount_formatted' => formatNaira($bid['amount']),
        'alias' => $alias,
        'time' => date('M d, H:i:s', strtotime($bid['created_at']))
    ];
}

echo json_encode([
    'success' => true,
    'current_price' => $current_price, // RAW number
    'current_price_formatted' => $current_price ? formatNaira($current_price) : null,
    'bid_count' => $bid_count,
    'history' => $formatted_history
]);
?>
