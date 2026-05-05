  <?php
session_start();
include 'partials/db_connect.php';
if (isset($_POST['submit'])) {
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $user_pass = $_POST['user_pass'];

    // We fetch the user only by ID first, because the password in the database might be Hashed
    $sql = "SELECT * FROM users WHERE user_id = '$user_id'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        
        // Check if the typed password matches the Plain-Text one OR the new Hashed one
        if ($user_pass === $row['user_pass'] || password_verify($user_pass, $row['user_pass'])) {
        $_SESSION['loggedin'] = true;
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_email'] = $row['user_email'];
        $_SESSION['user_role'] = $row['user_role'];
        $_SESSION['user_name'] = $row['user_name'];

        $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Welcome back, ' . $row['user_name'] . '!'];

        if ($row['user_role'] == 'student') {
            header("Location: student-dashboard.php");
            exit;
        }
        else {
            header("Location: admin.php");
            exit;
        }
        }
        else {
            $_SESSION['toast'] = ['type' => 'error', 'msg' => 'Invalid credentials. Please try again.'];
            header("Location: index.php");
            exit;
        }
    }
    else {
        $_SESSION['toast'] = ['type' => 'error', 'msg' => 'Invalid credentials. Please try again.'];
        header("Location: index.php");
        exit;
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Smart Campus Helpdesk</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
</head>

<body class="login-body">
    <!-- Database connection already included at the top -->

    <!-- Dark overlay for background image readability -->
    <div class="login-overlay"></div>

    <div class="login-container glass-card" style="padding: 0; border: 1px solid rgba(255,255,255,0.1);">
        <!-- LEft Side: Info -->
        <div class="login-info">
            <h1 class="info-title">Smart Campus<br>Helpdesk</h1>
            <p class="info-desc">
                Experience the future of academic support.
                AI-powered issue resolution, clear tracking, and
                seamless communication.
            </p>
            <div class="features">
                <div class="feature-item">
                    <i class="fas fa-robot"></i> AI Assistant
                </div>
                <div class="feature-item">
                    <i class="fas fa-bolt"></i> Fast Resolves
                </div>
                <div class="feature-item">
                    <i class="fas fa-shield-alt"></i> Secure
                </div>
            </div>

            <!-- Shapes decoration -->
            <!-- <div
                style="position: absolute; bottom: -50px; right: -50px; width: 200px; height: 200px; background: rgba(255,255,255,0.1); border-radius: 50%;">
            </div> -->
        </div>

        <!-- Right Side: Login Form -->
        <div class="login-form-section">

            <div class="login-tabs">
                <button class="tab-btn active" onclick="switchTab('student', this)">Student</button>
                <button class="tab-btn" onclick="switchTab('admin', this)">Admin</button>
            </div>

            <!-- Student Form -->
            <div id="student-form" class="form-content active">
                <h2 class="form-title">Student Login</h2>
                <p class="form-subtitle">Enter your ID and password to access dashboard</p>

                <form action="index.php" method="post">
                    <div class="input-group">
                        <input type="text" class="login-input" name="user_id" placeholder="Student ID (e.g., 2024001)" required>
                        <i class="fas fa-id-card input-icon"></i>
                    </div>
                    <div class="input-group">
                        <input type="password" class="login-input" name="user_pass" placeholder="Password" required>
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                    <button type="submit" name="submit" class="login-btn">
                        Login as Student <i class="fas fa-arrow-right" style="margin-left: 0.5rem;"></i>
                    </button>
                </form>
            </div>

            <!-- Admin Form -->
            <div id="admin-form" class="form-content">
                <h2 class="form-title">Admin Access</h2>
                <p class="form-subtitle">Secure login for faculty and administrators</p>

                <form action="index.php" method="post">
                    <div class="input-group">
                        <input type="text" class="login-input" name="user_id" placeholder="Admin ID" required>
                        <i class="fas fa-user-shield input-icon"></i>
                    </div>
                    <div class="input-group">
                        <input type="password" class="login-input" name="user_pass" placeholder="Password" required>
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                    <button type="submit" name="submit" class="login-btn"
                        style="background: linear-gradient(135deg, #10b981, #059669);">
                        Login to Panel <i class="fas fa-arrow-right" style="margin-left: 0.5rem;"></i>
                    </button>
                </form>
            </div>

            <p style="text-align: center; margin-top: 1.5rem; color: var(--text-muted); font-size: 0.85rem;">
                Forgot credentials? <a href="#" style="color: var(--primary); text-decoration: none;">Contact
                    Support</a>
            </p>

        </div>
    </div>

    <footer class="footer login-footer">
        <div class="footer-content">
            <span class="footer-brand">&copy; 2024 Smart Campus Helpdesk</span>
            <div class="footer-links">
                <a href="#" class="footer-link">Privacy Policy</a>
                <a href="#" class="footer-link">Terms</a>
                <a href="#" class="footer-link">Support</a>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
    <?php include 'partials/toast.php'; ?>
</body>

</html>