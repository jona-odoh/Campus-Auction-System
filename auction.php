<?php
// auction.php
require_once 'config/database.php';
require_once 'includes/header.php';

if (!isset($_GET['id'])) {
    redirect('index.php');
}

$id = (int)$_GET['id'];

// Get Auction Details
$stmt = $pdo->prepare("
    SELECT a.*, c.name as category_name, u.first_name, u.last_name, u.department, u.role
    FROM auctions a
    JOIN categories c ON a.category_id = c.id
    JOIN users u ON a.user_id = u.id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$auction = $stmt->fetch();

if (!$auction) {
    echo "<div class='text-center py-20'><h2 class='text-2xl font-bold text-gray-700'>Auction not found.</h2> <a href='index.php' class='text-kspGreen underline'>Return Home</a></div>";
    require_once 'includes/footer.php';
    exit;
}

// Get Images
$stmt = $pdo->prepare("SELECT image_path FROM auction_images WHERE auction_id = ?");
$stmt->execute([$id]);
$images = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($images)) $images[] = 'https://placehold.co/800x600?text=No+Image';

// Auction End Time for JS
$end_time = strtotime($auction['end_date']) * 1000;
$is_ended = time() > strtotime($auction['end_date']) || $auction['status'] !== 'active';
?>

<div class="max-w-6xl mx-auto py-8">
    <div class="mb-6">
        <a href="index.php" class="text-gray-500 hover:text-kspGreen transition-colors"><i class="fa-solid fa-arrow-left mr-2"></i>Back to Browse</a>
    </div>

    <!-- Main Content Grid -->
    <div class="flex flex-col lg:flex-row gap-8">
        
        <!-- Left: Image Slider -->
        <div class="lg:w-1/2">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden sticky top-24">
                <div class="relative h-96 bg-gray-50 flex items-center justify-center group" id="main-image-container">
                    <img id="main-image" src="<?php echo htmlspecialchars($images[0]); ?>" class="max-h-full max-w-full object-contain transition-opacity duration-300">
                    <?php if(count($images) > 1): ?>
                        <div class="absolute inset-0 flex items-center justify-between px-4 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button onclick="prevImage()" class="w-10 h-10 bg-white/80 rounded-full shadow-md text-gray-800 hover:bg-kspGreen hover:text-white transition-colors"><i class="fa-solid fa-chevron-left"></i></button>
                            <button onclick="nextImage()" class="w-10 h-10 bg-white/80 rounded-full shadow-md text-gray-800 hover:bg-kspGreen hover:text-white transition-colors"><i class="fa-solid fa-chevron-right"></i></button>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if(count($images) > 1): ?>
                <div class="flex p-4 gap-2 overflow-x-auto bg-gray-50 border-t border-gray-100">
                    <?php foreach($images as $index => $img): ?>
                        <img src="<?php echo htmlspecialchars($img); ?>" onclick="setMainImage(<?php echo $index; ?>)" class="w-20 h-20 object-cover rounded-md cursor-pointer border-2 <?php echo $index === 0 ? 'border-kspGreen opacity-100' : 'border-transparent opacity-60'; ?> hover:opacity-100 transition-all img-thumb">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="mt-8 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-xl font-bold border-b pb-3 mb-4 text-gray-800">Item Description</h3>
                <div class="prose max-w-none text-gray-700 whitespace-pre-line">
                    <?php echo clean($auction['description']); ?>
                </div>
            </div>
        </div>

        <!-- Right: Details & Bidding -->
        <div class="lg:w-1/2 flex flex-col gap-6">
            
            <!-- Header Info -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="mb-2">
                    <span class="bg-green-100 text-green-800 text-xs font-bold px-3 py-1 rounded-full"><?php echo clean($auction['category_name']); ?></span>
                    <span class="ml-2 text-sm text-gray-500">Condition: <strong><?php echo clean($auction['item_condition']); ?></strong></span>
                </div>
                <div class="flex justify-between items-start mb-4">
                    <h1 class="text-3xl font-extrabold text-gray-900"><?php echo clean($auction['title']); ?></h1>
                    <?php if (isLoggedIn() && $auction['user_id'] != $_SESSION['user_id']): ?>
                        <a href="dashboard/watchlist.php?add=<?php echo $auction['id']; ?>" class="bg-gray-100 hover:bg-red-50 text-gray-500 hover:text-red-500 rounded-full w-10 h-10 flex items-center justify-center transition-colors tooltip" title="Add to Watchlist">
                            <i class="fa-solid fa-heart"></i>
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center gap-4 text-sm text-gray-500 mb-6 pb-6 border-b border-gray-100">
                    <div><i class="fa-solid fa-user-circle mr-1"></i> Seller: <?php echo clean($auction['first_name'] . ' ' . $auction['last_name'][0] . '.'); ?> <span class="bg-gray-100 px-2 py-0.5 rounded text-xs ml-1"><?php echo ucfirst($auction['role']); ?></span></div>
                    <div><i class="fa-solid fa-map-marker-alt text-kspGreen mr-1"></i> <?php echo clean($auction['pickup_location']); ?></div>
                </div>

                <!-- Timer & Price Area -->
                <div class="bg-gray-50 rounded-xl p-6 border border-gray-200 mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <p class="text-sm text-gray-500 font-medium mb-1">Current Highest Bid</p>
                            <p class="text-4xl font-extrabold text-kspDark" id="current_price_display">
                                <i class="fa-solid fa-spinner fa-spin text-xl text-gray-300"></i>
                            </p>
                            <p class="text-xs text-gray-500 mt-1">Starting Price: <?php echo formatNaira($auction['starting_price']); ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-500 font-medium mb-1">Time Remaining</p>
                            <?php if ($is_ended): ?>
                                <p class="text-2xl font-bold text-red-500">Auction Ended</p>
                            <?php else: ?>
                                <p class="text-2xl font-bold text-orange-500" id="countdown">Loading...</p>
                            <?php endif; ?>
                            <p class="text-xs text-gray-500 mt-1" id="bid_count_display">0 bids placed</p>
                        </div>
                    </div>

                    <?php if (!$is_ended): ?>
                        <?php if (isLoggedIn()): ?>
                            <!-- Bidding Form -->
                            <form id="bid-form" onsubmit="event.preventDefault(); placeBid(event); return false;" class="mt-6 border-t border-gray-200 pt-6">
                                <div id="bid-message" class="hidden text-sm rounded bg-red-100 text-red-700 py-2 px-3 mb-3"></div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Place your bid (₦)</label>
                                <div class="flex gap-2">
                                    <input type="number" id="bid_amount" step="100" class="flex-grow px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-kspGreen outline-none text-lg font-bold" placeholder="Enter amount">
                                    <button type="submit" id="btn-bid" class="bg-kspDark text-white font-bold py-3 px-8 rounded-lg hover:bg-slate-800 transition-colors shadow-md disabled:opacity-50 flex items-center">
                                        <span>Bid Now</span>
                                    </button>
                                </div>
                                <p class="text-xs text-gray-500 mt-2" id="min-increment-info">Fetching minimum allowed bid...</p>
                            </form>
                        <?php else: ?>
                            <div class="mt-6 border-t border-gray-200 pt-6 text-center">
                                <p class="text-gray-600 mb-3">You must be logged in to place a bid.</p>
                                <a href="auth/login.php" class="inline-block bg-kspGreen text-white px-6 py-2 rounded-lg font-medium shadow-sm hover:bg-green-600 transition-colors">Log In to Bid</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bid History -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex-grow flex flex-col">
                <div class="p-6 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                    <h3 class="text-xl font-bold text-gray-800"><i class="fa-solid fa-list-ul mr-2 text-kspGreen"></i> Live Bid History</h3>
                    <span class="relative flex h-3 w-3">
                      <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                      <span class="relative inline-flex rounded-full h-3 w-3 bg-kspGreen"></span>
                    </span>
                </div>
                <div class="p-0 flex-grow relative min-h-[200px]">
                    <ul id="bid-history-list" class="divide-y divide-gray-100 max-h-[400px] overflow-y-auto w-full">
                        <li class="p-6 text-center text-gray-400"><i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i><br>Loading history...</li>
                    </ul>
                </div>
            </div>
            
        </div>
    </div>
</div>

<script>
// --- Image Slider Logic ---
const images = <?php echo json_encode($images); ?>;
let currentImgIdx = 0;
const mainImgEl = document.getElementById('main-image');
const thumbs = document.querySelectorAll('.img-thumb');

function setMainImage(index) {
    mainImgEl.style.opacity = '0.5';
    setTimeout(() => {
        mainImgEl.src = images[index];
        mainImgEl.style.opacity = '1';
    }, 150);
    
    thumbs.forEach((el, i) => {
        if(i === index) {
            el.classList.add('border-kspGreen', 'opacity-100');
            el.classList.remove('border-transparent', 'opacity-60');
        } else {
            el.classList.remove('border-kspGreen', 'opacity-100');
            el.classList.add('border-transparent', 'opacity-60');
        }
    });
    currentImgIdx = index;
}

function nextImage() {
    let nextIdx = currentImgIdx + 1;
    if(nextIdx >= images.length) nextIdx = 0;
    setMainImage(nextIdx);
}

function prevImage() {
    let prevIdx = currentImgIdx - 1;
    if(prevIdx < 0) prevIdx = images.length - 1;
    setMainImage(prevIdx);
}

// --- Live Bidding & Polling Logic ---
const auctionId = <?php echo $id; ?>;
const startingPrice = <?php echo $auction['starting_price']; ?>;
let rawCurrentPrice = 0;
const isEnded = <?php echo $is_ended ? 'true' : 'false'; ?>;

function fetchAuctionData() {
    fetch('ajax/get_auction_data.php?id=' + auctionId)
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            rawCurrentPrice = data.current_price ? parseFloat(data.current_price) : startingPrice;
            
            // Update UI
            document.getElementById('current_price_display').innerText = data.current_price_formatted || '₦' + startingPrice.toLocaleString('en-US', {minimumFractionDigits: 2});
            document.getElementById('bid_count_display').innerText = data.bid_count + ' bids placed';
            
            // Update history list
            const historyList = document.getElementById('bid-history-list');
            if (data.history.length === 0) {
                historyList.innerHTML = '<li class="p-6 text-center text-gray-400">No bids yet. Be the first to bid!</li>';
            } else {
                let html = '';
                data.history.forEach((bid, idx) => {
                    // Highlight the newest top bid
                    const bgClass = idx === 0 ? 'bg-green-50/50' : '';
                    html += `
                        <li class="flex items-center justify-between p-4 px-6 hover:bg-gray-50 transition-colors ${bgClass}">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 font-bold text-xs">
                                    ${bid.alias.charAt(0)}
                                </div>
                                <div>
                                    <p class="font-bold text-gray-800">${bid.alias}</p>
                                    <p class="text-xs text-gray-500">${bid.time}</p>
                                </div>
                            </div>
                            <div class="font-bold text-lg ${idx === 0 ? 'text-kspGreen' : 'text-gray-700'}">
                                ${bid.amount_formatted}
                            </div>
                        </li>
                    `;
                });
                historyList.innerHTML = html;
            }

            // Calculate & Display Min Increment
            if(!isEnded && document.getElementById('min-increment-info')) {
                let increment = 100;
                if(rawCurrentPrice >= 20000) increment = 1000;
                else if(rawCurrentPrice >= 5000) increment = 500;
                
                let nextAllowed = rawCurrentPrice + (data.current_price ? increment : 0);
                document.getElementById('min-increment-info').innerHTML = `Min increment: ₦${increment}. You must bid at least <strong>₦${nextAllowed.toLocaleString()}</strong>`;
                document.getElementById('bid_amount').min = nextAllowed;
            }
        }
    })
    .catch(err => console.error("Polling error:", err));
}

// Countdown Timer
function updateCountdown() {
    if(isEnded) return;
    
    const now = new Date().getTime();
    const distance = <?php echo $end_time; ?> - now;
    
    if (distance < 0) {
        document.getElementById("countdown").innerHTML = "ENDED";
        document.getElementById("countdown").classList.replace("text-orange-500", "text-red-500");
        if(document.getElementById('bid-form')) document.getElementById('bid-form').style.display = 'none';
        return;
    }
    
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    let timeStr = "";
    if (days > 0) timeStr += days + "d ";
    timeStr += hours.toString().padStart(2, '0') + "h " + 
               minutes.toString().padStart(2, '0') + "m " + 
               seconds.toString().padStart(2, '0') + "s";
               
    document.getElementById("countdown").innerHTML = timeStr;
}

// Place Bid Function (AJAX POST)
function placeBid(e) {
    if(e) e.preventDefault();
    const amount = document.getElementById('bid_amount').value;
    const btn = document.getElementById('btn-bid');
    const msgBox = document.getElementById('bid-message');
    
    if(!amount) {
        msgBox.innerHTML = '<i class="fa-solid fa-exclamation-circle mr-1"></i> Please enter a valid bid amount.';
        msgBox.className = 'text-sm rounded bg-red-100 text-red-700 py-2 px-3 mb-3 animate-fade-in';
        msgBox.classList.remove('hidden');
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Bidding...';
    msgBox.classList.add('hidden');

    const formData = new FormData();
    formData.append('auction_id', auctionId);
    formData.append('bid_amount', amount);

    fetch('ajax/place_bid.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            msgBox.innerHTML = '<i class="fa-solid fa-check-circle mr-1"></i> ' + data.message;
            msgBox.className = 'text-sm rounded bg-green-100 text-green-700 py-2 px-3 mb-3 animate-fade-in';
            msgBox.classList.remove('hidden');
            document.getElementById('bid_amount').value = '';
            fetchAuctionData(); // Immediate refresh
        } else {
            msgBox.innerHTML = '<i class="fa-solid fa-exclamation-circle mr-1"></i> ' + data.message;
            msgBox.className = 'text-sm rounded bg-red-100 text-red-700 py-2 px-3 mb-3 animate-fade-in';
            msgBox.classList.remove('hidden');
        }
    })
    .catch(err => {
        msgBox.innerHTML = 'Network error. Try again.';
        msgBox.className = 'text-sm rounded bg-red-100 text-red-700 py-2 px-3 mb-3';
        msgBox.classList.remove('hidden');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<span>Bid Now</span>';
        
        // Hide success message after 5 seconds
        if(msgBox.classList.contains('bg-green-100')) {
            setTimeout(() => { msgBox.classList.add('hidden'); }, 5000);
        }
    });
}

// Initial calls and Intervals
fetchAuctionData();
updateCountdown();

if(!isEnded) {
    setInterval(updateCountdown, 1000);
    setInterval(fetchAuctionData, 3000); // Poll every 3 seconds for new bids
}
</script>

<?php require_once 'includes/footer.php'; ?>
