<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: index.php");
    exit();
}

include 'partials/db_connect.php';
$user_id = $_SESSION['user_id'];

// Fetch stats for the dashboard
$total_query = "SELECT COUNT(*) as count FROM issues WHERE user_id = '$user_id'";
$total_res = mysqli_query($conn, $total_query);
$total_issues = $total_res ? mysqli_fetch_assoc($total_res)['count'] : 0;

$pending_query = "SELECT COUNT(*) as count FROM issues WHERE user_id = '$user_id' AND (status = 'pending' OR status = 'open')";
$pending_res = mysqli_query($conn, $pending_query);
$pending_issues = $pending_res ? mysqli_fetch_assoc($pending_res)['count'] : 0;

$resolved_query = "SELECT COUNT(*) as count FROM issues WHERE user_id = '$user_id' AND status = 'resolved'";
$resolved_res = mysqli_query($conn, $resolved_query);
$resolved_issues = $resolved_res ? mysqli_fetch_assoc($resolved_res)['count'] : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Campus Helpdesk</title>
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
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
                        <h2 class="animate-fade-in">Student Dashboard</h2>
                        <p class="animate-fade-in-delay-1">Welcome back,
                            <?php echo htmlspecialchars($_SESSION['user_name']); ?>! Here's what's happening.</p>
                    </div>
                </div>

                <div class="nav-actions animate-fade-in-delay-1">
                    <button class="icon-btn" id="theme-toggle" title="Toggle Theme">
                        <i class="fas fa-moon"></i>
                    </button>
                    <!-- <button class="icon-btn" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="notification-dot"></span>
                    </button> -->
                    <div class="user-profile">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4f46e5&color=fff"
                            alt="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" class="avatar">
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                            <span class="user-role">Student ID:
                                <?php echo htmlspecialchars($_SESSION['user_id']); ?></span>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Stats Grid -->
            <div
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
                <div class="glass-card animate-fade-in-delay-1">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem;">Total Issues
                            </p>
                            <h3 style="font-size: 2rem; color: var(--primary);"><?php echo $total_issues; ?></h3>
                        </div>
                        <div
                            style="width: 40px; height: 40px; border-radius: 10px; background: rgba(79, 70, 229, 0.1); color: var(--primary); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                    </div>
                </div>

                <div class="glass-card animate-fade-in-delay-2">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem;">Pending</p>
                            <h3 style="font-size: 2rem; color: var(--secondary);"><?php echo $pending_issues; ?></h3>
                        </div>
                        <div
                            style="width: 40px; height: 40px; border-radius: 10px; background: rgba(6, 182, 212, 0.1); color: var(--secondary); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div style="margin-top: 1rem; font-size: 0.8rem; color: var(--text-muted);">
                        Waiting for admin
                    </div>
                </div>

                <div class="glass-card animate-fade-in-delay-2">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem;">Resolved</p>
                            <h3 style="font-size: 2rem; color: #10b981;"><?php echo $resolved_issues; ?></h3>
                        </div>
                        <div
                            style="width: 40px; height: 40px; border-radius: 10px; background: rgba(16, 185, 129, 0.1); color: #10b981; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div style="margin-top: 1rem; font-size: 0.8rem; color: #10b981;">
                        Excellent resolution rate
                    </div>
                </div>
            </div>

            <!-- Quick Actions Grid -->
            <h3 style="margin-bottom: 1.5rem;" class="animate-fade-in-delay-2">Quick Access</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">

                <!-- AI Card -->
                <div class="glass-card"
                    style="background: linear-gradient(135deg, rgba(79, 70, 229, 0.05), rgba(167, 139, 250, 0.05)); border: 1px solid rgba(139, 92, 246, 0.2);">
                    <div style="display: flex; flex-direction: column; height: 100%;">
                        <div
                            style="width: 50px; height: 50px; background: linear-gradient(135deg, var(--primary), var(--accent)); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; margin-bottom: 1rem; font-size: 1.5rem;">
                            <i class="fas fa-robot"></i>
                        </div>
                        <h3 style="margin-bottom: 0.5rem;">AI Smart Assistant</h3>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">Ask about exam
                            schedules, campus navigation, or raise instant tickets via chat.</p>
                        <a href="chatbot.php" class="btn-primary"
                            style="margin-top: auto; justify-content: center; text-decoration: none;">
                            Chat Now <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <!-- Raise Issue Card -->
                <div class="glass-card">
                    <div style="display: flex; flex-direction: column; height: 100%;">
                        <div
                            style="width: 50px; height: 50px; background: rgba(6, 182, 212, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--secondary); margin-bottom: 1rem; font-size: 1.5rem;">
                            <i class="fas fa-plus"></i>
                        </div>
                        <h3 style="margin-bottom: 0.5rem;">Report a Problem</h3>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">Facing Wi-Fi,
                            maintenance, or academic facility issues? Log a ticket instantly.</p>
                        <a href="raise-issue.php" class="btn-outline"
                            style="margin-top: auto; justify-content: center; text-decoration: none; text-align: center;">
                            Create Ticket
                        </a>
                    </div>
                </div>

                <!-- Track Card -->
                <div class="glass-card">
                    <div style="display: flex; flex-direction: column; height: 100%;">
                        <div
                            style="width: 50px; height: 50px; background: rgba(245, 158, 11, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #f59e0b; margin-bottom: 1rem; font-size: 1.5rem;">
                            <i class="fas fa-search"></i>
                        </div>
                        <h3 style="margin-bottom: 0.5rem;">Ticket Status</h3>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">Track the
                            real-time progress of your reported issues and resolutions.</p>
                        <a href="track-issues.php" class="btn-outline"
                            style="margin-top: auto; justify-content: center; text-decoration: none; text-align: center;">
                            View Status
                        </a>
                    </div>
                </div>

            </div>

            <!-- Recent Activity -->
            <h3 style="margin: 2.5rem 0 1rem 0;" class="animate-fade-in-delay-2">Recent Activity</h3>
            <div class="glass-card" style="padding: 0;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead style="border-bottom: 1px solid var(--border-glass);">
                        <tr>
                            <th
                                style="padding: 1rem 1.5rem; color: var(--text-muted); font-weight: 500; font-size: 0.9rem;">
                                Issue</th>
                            <th
                                style="padding: 1rem 1.5rem; color: var(--text-muted); font-weight: 500; font-size: 0.9rem;">
                                Date</th>
                            <th
                                style="padding: 1rem 1.5rem; color: var(--text-muted); font-weight: 500; font-size: 0.9rem;">
                                Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $recent_query = "SELECT * FROM issues WHERE user_id = '$user_id' ORDER BY created_at DESC LIMIT 5";
                        $recent_res = mysqli_query($conn, $recent_query);
                        if ($recent_res && mysqli_num_rows($recent_res) > 0) {
                            while ($row = mysqli_fetch_assoc($recent_res)) {
                                $issue_subject = htmlspecialchars($row['subject']);
                                $issue_date = date("M d, Y", strtotime($row['created_at']));
                                $issue_status = strtolower($row['status']);

                                $status_color = 'var(--text-muted)';
                                $status_bg = 'rgba(107, 114, 128, 0.1)';
                                $display_status = ucfirst($issue_status);

                                if ($issue_status == 'open' || $issue_status == 'pending') {
                                    $status_color = 'var(--secondary)';
                                    $status_bg = 'rgba(6, 182, 212, 0.1)';
                                    if ($issue_status == 'pending')
                                        $display_status = 'In Progress';
                                } elseif ($issue_status == 'resolved') {
                                    $status_color = '#10b981';
                                    $status_bg = 'rgba(16, 185, 129, 0.1)';
                                }

                                echo '<tr style="border-bottom: 1px solid var(--border-glass);">';
                                echo '<td style="padding: 1rem 1.5rem;">';
                                echo '<div style="display: flex; align-items: center; gap: 0.75rem;">';
                                echo '<div style="width: 8px; height: 8px; background: ' . $status_color . '; border-radius: 50%;"></div>';
                                echo $issue_subject;
                                echo '</div></td>';
                                echo '<td style="padding: 1rem 1.5rem; color: var(--text-muted);">' . $issue_date . '</td>';
                                echo '<td style="padding: 1rem 1.5rem;"><span style="background: ' . $status_bg . '; color: ' . $status_color . '; padding: 0.25rem 0.75rem; border-radius: 1rem; font-size: 0.8rem;">' . $display_status . '</span></td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="3" style="padding: 1rem 1.5rem; text-align: center; color: var(--text-muted);">No recent activity</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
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