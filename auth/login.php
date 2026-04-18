<?php
// auth/login.php
require_once '../config/database.php';
require_once '../includes/header.php';

if (isLoggedIn()) {
    redirect($base_url . '/dashboard/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error = "Please enter your ID/Email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR id_number = ?");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                $error = "Your account has been suspended. Contact administrator.";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
                
                setFlashMessage('success', 'Welcome back, ' . $user['first_name'] . '!');
                
                if ($user['role'] === 'admin') {
                    redirect($base_url . '/admin/dashboard.php');
                } else {
                    redirect($base_url . '/dashboard/index.php');
                }
            }
        } else {
            $error = "Invalid credentials provided.";
        }
    }
}
?>

<div class="max-w-md mx-auto bg-white rounded-xl shadow-lg border border-gray-100 p-8 mt-20 mb-20 animate-fade-in">
    <div class="text-center mb-8">
        <div class="w-16 h-16 bg-kspLight rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-user-lock text-kspGreen text-2xl"></i>
        </div>
        <h2 class="text-3xl font-bold text-kspDark">Welcome Back</h2>
        <p class="text-gray-500 mt-2">Log in to your KSP Auction account</p>
    </div>

    <?php if($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4"><?php echo clean($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email or ID Number</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fa-solid fa-envelope text-gray-400"></i>
                </div>
                <input type="text" name="identifier" required class="w-full pl-10 px-4 py-3 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all" placeholder="Matric No / Staff ID / Email">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fa-solid fa-lock text-gray-400"></i>
                </div>
                <input type="password" name="password" required class="w-full pl-10 px-4 py-3 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all" placeholder="Enter your password">
            </div>
        </div>

        <div class="flex items-center justify-between">
            <label class="flex items-center">
                <input type="checkbox" class="text-kspGreen focus:ring-kspGreen rounded border-gray-300">
                <span class="ml-2 text-sm text-gray-600">Remember me</span>
            </label>
            <a href="#" class="text-sm font-medium text-kspGreen hover:underline">Forgot password?</a>
        </div>

        <button type="submit" class="w-full bg-kspGreen hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg btn-hover transition-colors">
            Log In <i class="fa-solid fa-arrow-right ml-2"></i>
        </button>

        <p class="text-center text-gray-600 mt-4">
            Don't have an account? <a href="register.php" class="text-kspDark font-medium hover:underline">Register here</a>
        </p>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
