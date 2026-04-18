<?php
// dashboard/my_auctions.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/auth_middleware.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch user's auctions
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category, 
           (SELECT MAX(amount) FROM bids WHERE auction_id = a.id) as highest_bid,
           (SELECT COUNT(*) FROM bids WHERE auction_id = a.id) as bid_count
    FROM auctions a 
    JOIN categories c ON a.category_id = c.id
    WHERE a.user_id = ? 
    ORDER BY a.created_at DESC
");
$stmt->execute([$user_id]);
$auctions = $stmt->fetchAll();

function getStatusBadge($status) {
    if($status === 'active') return '<span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded font-bold uppercase tracking-wider">Active</span>';
    if($status === 'pending') return '<span class="bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded font-bold uppercase tracking-wider">Pending</span>';
    if($status === 'closed') return '<span class="bg-gray-100 text-gray-800 text-xs px-2 py-1 rounded font-bold uppercase tracking-wider">Closed</span>';
    if($status === 'sold') return '<span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded font-bold uppercase tracking-wider">Sold</span>';
    return '<span class="bg-red-100 text-red-800 text-xs px-2 py-1 rounded font-bold uppercase tracking-wider">'.$status.'</span>';
}
?>

<div class="mb-6 flex justify-between items-center">
    <div>
        <a href="index.php" class="text-kspGreen hover:underline text-sm mb-2 inline-block"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
        <h1 class="text-3xl font-bold text-kspDark">My Listings</h1>
    </div>
    <a href="create_auction.php" class="bg-kspDark hover:bg-black text-white px-5 py-2 rounded-lg font-medium btn-hover text-sm">
        List New Item
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if(count($auctions) > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 text-sm uppercase tracking-wider">
                        <th class="p-4 font-medium">Item Details</th>
                        <th class="p-4 font-medium">Category</th>
                        <th class="p-4 font-medium">Status</th>
                        <th class="p-4 font-medium text-right">Bids</th>
                        <th class="p-4 font-medium text-right">Highest Bid</th>
                        <th class="p-4 font-medium text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <?php foreach($auctions as $auction): 
                        $highest = $auction['highest_bid'] ? formatNaira($auction['highest_bid']) : '-';
                    ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="p-4">
                                <p class="font-bold text-gray-800 truncate w-48" title="<?php echo clean($auction['title']); ?>"><?php echo clean($auction['title']); ?></p>
                                <p class="text-xs text-gray-500">Listed: <?php echo date('M d, Y', strtotime($auction['created_at'])); ?></p>
                            </td>
                            <td class="p-4 text-gray-600"><?php echo clean($auction['category']); ?></td>
                            <td class="p-4"><?php echo getStatusBadge($auction['status']); ?></td>
                            <td class="p-4 text-right font-medium text-gray-700"><?php echo $auction['bid_count']; ?></td>
                            <td class="p-4 text-right font-bold text-kspGreen"><?php echo $highest; ?></td>
                            <td class="p-4 text-center">
                                <?php if($auction['status'] === 'active'): ?>
                                    <a href="../auction.php?id=<?php echo $auction['id']; ?>" class="text-blue-600 hover:bg-blue-50 px-3 py-1 rounded transition-colors tooltip" title="View Listing"><i class="fa-solid fa-eye"></i></a>
                                <?php endif; ?>
                                
                                <?php if($auction['status'] === 'pending' || $auction['status'] === 'active'): ?>
                                    <a href="#" class="text-red-500 hover:bg-red-50 px-3 py-1 rounded transition-colors tooltip" title="Cancel Auction"><i class="fa-solid fa-ban"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="text-center py-16">
            <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-300 text-4xl">
                <i class="fa-solid fa-box-open"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-700">No listings found</h3>
            <p class="text-gray-500 mt-1 mb-4">You haven't added any items for auction yet.</p>
            <a href="create_auction.php" class="text-kspGreen font-medium hover:underline">Create your first listing</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
