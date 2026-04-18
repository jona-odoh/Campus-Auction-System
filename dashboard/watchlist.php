<?php
// dashboard/watchlist.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/auth_middleware.php';

requireLogin();

$user_id = $_SESSION['user_id'];

// Handle Remove from Watchlist
if (isset($_GET['remove'])) {
    $auction_id = (int)$_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM watchlists WHERE user_id = ? AND auction_id = ?");
    $stmt->execute([$user_id, $auction_id]);
    setFlashMessage('success', 'Item removed from watchlist.');
    redirect('watchlist.php');
}

// Handle Add to Watchlist
if (isset($_GET['add'])) {
    $auction_id = (int)$_GET['add'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO watchlists (user_id, auction_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $auction_id]);
    setFlashMessage('success', 'Item added to watchlist.');
    redirect('../auction.php?id=' . $auction_id);
}

// Fetch Watchlist items
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category, 
           (SELECT MAX(amount) FROM bids WHERE auction_id = a.id) as highest_bid
    FROM watchlists w
    JOIN auctions a ON w.auction_id = a.id
    JOIN categories c ON a.category_id = c.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();
?>

<div class="mb-6">
    <a href="index.php" class="text-kspGreen hover:underline text-sm mb-2 inline-block"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    <h1 class="text-3xl font-bold text-kspDark">My Watchlist</h1>
    <p class="text-gray-500">Keep an eye on items you're interested in.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php if(count($items) > 0): ?>
        <?php foreach($items as $auction): 
            $current_price = $auction['highest_bid'] ? $auction['highest_bid'] : $auction['starting_price'];
            $is_active = $auction['status'] === 'active' && strtotime($auction['end_date']) > time();
        ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 relative group flex flex-col">
                <a href="?remove=<?php echo $auction['id']; ?>" onclick="return confirm('Remove from watchlist?')" class="absolute top-4 right-4 w-8 h-8 bg-red-100 text-red-500 rounded-full flex items-center justify-center hover:bg-red-500 hover:text-white transition-colors z-10" title="Remove">
                    <i class="fa-solid fa-heart-crack text-sm"></i>
                </a>
                
                <div class="mb-3">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider"><?php echo clean($auction['category']); ?></span>
                </div>
                <h3 class="font-bold text-lg text-gray-800 mb-2 line-clamp-2" style="min-height: 56px;">
                    <a href="../auction.php?id=<?php echo $auction['id']; ?>" class="hover:text-kspGreen"><?php echo clean($auction['title']); ?></a>
                </h3>
                
                <div class="mt-auto border-t border-gray-100 pt-3 flex justify-between items-end">
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Current Price</p>
                        <p class="text-xl font-bold text-kspGreen"><?php echo formatNaira($current_price); ?></p>
                    </div>
                    <?php if($is_active): ?>
                        <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded font-bold">Active</span>
                    <?php else: ?>
                        <span class="bg-gray-100 text-gray-600 text-xs px-2 py-1 rounded font-bold">Ended</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-span-1 md:col-span-2 lg:col-span-3 bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <div class="text-gray-300 text-5xl mb-4"><i class="fa-regular fa-heart"></i></div>
            <h3 class="text-xl font-bold text-gray-700">Your watchlist is empty</h3>
            <p class="text-gray-500 mt-2 mb-6">Save items to your watchlist by clicking the heart icon on any auction page.</p>
            <a href="../index.php#browse" class="bg-kspGreen text-white px-6 py-2 rounded-lg font-medium btn-hover inline-block">Explore Items</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
