<?php
// This Code is that only Admine can see.
session_start();
include "partials/db_connect.php";

// Fix 1: Check if 'user_role' is set and matches 'admin' (variable name was wrong)
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    // Fix 2: Use && instead of || to prevent "Undefined array key" warning
    if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] == true) {
        header('Location: student-dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit();
}

// Fetch Total Tickets
$query = "SELECT COUNT(*) AS total FROM issues";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);
$total_tickets = $row['total'];

// Fetch Pending Review (Pending status)
$query = "SELECT COUNT(*) AS pending FROM issues WHERE status = 'pending'";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);
$pending_tickets = $row['pending'];

// Fetch Urgent Pending
$query = "SELECT COUNT(*) AS urgent FROM issues WHERE status = 'pending' AND priority = 'high'";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);
$urgent_tickets = $row['urgent'];

// Fetch Resolved (Current Month)
$current_month = date('m');
$current_year = date('Y');
$current_month_name = date('M');
$query = "SELECT COUNT(*) AS resolved FROM issues WHERE status = 'resolved' AND MONTH(created_at) = '$current_month' AND YEAR(created_at) = '$current_year'";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);
$resolved_tickets = $row['resolved'];

// Fetch Total issues this month to calculate success rate
$query = "SELECT COUNT(*) AS total_this_month FROM issues WHERE MONTH(created_at) = '$current_month' AND YEAR(created_at) = '$current_year'";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);
$total_this_month = $row['total_this_month'];
$success_rate = ($total_this_month > 0) ? round(($resolved_tickets / $total_this_month) * 100, 1) : 0;

// Avg Response
$avg_response = "1.2h";

// Weekly Tickets Trend (Last 7 days)
$weekly_data = [];
$weekly_labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $weekly_labels[] = date('D', strtotime("-$i days"));
    $query = "SELECT COUNT(*) as count FROM issues WHERE DATE(created_at) = '$date'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    $weekly_data[] = (int)$row['count'];
}
$weekly_labels_json = json_encode($weekly_labels);
$weekly_data_json = json_encode($weekly_data);

// Issue Categories
$categories = ['Academic', 'Facility', 'Wi-Fi', 'Hostel', 'Other'];
$category_data = [];
foreach ($categories as $cat) {
    $db_cat = strtolower($cat);
    if ($db_cat == 'wi-fi') $db_cat = 'wifi';
    
    $query = "SELECT COUNT(*) as count FROM issues WHERE category = '$db_cat'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    $category_data[] = (int)$row['count'];
}
$categories_json = json_encode($categories);
$category_data_json = json_encode($category_data);
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Campus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .admin-stat-card {
            position: relative;
            overflow: hidden;
        }

        .admin-stat-card::after {
            content: '';
            position: absolute;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            bottom: -30px;
            right: -30px;
            pointer-events: none;
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .role-badge {
            background: rgba(139, 92, 246, 0.15);
            color: var(--accent);
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            border: 1px solid rgba(139, 92, 246, 0.2);
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="app-container">
        <?php include 'partials/sidebar_admin.php'; ?>

        <main class="main-content">
            <nav class="top-navbar">
                <div class="mobile-toggle-wrapper" style="display: flex; align-items: center; gap: 1rem;">
                    <button class="icon-btn menu-toggle"><i class="fas fa-bars"></i></button>
                    <div class="page-title">
                        <h2 class="animate-fade-in">Admin Dashboard</h2>
                        <p class="animate-fade-in-delay-1">System Overview & Analytics</p>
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

            <!-- Stats Row -->
            <div
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
                <div class="glass-card admin-stat-card animate-fade-in-delay-1"
                    style="border-left: 4px solid var(--primary);">
                    <div style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem;">Total Tickets</div>
                    <h3 style="font-size: 2rem; margin-bottom: 0.5rem;"><?php echo number_format($total_tickets); ?>
                    </h3>
                    <div style="color: #10b981; font-size: 0.8rem;">Overall count</div>
                </div>
                <div class="glass-card admin-stat-card animate-fade-in-delay-1"
                    style="border-left: 4px solid var(--secondary);">
                    <div style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem;">Pending Review
                    </div>
                    <h3 style="font-size: 2rem; margin-bottom: 0.5rem;"><?php echo number_format($pending_tickets); ?>
                    </h3>
                    <div style="color: #f59e0b; font-size: 0.8rem;"><i class="fas fa-clock"></i>
                        <?php echo $urgent_tickets; ?> urgent</div>
                </div>
                <div class="glass-card admin-stat-card animate-fade-in-delay-2" style="border-left: 4px solid #10b981;">
                    <div style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem;">Resolved
                        (<?php echo $current_month_name; ?>)
                    </div>
                    <h3 style="font-size: 2rem; margin-bottom: 0.5rem;"><?php echo number_format($resolved_tickets); ?>
                    </h3>
                    <div style="color: #10b981; font-size: 0.8rem;"><?php echo $success_rate; ?>% success rate</div>
                </div>
                <div class="glass-card admin-stat-card animate-fade-in-delay-2" style="border-left: 4px solid #f59e0b;">
                    <div style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem;">Avg Response</div>
                    <h3 style="font-size: 2rem; margin-bottom: 0.5rem;"><?php echo $avg_response; ?></h3>
                    <div style="color: #10b981; font-size: 0.8rem;">System average</div>
                </div>
            </div>

            <!-- Charts Section -->
            <div
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
                <div class="glass-card animate-fade-in-delay-2">
                    <h3 style="margin-bottom: 1.5rem;">Weekly Tickets Trend</h3>
                    <div class="chart-container">
                        <canvas id="ticketsChart"></canvas>
                    </div>
                </div>
                <div class="glass-card animate-fade-in-delay-2">
                    <h3 style="margin-bottom: 1.5rem;">Issue Categories</h3>
                    <div class="chart-container" style="position: relative; width: 80%; margin: 0 auto;">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Table -->
            <h3 class="animate-fade-in-delay-2" style="margin-bottom: 1rem;">Recent High Priority Tickets</h3>
            <div class="glass-card animate-fade-in-delay-2" style="padding: 0; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="border-bottom: 1px solid var(--border-glass);">
                        <tr>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">Ticket</th>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">Student</th>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">Category</th>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">Status</th>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">Priority</th>
                            <th style="padding: 1rem; text-align: right; color: var(--text-muted);">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT * FROM issues WHERE priority = 'high' ORDER BY created_at DESC LIMIT 5";
                        $result = mysqli_query($conn, $query);
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $time_ago = time() - strtotime($row['created_at']);
                                if ($time_ago < 3600) {
                                    $time_str = floor($time_ago / 60) . 'm ago';
                                } else if ($time_ago < 86400) {
                                    $time_str = floor($time_ago / 3600) . 'h ago';
                                } else {
                                    $time_str = floor($time_ago / 86400) . 'd ago';
                                }

                                $user_id = $row['user_id'];
                                $u_query = "SELECT name FROM students WHERE student_id = '$user_id'";
                                $u_result = mysqli_query($conn, $u_query);
                                if ($u_result && mysqli_num_rows($u_result) > 0) {
                                    $u_name = mysqli_fetch_assoc($u_result)['name'];
                                } else {
                                    $u_query2 = "SELECT name FROM users WHERE id = '$user_id' OR user_id = '$user_id'";
                                    $u_result2 = @mysqli_query($conn, $u_query2);
                                    if ($u_result2 && mysqli_num_rows($u_result2) > 0) {
                                        $u_name = mysqli_fetch_assoc($u_result2)['name'];
                                    } else {
                                        $u_name = $user_id;
                                    }
                                }

                                $status_badge = '';
                                if ($row['status'] == 'open')
                                    $status_badge = '<span style="background: rgba(6, 182, 212, 0.1); color: var(--secondary); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">Open</span>';
                                else if ($row['status'] == 'pending')
                                    $status_badge = '<span style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">Pending</span>';
                                else if ($row['status'] == 'resolved')
                                    $status_badge = '<span style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">Resolved</span>';
                                else
                                    $status_badge = '<span style="background: rgba(107, 114, 128, 0.1); color: var(--text-muted); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">Closed</span>';

                                echo '<tr style="border-bottom: 1px solid var(--border-glass);">';
                                echo '<td style="padding: 1rem;"><div style="font-weight: 500;">' . htmlspecialchars($row['subject']) . '</div><div style="font-size: 0.8rem; color: var(--text-muted);">#' . htmlspecialchars($row['id']) . ' &bull; ' . $time_str . '</div></td>';
                                echo '<td style="padding: 1rem;">' . htmlspecialchars($u_name) . '</td>';
                                echo '<td style="padding: 1rem;">' . htmlspecialchars($row['category']) . '</td>';
                                echo '<td style="padding: 1rem;">' . $status_badge . '</td>';
                                echo '<td style="padding: 1rem;"><span style="background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">High</span></td>';
                                echo '<td style="padding: 1rem; text-align: right;"><a href="track-all-issues.php?search=' . urlencode($row['id']) . '" class="btn-primary" style="padding: 0.5rem 0.75rem; font-size: 0.8rem; text-decoration:none;">View</a></td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="6" style="padding: 1rem; text-align: center; color: var(--text-muted);">No high priority tickets found.</td></tr>';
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
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Data from PHP
            const weeklyLabels = <?php echo $weekly_labels_json; ?>;
            const weeklyData = <?php echo $weekly_data_json; ?>;
            const categories = <?php echo $categories_json; ?>;
            const categoryData = <?php echo $category_data_json; ?>;

            // Chart Defaults for Theme
            Chart.defaults.color = '#9ca3af';
            Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.1)';

            // Weekly Tickets Trend Chart
            const ctxTickets = document.getElementById('ticketsChart').getContext('2d');

            const gradient = ctxTickets.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, 'rgba(139, 92, 246, 0.4)');
            gradient.addColorStop(1, 'rgba(139, 92, 246, 0.0)');

            new Chart(ctxTickets, {
                type: 'line',
                data: {
                    labels: weeklyLabels,
                    datasets: [{
                        label: 'Tickets',
                        data: weeklyData,
                        borderColor: '#8b5cf6',
                        backgroundColor: gradient,
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#1f2937',
                        pointBorderColor: '#8b5cf6',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(17, 24, 39, 0.9)',
                            titleColor: '#fff',
                            bodyColor: '#e5e7eb',
                            borderColor: 'rgba(139, 92, 246, 0.3)',
                            borderWidth: 1,
                            padding: 10,
                            displayColors: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, precision: 0 }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });

            // Issue Categories Chart
            const ctxCategory = document.getElementById('categoryChart').getContext('2d');
            new Chart(ctxCategory, {
                type: 'doughnut',
                data: {
                    labels: categories,
                    datasets: [{
                        data: categoryData,
                        backgroundColor: [
                            '#4f46e5', // Primary
                            '#06b6d4', // Secondary
                            '#10b981', // Success
                            '#f59e0b', // Warning
                            '#ef4444'  // Danger
                        ],
                        borderWidth: 0,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { color: '#9ca3af', padding: 20, font: { size: 12 } }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(17, 24, 39, 0.9)',
                            padding: 12,
                            borderColor: 'rgba(255,255,255,0.1)',
                            borderWidth: 1
                        }
                    },
                    cutout: '75%'
                }
            });
        });
    </script>
    <?php include 'partials/toast.php'; ?>
</body>

</html>