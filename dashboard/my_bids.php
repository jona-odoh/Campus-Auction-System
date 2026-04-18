<?php
// dashboard/my_bids.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/auth_middleware.php';

requireLogin();

$user_id = $_SESSION['user_id'];

// Fetch user's latest bids per auction
// We use a subquery to get the latest bid date per auction for this user
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category, 
           (SELECT MAX(amount) FROM bids WHERE auction_id = a.id) as highest_bid,
           b.amount as my_bid, b.created_at as bid_time
    FROM bids b
    JOIN auctions a ON b.auction_id = a.id
    JOIN categories c ON a.category_id = c.id
    WHERE b.user_id = ? AND b.created_at = (
        SELECT MAX(created_at) FROM bids WHERE auction_id = a.id AND user_id = ?
    )
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id, $user_id]);
$bids = $stmt->fetchAll();
?>

<div class="mb-6">
    <a href="index.php" class="text-kspGreen hover:underline text-sm mb-2 inline-block"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    <h1 class="text-3xl font-bold text-kspDark">My Bids</h1>
    <p class="text-gray-500">Track the status of items you've bid on.</p>
</div>

<div class="space-y-4">
    <?php if(count($bids) > 0): ?>
        <?php foreach($bids as $bid): 
            $is_winning = ($bid['my_bid'] == $bid['highest_bid']);
            $is_ended = (strtotime($bid['end_date']) < time() || $bid['status'] !== 'active');
            
            $status_class = '';
            $status_text = '';
            $icon = '';
            
            if ($is_ended) {
                if ($is_winning) {
                    $status_class = 'bg-green-100 text-green-800 border-green-200';
                    $status_text = 'Won!';
                    $icon = '<i class="fa-solid fa-trophy text-yellow-500"></i>';
                } else {
                    $status_class = 'bg-gray-100 text-gray-600 border-gray-200';
                    $status_text = 'Ended (Lost)';
                    $icon = '<i class="fa-solid fa-times-circle text-gray-400"></i>';
                }
            } else {
                if ($is_winning) {
                    $status_class = 'bg-blue-50 text-blue-800 border-blue-200';
                    $status_text = 'Winning';
                    $icon = '<i class="fa-solid fa-arrow-trend-up text-blue-500"></i>';
                } else {
                    $status_class = 'bg-orange-50 text-orange-800 border-orange-200';
                    $status_text = 'Outbid';
                    $icon = '<i class="fa-solid fa-exclamation-circle text-orange-500"></i>';
                }
            }
        ?>
            <div class="bg-white border rounded-xl p-5 shadow-sm hover:shadow-md transition-shadow flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex-grow w-full">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold border <?php echo $status_class; ?> flex items-center gap-1">
                            <?php echo $icon; ?> <?php echo $status_text; ?>
                        </span>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider"><?php echo clean($bid['category']); ?></span>
                    </div>
                    <a href="../auction.php?id=<?php echo $bid['id']; ?>" class="text-xl font-bold text-gray-900 hover:text-kspGreen block mb-1">
                        <?php echo clean($bid['title']); ?>
                    </a>
                    <p class="text-sm text-gray-500"><i class="fa-regular fa-clock mr-1"></i> Ends: <?php echo date('M d, Y g:i A', strtotime($bid['end_date'])); ?></p>
                </div>
                
                <div class="flex flex-row md:flex-col gap-6 md:gap-2 w-full md:w-48 bg-gray-50 p-4 rounded-lg items-center md:items-end justify-between md:justify-center">
                    <div class="text-left md:text-right">
                        <p class="text-xs text-gray-500 uppercase font-bold">Your Bid</p>
                        <p class="text-lg font-bold text-gray-800"><?php echo formatNaira($bid['my_bid']); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-gray-500 uppercase font-bold">Current Top Bid</p>
                        <p class="text-lg font-bold <?php echo $is_winning ? 'text-green-600' : 'text-red-500'; ?>"><?php echo formatNaira($bid['highest_bid']); ?></p>
                    </div>
                </div>
                
                <div class="w-full md:w-auto">
                    <a href="../auction.php?id=<?php echo $bid['id']; ?>" class="block text-center bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium py-2 px-6 rounded-lg transition-colors">
                        View item
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <div class="text-gray-300 text-5xl mb-4"><i class="fa-solid fa-gavel"></i></div>
            <h3 class="text-xl font-bold text-gray-700">No Bids Yet</h3>
            <p class="text-gray-500 mt-2 mb-6">You haven't placed any bids on active auctions.</p>
            <a href="../index.php#browse" class="bg-kspGreen text-white px-6 py-2 rounded-lg font-medium btn-hover inline-block">Browse Auctions</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
