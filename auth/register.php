<?php
// auth/register.php
require_once '../config/database.php';
require_once '../includes/header.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect($base_url . '/dashboard/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = $_POST['role'] ?? 'student';
    $id_number = trim($_POST['id_number'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $study_level = ($role === 'student') ? trim($_POST['study_level'] ?? '') : null;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($id_number) || empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if ID or email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR id_number = ?");
        $stmt->execute([$email, $id_number]);
        if ($stmt->rowCount() > 0) {
            $error = "Email or ID Number already registered.";
        } else {
            // Insert user
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (role, id_number, first_name, last_name, email, phone, department, study_level, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $success = $stmt->execute([$role, $id_number, $first_name, $last_name, $email, $phone, $department, $study_level, $hashed]);
            
            if ($success) {
                setFlashMessage('success', 'Registration successful. Please log in.');
                redirect('login.php');
            } else {
                $error = "An error occurred during registration.";
            }
        }
    }
}
?>

<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-lg border border-gray-100 p-8 mt-10 mb-20 animate-fade-in">
    <div class="text-center mb-8">
        <h2 class="text-3xl font-bold text-kspDark">Join KSP Auction</h2>
        <p class="text-gray-500 mt-2">Create your account to start bidding and listing.</p>
    </div>

    <?php if($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4"><?php echo clean($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">I am a:</label>
            <div class="flex space-x-4">
                <label class="flex items-center p-3 border rounded-lg cursor-pointer flex-1 hover:bg-gray-50">
                    <input type="radio" name="role" value="student" class="text-kspGreen focus:ring-kspGreen" checked onchange="toggleStudentFields(true)">
                    <span class="ml-2 font-medium">Student</span>
                </label>
                <label class="flex items-center p-3 border rounded-lg cursor-pointer flex-1 hover:bg-gray-50">
                    <input type="radio" name="role" value="staff" class="text-kspGreen focus:ring-kspGreen" onchange="toggleStudentFields(false)">
                    <span class="ml-2 font-medium">Staff</span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">First Name *</label>
                <input type="text" name="first_name" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Last Name *</label>
                <input type="text" name="last_name" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" id="id_label">Matric Number *</label>
                <input type="text" name="id_number" required placeholder="e.g KSP/CS/23/001" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                <input type="email" name="email" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number *</label>
                <input type="text" name="phone" required placeholder="080..." pattern="[0-9]{11}" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Department *</label>
                <input type="text" name="department" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all">
            </div>
        </div>

        <div id="student_fields" class="transition-all duration-300">
            <label class="block text-sm font-medium text-gray-700 mb-1">Level *</label>
            <select name="study_level" id="study_level" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none">
                <option value="ND1">ND 1</option>
                <option value="ND2">ND 2</option>
                <option value="HND1">HND 1</option>
                <option value="HND2">HND 2</option>
            </select>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password *</label>
                <input type="password" name="password" required minlength="6" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password *</label>
                <input type="password" name="confirm_password" required minlength="6" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-kspGreen focus:border-kspGreen outline-none transition-all">
            </div>
        </div>

        <button type="submit" class="w-full bg-kspDark hover:bg-kspGreen text-white font-bold py-3 px-4 rounded-lg btn-hover transition-colors">
            Create Account
        </button>

        <p class="text-center text-gray-600 mt-4">
            Already have an account? <a href="login.php" class="text-kspGreen font-medium hover:underline">Log In</a>
        </p>
    </form>
</div>

<script>
    function toggleStudentFields(isStudent) {
        const studentFields = document.getElementById('student_fields');
        const levelSelect = document.getElementById('study_level');
        const idLabel = document.getElementById('id_label');
        
        if (isStudent) {
            studentFields.style.display = 'block';
            levelSelect.setAttribute('required', 'required');
            idLabel.innerText = 'Matric Number *';
        } else {
            studentFields.style.display = 'none';
            levelSelect.removeAttribute('required');
            idLabel.innerText = 'Staff ID Number *';
        }
    }
</script>

<?php require_once '../includes/footer.php'; ?>
