<?php
// includes/header.php
require_once __DIR__ . '/functions.php';
$base_url = '/Campus Auction System'; // Adjust if needed
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Auction | Kogi State Poly</title>
    <!-- Tailwind CSS (CDN for development) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind Config for Theme Colors -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        kspGreen: '#006B3F',
                        kspGold: '#F2A900',
                        kspDark: '#111827',
                        kspLight: '#F3F4F6'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        /* Custom Styles & Micro-animations */
        .glass-nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        .btn-hover {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .card-hover:hover {
            transform: scale(1.02);
            transition: all 0.3s ease;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen flex flex-col">

<!-- Navigation -->
<nav class="glass-nav fixed w-full z-50 border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <a href="<?php echo $base_url; ?>/index.php" class="flex items-center gap-2">
                    <i class="fa-solid fa-gavel text-kspGreen text-2xl"></i>
                    <span class="font-bold text-xl text-kspDark tracking-tight">KSP<span class="text-kspGreen">Auction</span></span>
                </a>
            </div>
            
            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center space-x-6">
                <a href="<?php echo $base_url; ?>/index.php" class="text-gray-600 hover:text-kspGreen font-medium transition-colors">Home</a>
                <a href="<?php echo $base_url; ?>/index.php#browse" class="text-gray-600 hover:text-kspGreen font-medium transition-colors">Browse</a>
                
                <?php if(isLoggedIn()): ?>
                    <?php 
                        $dashUrl = '';
                        if(isAdmin()) $dashUrl = '/admin/dashboard.php';
                        elseif(isStaff()) $dashUrl = '/dashboard/index.php';
                        else $dashUrl = '/dashboard/index.php';
                    ?>
                    <a href="<?php echo $base_url . $dashUrl; ?>" class="text-gray-600 hover:text-kspGreen font-medium transition-colors">Dashboard</a>
                    <a href="<?php echo $base_url; ?>/auth/logout.php" class="text-red-500 hover:text-red-700 font-medium transition-colors"><i class="fa-solid fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="<?php echo $base_url; ?>/auth/login.php" class="text-gray-600 hover:text-kspGreen font-medium transition-colors">Login</a>
                    <a href="<?php echo $base_url; ?>/auth/register.php" class="bg-kspGreen text-white px-5 py-2 rounded-lg font-medium btn-hover">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Main Content Area with padding for fixed nav -->
<main class="flex-grow pt-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
    <?php 
    // Display flash messages
    $err = getFlashMessage('error');
    $succ = getFlashMessage('success');
    if($err): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?php echo clean($err); ?></span>
        </div>
    <?php endif; ?>
    <?php if($succ): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?php echo clean($succ); ?></span>
        </div>
    <?php endif; ?>
