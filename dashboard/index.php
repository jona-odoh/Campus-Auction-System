<?php
// dashboard/index.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/auth_middleware.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$name = $_SESSION['name'];

// Fetch stats based on role
$my_bids_count = 0;
$watchlist_count = 0;
$active_listings = 0;

if ($role === 'student' || $role === 'staff') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bids WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_bids_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM watchlists WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $watchlist_count = $stmt->fetchColumn();
}

if ($role === 'staff' || $role === 'student') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM auctions WHERE user_id = ? AND status IN ('active', 'pending')");
    $stmt->execute([$user_id]);
    $active_listings = $stmt->fetchColumn();
}
?>

<div class="mb-6 flex justify-between items-end">
    <div>
        <h1 class="text-3xl font-bold text-kspDark">Dashboard</h1>
        <p class="text-gray-500">Welcome back, <?php echo clean($name); ?> (<?php echo ucfirst($role); ?>)</p>
    </div>
    <?php if ($role !== 'student' || $role === 'student'): // Everyone can list now? Note: students require admin approval. ?>
        <a href="create_auction.php" class="bg-kspGreen hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium btn-hover">
            <i class="fa-solid fa-plus mr-2"></i> Create Listing
        </a>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between card-hover cursor-pointer" onclick="location.href='my_bids.php'">
        <div>
            <p class="text-gray-500 text-sm font-medium">My Total Bids</p>
            <p class="text-3xl font-bold text-kspDark mt-1"><?php echo $my_bids_count; ?></p>
        </div>
        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center text-xl">
            <i class="fa-solid fa-gavel"></i>
        </div>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between card-hover cursor-pointer" onclick="location.href='watchlist.php'">
        <div>
            <p class="text-gray-500 text-sm font-medium">Watchlist Items</p>
            <p class="text-3xl font-bold text-kspDark mt-1"><?php echo $watchlist_count; ?></p>
        </div>
        <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-lg flex items-center justify-center text-xl">
            <i class="fa-solid fa-heart"></i>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between card-hover cursor-pointer" onclick="location.href='my_auctions.php'">
        <div>
            <p class="text-gray-500 text-sm font-medium">Active Listings</p>
            <p class="text-3xl font-bold text-kspDark mt-1"><?php echo $active_listings; ?></p>
        </div>
        <div class="w-12 h-12 bg-kspLight text-kspGreen rounded-lg flex items-center justify-center text-xl">
            <i class="fa-solid fa-box-open"></i>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <h3 class="text-xl font-bold text-kspDark mb-4">Recent Activity</h3>
    <?php
        // Fetch recent bids for this user
        $stmt = $pdo->prepare("
            SELECT b.amount, b.created_at, a.title, a.id as auction_id 
            FROM bids b 
            JOIN auctions a ON b.auction_id = a.id 
            WHERE b.user_id = ? 
            ORDER BY b.created_at DESC LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $recent_bids = $stmt->fetchAll();

        if (count($recent_bids) > 0):
    ?>
    <div class="space-y-4">
        <?php foreach($recent_bids as $bid): ?>
            <div class="flex items-center justify-between border-b pb-4 last:border-0 last:pb-0">
                <div class="flex items-center gap-4">
                    <div class="bg-gray-100 p-3 rounded-full text-gray-500 text-sm">
                        <i class="fa-solid fa-comment-dollar"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">You bid <?php echo formatNaira($bid['amount']); ?></p>
                        <a href="../auction.php?id=<?php echo $bid['auction_id']; ?>" class="text-sm text-kspGreen hover:underline"><?php echo clean($bid['title']); ?></a>
                    </div>
                </div>
                <div class="text-sm text-gray-500">
                    <?php echo date('M d, g:i A', strtotime($bid['created_at'])); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="text-center py-8 text-gray-500">
            <i class="fa-regular fa-folder-open text-4xl mb-3 text-gray-300"></i>
            <p>No recent activity found. Start bidding on items!</p>
            <a href="../index.php#browse" class="text-kspGreen font-medium hover:underline mt-2 inline-block">Browse Auctions</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
