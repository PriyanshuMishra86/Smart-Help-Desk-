<?php 
session_start();

include "partials/db_connect.php";

// Initialize settings table if not exists
$init_sql = "CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NOT NULL)";
mysqli_query($conn, $init_sql);

// Handle POST request to save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $keys = ['smtp_email', 'smtp_password', 'email_academic', 'email_facility', 'email_wifi', 'email_hostel', 'email_other'];
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            $val = mysqli_real_escape_string($conn, $_POST[$k]);
            $sql = "INSERT INTO settings (setting_key, setting_value) VALUES ('$k', '$val') ON DUPLICATE KEY UPDATE setting_value='$val'";
            mysqli_query($conn, $sql);
        }
    }
    $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Settings saved successfully!'];
    header("Location: admin-settings.php");
    exit();
}

// Fetch current settings
$settings = [
    'smtp_email' => '', 'smtp_password' => '', 'email_academic' => '', 
    'email_facility' => '', 'email_wifi' => '', 'email_hostel' => '', 'email_other' => ''
];
$res = mysqli_query($conn, "SELECT * FROM settings");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        if (array_key_exists($row['setting_key'], $settings)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
</head>

<body>

    <div class="app-container">
        <!-- Sidebar Admin -->
        <?php include 'partials/sidebar_admin.php'; ?>

        <main class="main-content">
            <nav class="top-navbar">
                <div class="mobile-toggle-wrapper" style="display: flex; align-items: center; gap: 1rem;">
                    <button class="icon-btn menu-toggle"><i class="fas fa-bars"></i></button>
                    <div class="page-title">
                        <h2 class="animate-fade-in">System Settings</h2>
                        <p class="animate-fade-in-delay-1">Configure application parameters</p>
                    </div>
                </div>
                <div class="nav-actions animate-fade-in-delay-1">
                    <button class="icon-btn" id="theme-toggle"><i class="fas fa-moon"></i></button>
                    <!-- <button class="icon-btn"><i class="fas fa-bell"></i><span class="notification-dot"></span></button> -->
                    <div class="user-profile">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4f46e5&color=fff"
                            alt="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" class="avatar">
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                            <span class="user-role"><?php echo htmlspecialchars($_SESSION['user_role']); ?></span>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="glass-card animate-fade-in-delay-1">
                <form method="POST" action="admin-settings.php">
                <!-- General -->
                <div class="settings-section">
                    <h3 class="settings-title">General Configuration</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Site Name</label>
                            <input type="text" value="Smart Campus Helpdesk"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Support
                                Email</label>
                            <input type="email" value="support@university.edu"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                        <div style="grid-column: span 2;">
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">College Website URL
                                <span style="color: var(--text-muted); font-size: 0.8em;">(Bot will prioritize this
                                    source)</span></label>
                            <input type="url" id="college-url" placeholder="e.g., https://www.university.edu"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                        <div style="grid-column: span 2;">
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Gemini API Key
                                <span style="color: var(--text-muted); font-size: 0.8em;">(Required for
                                    Chatbot)</span></label>
                            <input type="password" id="gemini-api-key" placeholder="Enter your Gemini API Key here"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                    </div>
                </div>

                <!-- Department Routing Settings -->
                <div class="settings-section">
                    <h3 class="settings-title">Email Setup & Department Routing</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">SMTP Email Address (Sender)</label>
                            <input type="email" name="smtp_email" value="<?php echo htmlspecialchars($settings['smtp_email']); ?>" placeholder="your-email@gmail.com"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">SMTP App Password (Sender)</label>
                            <input type="password" name="smtp_password" value="<?php echo htmlspecialchars($settings['smtp_password']); ?>" placeholder="16-digit App Password"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                    </div>
                
                    <h4 style="margin-bottom: 1rem; color: var(--text-muted); font-size: 0.95rem;">Department Receiving Emails</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Academic / Exams</label>
                            <input type="email" name="email_academic" value="<?php echo htmlspecialchars($settings['email_academic']); ?>" placeholder="e.g. academic@college.edu"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Facility / Maintenance</label>
                            <input type="email" name="email_facility" value="<?php echo htmlspecialchars($settings['email_facility']); ?>" placeholder="e.g. facility@college.edu"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Wi-Fi / Network</label>
                            <input type="email" name="email_wifi" value="<?php echo htmlspecialchars($settings['email_wifi']); ?>" placeholder="e.g. it-support@college.edu"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Hostel / Accommodation</label>
                            <input type="email" name="email_hostel" value="<?php echo htmlspecialchars($settings['email_hostel']); ?>" placeholder="e.g. hostel@college.edu"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Other</label>
                            <input type="email" name="email_other" value="<?php echo htmlspecialchars($settings['email_other']); ?>" placeholder="e.g. general@college.edu"
                                style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        </div>
                    </div>
                </div>

                <!-- Notifications -->
                <div class="settings-section">
                    <h3 class="settings-title">Notifications & maintenance</h3>

                    <div
                        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-glass);">
                        <div>
                            <div style="font-weight: 500;">Email Notifications</div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);">Send emails on new ticket creation
                            </div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>

                    <div
                        style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-glass);">
                        <div>
                            <div style="font-weight: 500;">System Maintenance Mode</div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);">Disable student access for
                                maintenance</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-weight: 500;">AI Chatbot Active</div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);">Enable/Disable Gemini integration
                            </div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                <button type="submit" name="save_settings" class="btn-primary">
                    <i class="fas fa-save"></i> Save Changes
                </button>
                </form>

            </div>

            <footer class="footer">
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