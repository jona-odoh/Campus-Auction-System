<?php
// index.php
require_once 'config/database.php';
require_once 'includes/header.php';

// Fetch Active Auctions
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category_name, u.first_name, 
           (SELECT image_path FROM auction_images WHERE auction_id = a.id LIMIT 1) as primary_image,
           (SELECT MAX(amount) FROM bids WHERE auction_id = a.id) as highest_bid,
           (SELECT COUNT(*) FROM bids WHERE auction_id = a.id) as bid_count
    FROM auctions a
    JOIN categories c ON a.category_id = c.id
    JOIN users u ON a.user_id = u.id
    WHERE a.status = 'active' AND a.end_date > NOW()
    ORDER BY a.end_date ASC
");
$stmt->execute();
$active_auctions = $stmt->fetchAll();
?>

<!-- Hero Section -->
<div class="bg-kspDark text-white rounded-2xl p-8 md:p-16 mb-12 mt-4 relative overflow-hidden shadow-xl">
    <div class="absolute right-0 top-0 opacity-10 pointer-events-none translate-x-1/4 -translate-y-1/4 rotate-12">
        <i class="fa-solid fa-gavel text-[20rem]"></i>
    </div>
    <div class="relative z-10 max-w-2xl animate-fade-in">
        <h1 class="text-4xl md:text-5xl font-extrabold leading-tight mb-4 text-transparent bg-clip-text bg-gradient-to-r from-kspGreen to-kspGold">
            Discover, Bid, and Win Campus Deals
        </h1>
        <p class="text-lg md:text-xl text-gray-300 mb-8">
            The exclusive marketplace for Kogi State Polytechnic students and staff. Get the best deals on textbooks, electronics, and more.
        </p>
        <div class="flex flex-wrap gap-4">
            <a href="#browse" class="bg-kspGreen hover:bg-green-600 text-white font-bold py-3 px-8 rounded-full shadow-lg btn-hover transition-all text-lg border border-green-500">
                Start Bidding <i class="fa-solid fa-arrow-down ml-2"></i>
            </a>
            <?php if(isLoggedIn()): ?>
                <a href="dashboard/create_auction.php" class="bg-transparent hover:bg-white hover:text-kspDark text-white font-bold py-3 px-8 rounded-full border-2 border-white transition-all text-lg btn-hover">
                    Sell an Item
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Category Tabs -->
<div class="mb-8 overflow-x-auto pb-4 no-scrollbar">
    <div class="flex gap-4">
        <a href="?cat=all" class="px-6 py-2 bg-kspDark text-white rounded-full font-medium whitespace-nowrap shadow-sm hover:opacity-90">All Items</a>
        <?php
        $cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
        foreach($cats as $cat): ?>
            <a href="?cat=<?php echo $cat['id']; ?>" class="px-6 py-2 bg-white text-gray-700 border border-gray-200 rounded-full font-medium whitespace-nowrap shadow-sm hover:bg-gray-50 transition-colors">
                <?php echo clean($cat['name']); ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Active Auctions Grid -->
<div id="browse" class="mb-12">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
        <i class="fa-solid fa-fire text-orange-500 mr-2"></i> Active Auctions
    </h2>

    <?php if(count($active_auctions) > 0): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach($active_auctions as $auction): 
                $current_price = $auction['highest_bid'] ? $auction['highest_bid'] : $auction['starting_price'];
                $img_src = $auction['primary_image'] ? $auction['primary_image'] : 'https://placehold.co/400x300?text=No+Image';
                
                // Calculate time left (rough estimate for display)
                $end = new DateTime($auction['end_date']);
                $now = new DateTime();
                $diff = $now->diff($end);
                $time_left_str = "";
                if ($diff->d > 0) $time_left_str = $diff->d . "d " . $diff->h . "h";
                else if ($diff->h > 0) $time_left_str = $diff->h . "h " . $diff->i . "m";
                else $time_left_str = $diff->i . "m " . $diff->s . "s";
            ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col card-hover">
                    <div class="relative h-48 bg-gray-100">
                        <img src="<?php echo htmlspecialchars($img_src); ?>" class="w-full h-full object-cover">
                        <div class="absolute top-3 left-3 bg-kspDark text-white text-xs font-bold px-3 py-1 rounded-full shadow-md">
                            <?php echo clean($auction['category_name']); ?>
                        </div>
                    </div>
                    <div class="p-5 flex-grow flex flex-col">
                        <h3 class="font-bold text-lg text-gray-900 mb-1 line-clamp-1 truncate" title="<?php echo clean($auction['title']); ?>">
                            <?php echo clean($auction['title']); ?>
                        </h3>
                        <p class="text-sm text-gray-500 mb-3"><i class="fa-solid fa-map-marker-alt text-kspGreen mr-1"></i> <?php echo clean($auction['pickup_location']); ?></p>
                        
                        <div class="mt-auto">
                            <div class="flex justify-between items-end mb-3">
                                <div>
                                    <p class="text-xs text-gray-500 font-medium">Current Bid</p>
                                    <p class="text-xl font-bold text-kspGreen"><?php echo formatNaira($current_price); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-gray-500 font-medium"><?php echo $auction['bid_count']; ?> bids</p>
                                    <p class="text-sm font-semibold text-orange-500"><i class="fa-regular fa-clock"></i> <?php echo $time_left_str; ?></p>
                                </div>
                            </div>
                            <a href="auction.php?id=<?php echo $auction['id']; ?>" class="block w-full text-center bg-gray-50 hover:bg-gray-100 border border-gray-200 text-kspDark font-medium py-2 rounded-lg transition-colors">
                                View Details ->
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-box-open text-gray-400 text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-700 mb-2">No active auctions found</h3>
            <p class="text-gray-500 mb-6">There are currently no items matching your criteria. Check back later or be the first to sell!</p>
            <?php if(isLoggedIn()): ?>
                <a href="dashboard/create_auction.php" class="bg-kspGreen text-white px-6 py-2 rounded-lg font-medium btn-hover inline-block">List an Item</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
