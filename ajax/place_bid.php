<?php
// ajax/place_bid.php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to bid.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$auction_id = isset($_POST['auction_id']) ? (int)$_POST['auction_id'] : 0;
$bid_amount = isset($_POST['bid_amount']) ? (float)$_POST['bid_amount'] : 0;

if ($auction_id <= 0 || $bid_amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid auction or bid amount.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Lock the auction row for update to prevent race conditions
    $stmt = $pdo->prepare("SELECT * FROM auctions WHERE id = ? FOR UPDATE");
    $stmt->execute([$auction_id]);
    $auction = $stmt->fetch();

    if (!$auction) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Auction not found.']);
        exit;
    }

    if ($auction['status'] !== 'active' || strtotime($auction['end_date']) < time()) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'This auction is no longer active.']);
        exit;
    }

    if ($auction['user_id'] == $user_id) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'You cannot bid on your own item.']);
        exit;
    }

    // Get current highest bid
    $stmt = $pdo->prepare("SELECT MAX(amount) as current_price, MAX(user_id) as highest_bidder FROM bids WHERE auction_id = ? FOR UPDATE");
    $stmt->execute([$auction_id]);
    $bid_data = $stmt->fetch();
    
    $current_price = $bid_data['current_price'] ? (float)$bid_data['current_price'] : (float)$auction['starting_price'];
    $highest_bidder = $bid_data['highest_bidder'];

    // Define minimum increment
    // Minimum increment: ₦100 for items < ₦5000, ₦500 for ₦5000-₦20000, ₦1000 for >₦20000
    $min_increment = 0;
    if ($current_price < 5000) $min_increment = 100;
    elseif ($current_price <= 20000) $min_increment = 500;
    else $min_increment = 1000;

    $min_allowed_bid = $current_price + ($bid_data['current_price'] ? $min_increment : 0); // If no bids yet, they can bid the starting price

    if ($bid_amount < $min_allowed_bid) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => 'Bid too low. Minimum allowed bid is ' . formatNaira($min_allowed_bid)
        ]);
        exit;
    }

    // Insert new bid
    $stmt = $pdo->prepare("INSERT INTO bids (auction_id, user_id, amount) VALUES (?, ?, ?)");
    $stmt->execute([$auction_id, $user_id, $bid_amount]);

    // Logging for outbid email simulation
    if ($highest_bidder && $highest_bidder != $user_id) {
        $log_msg = date('Y-m-d H:i:s') . " - User ID: $highest_bidder was outbid on Auction ID: $auction_id\n";
        $log_dir = '../logs/';
        if (!is_dir($log_dir)) mkdir($log_dir, 0777, true);
        file_put_contents($log_dir . 'emails.log', $log_msg, FILE_APPEND);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Bid placed successfully!', 'new_bid' => formatNaira($bid_amount)]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
