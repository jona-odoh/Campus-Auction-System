<?php
// dashboard/create_auction.php
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/auth_middleware.php';

requireLogin();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $category_id = intval($_POST['category_id']);
    $description = trim($_POST['description']);
    $condition = $_POST['item_condition'];
    $starting_price = floatval($_POST['starting_price']);
    $reserve_price = !empty($_POST['reserve_price']) ? floatval($_POST['reserve_price']) : null;
    $duration_days = intval($_POST['duration']);
    $pickup_location = trim($_POST['pickup_location']);
    
    // Status depends on role
    $status = ($role === 'staff' || $role === 'admin') ? 'active' : 'pending';
    
    $start_date = date('Y-m-d H:i:s');
    $end_date = date('Y-m-d H:i:s', strtotime("+$duration_days days"));

    if (empty($title) || empty($description) || empty($starting_price)) {
        $error = "Please fill in all mandatory fields.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert auction
            $stmt = $pdo->prepare("
                INSERT INTO auctions (user_id, category_id, title, description, item_condition, starting_price, reserve_price, start_date, end_date, pickup_location, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $category_id, $title, $description, $condition, $starting_price, $reserve_price, $start_date, $end_date, $pickup_location, $status]);
            
            $auction_id = $pdo->lastInsertId();

            // Handle file uploads
            if (!empty($_FILES['images']['name'][0])) {
                $upload_dir = '../assets/uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
                $images_uploaded = 0;
                
                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    if ($images_uploaded >= 5) break; // Max 5 images
                    
                    $file_name = $_FILES['images']['name'][$key];
                    $file_size = $_FILES['images']['size'][$key];
                    $file_tmp = $_FILES['images']['tmp_name'][$key];
                    $file_type = mime_content_type($file_tmp);
                    
                    if (in_array($file_type, $allowed_types) && $file_size <= 5000000) { // 5MB
                        $new_name = uniqid('img_', true) . '.' . pathinfo($file_name, PATHINFO_EXTENSION);
                        $destination = $upload_dir . $new_name;
                        
                        if (move_uploaded_file($file_tmp, $destination)) {
                            // Save relative path to DB
                            $db_path = 'assets/uploads/' . $new_name;
                            $img_stmt = $pdo->prepare("INSERT INTO auction_images (auction_id, image_path) VALUES (?, ?)");
                            $img_stmt->execute([$auction_id, $db_path]);
                            $images_uploaded++;
                        }
                    }
                }
            }

            $pdo->commit();
            
            $msg = ($status === 'active') ? "Auction created successfully!" : "Listing submitted and pending admin approval.";
            setFlashMessage('success', $msg);
            redirect('my_auctions.php');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to create auction: " . $e->getMessage();
        }
    }
}
?>

<div class="max-w-4xl mx-auto pb-10">
    <div class="mb-6 flex items-center">
        <a href="index.php" class="text-gray-500 hover:text-kspGreen mr-4 transition-colors"><i class="fa-solid fa-arrow-left"></i> Back</a>
        <h1 class="text-3xl font-bold text-kspDark">Create New Listing</h1>
    </div>

    <?php if($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 shadow-sm"><?php echo clean($error); ?></div>
    <?php endif; ?>
    
    <?php if($_SESSION['role'] === 'student'): ?>
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 mb-6 mb-4 mt-2">
            <div class="flex">
                <div class="flex-shrink-0"><i class="fa-solid fa-info-circle text-blue-400"></i></div>
                <div class="ml-3">
                    <p class="text-blue-700 text-sm">As a student, your listing must be approved by an administrator before it becomes visible to the public.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 space-y-8 animate-fade-in">
        
        <!-- Basic Info -->
        <div>
            <h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-4">Item Details</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Dell XPS 13 Core i7" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen outline-none">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                        <select name="category_id" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen outline-none bg-white">
                            <?php foreach($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo clean($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Condition *</label>
                        <select name="item_condition" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen outline-none bg-white">
                            <option value="New">New</option>
                            <option value="Good">Used - Good</option>
                            <option value="Fair">Used - Fair</option>
                            <option value="Poor">Used - Poor</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description *</label>
                    <textarea name="description" required rows="5" placeholder="Describe the item, features, defects, etc." class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen outline-none"></textarea>
                </div>
            </div>
        </div>

        <!-- Pricing & Terms -->
        <div>
            <h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-4">Pricing & Logistics</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Starting Price (₦) *</label>
                    <input type="number" step="100" min="500" name="starting_price" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Reserve Price (₦) <span class="text-xs text-gray-500 font-normal">(Optional, hidden)</span></label>
                    <input type="number" step="100" min="500" name="reserve_price" placeholder="Minimum acceptable price" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen outline-none">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Auction Duration *</label>
                    <select name="duration" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen outline-none bg-white">
                        <option value="3">3 Days</option>
                        <option value="5">5 Days</option>
                        <option value="7" selected>7 Days</option>
                        <option value="14">14 Days</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pickup Location on Campus *</label>
                    <input type="text" name="pickup_location" required placeholder="e.g. Science Lab, Hostel A" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen outline-none">
                </div>
            </div>
        </div>

        <!-- Images -->
        <div>
            <h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-4">Images</h3>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Upload Product Photos (Max 5 images)</label>
                <input type="file" name="images[]" multiple accept="image/jpeg, image/png" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 transition-all cursor-pointer">
                <p class="text-xs text-gray-500 mt-2">Format: JPG, PNG. Max size: 5MB per image.</p>
            </div>
        </div>

        <div class="pt-4 flex justify-end">
            <button type="submit" class="bg-kspDark hover:bg-black text-white px-8 py-3 rounded-lg font-bold btn-hover">List Item for Auction</button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
