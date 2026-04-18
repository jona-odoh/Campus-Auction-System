<?php
// admin/dashboard.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/auth_middleware.php';

requireAdmin();

// Count stats
$stats = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn(),
    'active_auctions' => $pdo->query("SELECT COUNT(*) FROM auctions WHERE status = 'active'")->fetchColumn(),
    'pending_auctions' => $pdo->query("SELECT COUNT(*) FROM auctions WHERE status = 'pending'")->fetchColumn(),
    'total_bids' => $pdo->query("SELECT COUNT(*) FROM bids")->fetchColumn()
];

// Handle Approvals/Rejections
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['auction_id'])) {
    $action = $_POST['action'];
    $auction_id = (int)$_POST['auction_id'];
    
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE auctions SET status = 'active' WHERE id = ?");
        $stmt->execute([$auction_id]);
        setFlashMessage('success', "Auction #$auction_id approved successfully.");
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE auctions SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$auction_id]);
        setFlashMessage('success', "Auction #$auction_id rejected.");
    }
    redirect('dashboard.php');
}

// Fetch pending auctions
$stmt = $pdo->query("
    SELECT a.*, u.first_name, u.last_name, u.id_number, u.role, c.name as category
    FROM auctions a
    JOIN users u ON a.user_id = u.id
    JOIN categories c ON a.category_id = c.id
    WHERE a.status = 'pending'
    ORDER BY a.created_at ASC
");
$pending = $stmt->fetchAll();
?>

<div class="mb-6 flex justify-between items-end">
    <div>
        <h1 class="text-3xl font-bold text-kspDark"><i class="fa-solid fa-shield-halved text-kspGreen mr-2"></i>Admin Dashboard</h1>
        <p class="text-gray-500">System Overview and Approvals</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 border-b-4 border-b-blue-500">
        <p class="text-gray-500 text-sm font-medium">Registered Users</p>
        <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo $stats['users']; ?></p>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 border-b-4 border-b-green-500">
        <p class="text-gray-500 text-sm font-medium">Active Auctions</p>
        <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo $stats['active_auctions']; ?></p>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 border-b-4 border-b-yellow-500 bg-yellow-50">
        <p class="text-yellow-700 text-sm font-medium">Pending Approvals</p>
        <p class="text-3xl font-bold text-yellow-800 mt-1"><?php echo $stats['pending_auctions']; ?></p>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 border-b-4 border-b-purple-500">
        <p class="text-gray-500 text-sm font-medium">Total Bids Placed</p>
        <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo $stats['total_bids']; ?></p>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <h3 class="text-xl font-bold text-kspDark mb-4">Pending Auction Approvals (Student Listings)</h3>
    
    <?php if(count($pending) > 0): ?>
        <div class="space-y-4">
            <?php foreach($pending as $p): ?>
                <div class="border border-gray-200 rounded-lg p-5 flex flex-col md:flex-row justify-between items-center bg-gray-50 hover:bg-white hover:shadow-md transition-all">
                    <div class="flex-grow mb-4 md:mb-0">
                        <div class="flex items-center gap-3 mb-1">
                            <h4 class="font-bold text-lg text-gray-800"><?php echo clean($p['title']); ?></h4>
                            <span class="bg-yellow-200 text-yellow-800 text-xs px-2 py-0.5 rounded-full font-bold">Pending</span>
                        </div>
                        <p class="text-sm text-gray-600 mb-2 truncate max-w-xl"><?php echo clean($p['description']); ?></p>
                        
                        <div class="flex flex-wrap gap-4 text-xs font-medium text-gray-500">
                            <span><i class="fa-solid fa-tag text-kspGreen"></i> <?php echo clean($p['category']); ?></span>
                            <span><i class="fa-solid fa-naira-sign text-kspGreen"></i> <?php echo number_format($p['starting_price']); ?> (Start)</span>
                            <span><i class="fa-solid fa-user text-blue-500"></i> <?php echo clean($p['first_name'] . ' ' . $p['last_name']); ?> (<?php echo clean($p['id_number']); ?>)</span>
                            <span><i class="fa-regular fa-clock"></i> Posted: <?php echo date('M d', strtotime($p['created_at'])); ?></span>
                        </div>
                    </div>
                    
                    <div class="flex gap-2 w-full md:w-auto">
                        <form method="POST" class="flex-1 md:flex-none">
                            <input type="hidden" name="auction_id" value="<?php echo $p['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded font-medium shadow-sm transition-colors text-sm"><i class="fa-solid fa-check mr-1"></i> Approve</button>
                        </form>
                        <form method="POST" class="flex-1 md:flex-none" onsubmit="return confirm('Are you sure you want to reject this listing?');">
                            <input type="hidden" name="auction_id" value="<?php echo $p['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="w-full bg-red-100 hover:bg-red-200 text-red-700 px-4 py-2 rounded font-medium shadow-sm transition-colors text-sm"><i class="fa-solid fa-xmark mr-1"></i> Reject</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-10 text-gray-500">
            <i class="fa-solid fa-check-circle text-5xl text-gray-300 mb-3"></i>
            <p>All caught up! No pending auctions require approval.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
