<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: index.php");
    exit();
}

include 'partials/db_connect.php';
$user_id = $_SESSION['user_id'];

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. PHP Validation: Check if new passwords match
    if ($new_password !== $confirm_password) {
        $_SESSION['toast'] = ['type' => 'error', 'msg' => 'New passwords do not match.'];
    } else {
        // 2. Fetch the user's actual password from the database
        $user_id_safe = mysqli_real_escape_string($conn, $user_id);
        $sql = "SELECT user_pass FROM users WHERE user_id = '$user_id_safe'";
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) == 1) {
            $row = mysqli_fetch_assoc($result);
            $db_password = $row['user_pass'];

            // 3. Verify the current password (checks both plain-text and hashed for seamless transition)
            if ($current_password === $db_password || password_verify($current_password, $db_password)) {
                
                // 4. Securely Hash the new password
                $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // 5. Update database
                $update_sql = "UPDATE users SET user_pass = '$hashed_new_password' WHERE user_id = '$user_id_safe'";
                if (mysqli_query($conn, $update_sql)) {
                    $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Password changed successfully!'];
                } else {
                    $_SESSION['toast'] = ['type' => 'error', 'msg' => 'Failed to update database.'];
                }
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'msg' => 'Incorrect current password.'];
            }
        } else {
            $_SESSION['toast'] = ['type' => 'error', 'msg' => 'User not found in system.'];
        }
    }
    
    // Refresh page to show toast
    header("Location: student-settings.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Smart Campus Helpdesk</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <style>
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-glass);
            border-radius: 0.75rem;
            color: var(--text-main);
            outline: none;
            transition: all 0.3s;
        }
        .form-input:focus {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.1);
        }
    </style>
</head>

<body>

    <div class="app-container">

        <!-- Sidebar -->
        <?php include './partials/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navbar -->
            <nav class="top-navbar">
                <div class="mobile-toggle-wrapper" style="display: flex; align-items: center; gap: 1rem;">
                    <button class="icon-btn menu-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="page-title">
                        <h2 class="animate-fade-in">Account Settings</h2>
                        <p class="animate-fade-in-delay-1">Manage your security and preferences.</p>
                    </div>
                </div>

                <div class="nav-actions animate-fade-in-delay-1">
                    <button class="icon-btn" id="theme-toggle" title="Toggle Theme">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="user-profile">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4f46e5&color=fff"
                            alt="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" class="avatar">
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                            <span class="user-role">Student ID: <?php echo htmlspecialchars($_SESSION['user_id']); ?></span>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Password Change Section -->
            <div class="glass-card animate-fade-in-delay-1" style="max-width: 600px; margin: 0 auto; margin-top: 2rem;">
                <h3 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-lock" style="color: var(--primary);"></i> Change Password
                </h3>
                
                <form action="student-settings.php" method="POST">
                    <div class="form-group">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-input" required placeholder="Enter your current password">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-input" required placeholder="Enter a secure new password">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" required placeholder="Re-enter your new password">
                    </div>
                    
                    <button type="submit" name="change_password" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 1rem;">
                        <i class="fas fa-key"></i> Update Password
                    </button>
                </form>
            </div>

            <footer class="footer" style="margin-top: 3rem;">
                <div class="footer-content">
                    <span class="footer-brand">&copy; 2024 Smart Campus Helpdesk</span>
                    <div class="footer-links">
                        <a href="#" class="footer-link">Privacy Policy</a>
                        <a href="#" class="footer-link">Terms</a>
                        <a href="#" class="footer-link">Support</a>
                    </div>
                </div>
            </footer>

        </main>
    </div>

    <script src="js/script.js"></script>
    <?php include 'partials/toast.php'; ?>
</body>

</html>
