<?php

session_start();
include "partials/db_connect.php";

// Search and Filter logic
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'all';

$where_clause = "WHERE 1=1";
if (!empty($search)) {
    $where_clause .= " AND (category LIKE '%$search%' OR subject LIKE '%$search%' OR id LIKE '%$search%' OR user_id LIKE '%$search%')";
}
if ($status !== 'all' && !empty($status)) {
    $where_clause .= " AND status = '$status'";
}

// Update Status Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $update_id = mysqli_real_escape_string($conn, $_POST['issue_id']);
    $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);

    $update_sql = "UPDATE issues SET status = '$new_status' WHERE id = '$update_id'";
    mysqli_query($conn, $update_sql);

    $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Ticket status updated to ' . ucfirst($new_status) . '.'];

    // Redirect to prevent form resubmission
    $redirect_url = "track-all-issues.php";
    $query_params = array();
    if (!empty($search))
        $query_params['search'] = $search;
    if ($status !== 'all' && !empty($status))
        $query_params['status'] = $status;
    if (isset($_GET['page']))
        $query_params['page'] = $_GET['page'];

    if (!empty($query_params)) {
        $redirect_url .= "?" . http_build_query($query_params);
    }

    header("Location: " . $redirect_url);
    exit();
}

// Forward Email Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forward_email'])) {
    $issue_id = mysqli_real_escape_string($conn, $_POST['issue_id']);
    $category = strtolower(mysqli_real_escape_string($conn, $_POST['modal_category']));

    // Map category to settings key
    $setting_key = 'email_other';
    if (strpos($category, 'academic') !== false)
        $setting_key = 'email_academic';
    elseif (strpos($category, 'facility') !== false)
        $setting_key = 'email_facility';
    elseif (strpos($category, 'wifi') !== false)
        $setting_key = 'email_wifi';
    elseif (strpos($category, 'hostel') !== false)
        $setting_key = 'email_hostel';

    // Fetch required settings
    $settings = [];
    $res = mysqli_query($conn, "SELECT * FROM settings WHERE setting_key IN ('smtp_email', 'smtp_password', '$setting_key')");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }

    $smtp_email = $settings['smtp_email'] ?? '';
    $smtp_pass = $settings['smtp_password'] ?? '';
    $recipient_email = $settings[$setting_key] ?? '';

    if (empty($smtp_email) || empty($smtp_pass) || empty($recipient_email)) {
        $_SESSION['toast'] = ['type' => 'error', 'msg' => 'Configure SMTP & Dept emails in Admin Settings first.'];
    } else {
        // Fetch Ticket Details
        $t_res = mysqli_query($conn, "SELECT * FROM issues WHERE id = '$issue_id'");
        if ($t_res && mysqli_num_rows($t_res) > 0) {
            $ticket = mysqli_fetch_assoc($t_res);

            // Include PHPMailer manually downloaded via script
            require 'vendor/PHPMailer/src/Exception.php';
            require 'vendor/PHPMailer/src/PHPMailer.php';
            require 'vendor/PHPMailer/src/SMTP.php';

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = $smtp_email;
                $mail->Password = $smtp_pass;
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Recipients
                $mail->setFrom($smtp_email, 'Smart Campus Helpdesk');
                $mail->addAddress($recipient_email);

                // Content
                $mail->isHTML(true);
                $mail->Subject = 'New Assigned Ticket: #' . $issue_id . ' - ' . $ticket['subject'];
                $mail->Body = "<div style='font-family:sans-serif; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
                                  <h2 style='color: #4f46e5;'>New Ticket Assigned</h2>
                                  <p><strong>Ticket ID:</strong> #{$issue_id}</p>
                                  <p><strong>Category:</strong> {$ticket['category']}</p>
                                  <p><strong>Priority:</strong> <span style='color:red;'>{$ticket['priority']}</span></p>
                                  <hr style='border:none; border-top: 1px solid #eee;'>
                                  <h3>Issue Subject: {$ticket['subject']}</h3>
                                  <div style='background: #f9f9f9; padding: 15px; border-radius: 5px; color:#333;'>" . nl2br($ticket['description']) . "</div>
                                  <br><br><small style='color: #888;'>This is an automated message from Smart Campus Helpdesk.</small></div>";

                // Attach image if exists
                if (!empty($ticket['attachment']) && file_exists($ticket['attachment'])) {
                    $mail->addAttachment($ticket['attachment']);
                }

                $mail->send();

                // Update specific status
                mysqli_query($conn, "UPDATE issues SET status = 'open' WHERE id = '$issue_id'");
                $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Ticket successfully forwarded to ' . $recipient_email . '!'];

            } catch (Exception $e) {
                $_SESSION['toast'] = ['type' => 'error', 'msg' => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"];
            }
        }
    }

    // Redirect logic
    $redirect_url = "track-all-issues.php";
    $query_params = array();
    if (!empty($search))
        $query_params['search'] = $search;
    if ($status !== 'all' && !empty($status))
        $query_params['status'] = $status;
    if (isset($_GET['page']))
        $query_params['page'] = $_GET['page'];
    if (!empty($query_params))
        $redirect_url .= "?" . http_build_query($query_params);
    header("Location: " . $redirect_url);
    exit();
}

// Delete Ticket Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_status'])) {
    $delete_id = mysqli_real_escape_string($conn, $_POST['issue_id']);

    $delete_sql = "DELETE FROM issues WHERE id = '$delete_id'";
    mysqli_query($conn, $delete_sql);

    $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Ticket deleted successfully.'];

    // Redirect to prevent form resubmission
    $redirect_url = "track-all-issues.php";
    $query_params = array();
    if (!empty($search))
        $query_params['search'] = $search;
    if ($status !== 'all' && !empty($status))
        $query_params['status'] = $status;
    if (isset($_GET['page']))
        $query_params['page'] = $_GET['page'];

    if (!empty($query_params)) {
        $redirect_url .= "?" . http_build_query($query_params);
    }

    header("Location: " . $redirect_url);
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Issues - Smart Campus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <style>
        /* Table Styles */
        .top-navbar {
            width: 98%;
        }

        .filter-bar {
            width: 96%;
        }

        .table-container {
            width: 96%;
            overflow: hidden;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 1000px;
            /* Ensure table doesn't squish too much */
        }

        th {
            text-align: left;
            padding: 1rem 1.5rem;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid var(--border-glass);
        }

        td {
            padding: 1rem 1.5rem;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-glass);
            color: var(--text-main);
            transition: background 0.2s;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: rgba(255, 255, 255, 0.02);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.35rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-badge.open {
            background: rgba(6, 182, 212, 0.15);
            color: var(--secondary);
            border: 1px solid rgba(6, 182, 212, 0.2);
        }

        .status-badge.pending {
            background: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .status-badge.resolved {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .status-badge.closed {
            background: rgba(107, 114, 128, 0.15);
            color: var(--text-muted);
            border: 1px solid rgba(107, 114, 128, 0.2);
        }

        .priority-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--border-glass);
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s;
        }

        .action-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: rgba(79, 70, 229, 0.1);
        }

        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-top: 1px solid var(--border-glass);
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .page-nums {
            display: flex;
            gap: 0.5rem;
        }

        .page-link {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
            color: white;
            text-decoration: none;
        }

        .page-link.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 6px -1px var(--glow);
        }

        .page-link:hover:not(.active) {
            background: rgba(255, 255, 255, 0.1);
        }

        /* Image Modal Styles */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(5px);
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .image-modal.show {
            display: flex;
            opacity: 1;
        }

        .modal-content-wrapper {
            position: relative;
            max-width: 90%;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .modal-image {
            max-width: 100%;
            max-height: 80vh;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
            object-fit: contain;
            transform: scale(0.95);
            transition: transform 0.3s ease;
        }

        .image-modal.show .modal-image {
            transform: scale(1);
        }

        .close-modal {
            position: absolute;
            top: -40px;
            right: 0;
            color: #fff;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            background: rgba(255, 255, 255, 0.1);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .close-modal:hover {
            background: rgba(239, 68, 68, 0.8);
            transform: scale(1.1);
        }

        /* Attachment Styles */
        .attachment-preview {
            position: relative;
            width: 45px;
            height: 45px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border-glass);
            display: inline-block;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .attachment-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }

        .attachment-preview .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 0.9rem;
        }

        .attachment-preview:hover {
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
            border-color: var(--primary);
        }

        .attachment-preview:hover img {
            transform: scale(1.1);
        }

        .attachment-preview:hover .overlay {
            opacity: 1;
        }

        .no-attachment {
            color: var(--text-muted);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.6rem;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 6px;
            border: 1px dashed var(--border-glass);
            width: max-content;
        }

        /* Filter Bar */
        .filter-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .search-wrapper {
            position: relative;
            flex: 1;
            min-width: 250px;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            background: var(--bg-glass-card);
            border: 1px solid var(--border-glass);
            border-radius: 0.75rem;
            color: var(--text-main);
            outline: none;
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
    </style>
</head>

<body>

    <div class="app-container">
        <!-- Sidebar -->
        <?php include './partials/sidebar_admin.php'; ?>


        <main class="main-content">
            <nav class="top-navbar"
                style="padding: 1rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <div class="mobile-toggle-wrapper" style="display: flex; align-items: center; gap: 1rem;">
                    <button class="icon-btn menu-toggle"><i class="fas fa-bars"></i></button>
                    <div class="page-title" style="margin: 0;">
                        <h2 class="animate-fade-in" style="margin: 0;">My Tickets</h2>
                        <p class="animate-fade-in-delay-1" style="margin: 0;">Track status and updates</p>
                    </div>
                </div>
                <div class="nav-actions animate-fade-in-delay-1" style="display: flex; align-items: center; gap: 1rem;">
                    <button class="icon-btn" id="theme-toggle"><i class="fas fa-moon"></i></button>
                    <div class="user-profile">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4f46e5&color=fff"
                            class="avatar" style="width: 40px; height: 40px; border-radius: 50%;">
                    </div>
                </div>
            </nav>

            <div class="filter-bar animate-fade-in-delay-2">
                <form action="track-all-issues.php" method="GET" style="display: contents;">
                    <div class="search-wrapper">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" class="search-input"
                            placeholder="Search by Ticket ID, Subject or User ID..."
                            value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>
                    <select name="status" class="form-select"
                        style="width: auto; padding: 0.75rem 2rem 0.75rem 1rem; border-radius: 0.75rem; background: var(--bg-glass-card); border: 1px solid var(--border-glass); color: var(--text-main); outline: none;">
                        <option value="all" <?php echo (isset($_GET['status']) && $_GET['status'] == 'all') ? 'selected' : ''; ?>>All Status</option>
                        <option value="open" <?php echo (isset($_GET['status']) && $_GET['status'] == 'open') ? 'selected' : ''; ?>>Open</option>
                        <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="resolved" <?php echo (isset($_GET['status']) && $_GET['status'] == 'resolved') ? 'selected' : ''; ?>>Resolved</option>
                        <option value="closed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'closed') ? 'selected' : ''; ?>>Closed</option>
                    </select>
                    <button type="submit" name="submit" class="btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </form>
            </div>

            <div class="glass-card table-container animate-fade-in-delay-2" style="padding: 0;">
                <table>
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Student ID</th>
                            <th>Subject</th>
                            <th>Category</th>
                            <th>Attachment</th>
                            <th>Date</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Pagination Logic
                        $results_per_page = 10;
                        if (isset($_GET['page']) && is_numeric($_GET['page'])) {
                            $page = (int) $_GET['page'];
                        } else {
                            $page = 1;
                        }

                        $offset = ($page - 1) * $results_per_page;

                        // Count Total Records for Pagination
                        $count_sql = "SELECT COUNT(*) AS total FROM `issues` $where_clause";
                        $count_result = mysqli_query($conn, $count_sql);
                        $count_row = mysqli_fetch_assoc($count_result);
                        $total_records = $count_row['total'];
                        $total_pages = ceil($total_records / $results_per_page);

                        // Fetch Records with Limit
                        $sql = "SELECT * FROM `issues` $where_clause ORDER BY `created_at` DESC LIMIT $offset, $results_per_page";
                        $result = mysqli_query($conn, $sql);

                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $issue_id = $row['id'];
                                $issue_user_id = isset($row['user_id']) ? $row['user_id'] : 'N/A';
                                $issue_subject = $row['subject'];
                                $issue_category = $row['category'];
                                // Format date nicely
                                $issue_date = date("d M, Y", strtotime($row['created_at']));
                                $issue_priority = strtolower($row['priority']);
                                $issue_status = strtolower($row['status']);

                                $issue_upvotes = isset($row['upvotes']) ? intval($row['upvotes']) : 0;
                                $upvote_badge = "";
                                if ($issue_upvotes > 0) {
                                    $upvote_badge = "<span style='margin-left: 8px; background: rgba(79, 70, 229, 0.15); color: #818cf8; font-size: 0.75rem; padding: 2px 8px; border-radius: 12px; white-space: nowrap;' title='{$issue_upvotes} students upvoted this issue'><i class='fas fa-arrow-up'></i> {$issue_upvotes}</span>";
                                }

                                // Determine Status Styling
                                $status_class = '';
                                $status_icon = '';

                                switch ($issue_status) {
                                    case 'open':
                                        $status_class = 'open';
                                        $status_icon = 'fa-circle-notch fa-spin';
                                        break;
                                    case 'pending':
                                        $status_class = 'pending';
                                        $status_icon = 'fa-clock';
                                        break;
                                    case 'resolved':
                                        $status_class = 'resolved';
                                        $status_icon = 'fa-check';
                                        break;
                                    case 'closed':
                                        $status_class = 'closed';
                                        $status_icon = 'fa-lock';
                                        break;
                                    default:
                                        $status_class = 'bg-secondary';
                                        $status_icon = 'fa-info-circle';
                                }

                                // Determine Priority Color
                                $priority_color = '#10b981'; // Default Low (Green)
                                if (strpos($issue_priority, 'high') !== false) {
                                    $priority_color = '#ef4444'; // Red
                                } elseif (strpos($issue_priority, 'medium') !== false) {
                                    $priority_color = '#f59e0b'; // Orange
                                }

                                // Capitalize for display
                                $display_priority = ucfirst($issue_priority);
                                $display_status = ucfirst($issue_status);

                                // --- BACKEND ---
                                // The DB stores attachment path as 'uploads/filename.ext'
                                $issue_image = isset($row['attachment']) ? $row['attachment'] : '';

                                $attachment_html = "";
                                if (!empty($issue_image) && $issue_image !== 'uploads/') {
                                    $attachment_html = "
                <a href='#' class='attachment-preview view-image-btn' data-img='{$issue_image}' title='View Uploaded Image'>
                    <img src='{$issue_image}' alt='Attachment'>
                    <div class='overlay'><i class='fas fa-eye'></i></div>
                </a>
            ";
                                } else {
                                    $attachment_html = "
                <span class='no-attachment' title='No image uploaded'>
                    <i class='fas fa-image' style='opacity:0.4'></i> N/A
                </span>
            ";
                                }

                                echo "<tr>
                                    <td>#{$issue_id}</td>
                                    <td>{$issue_user_id}</td>
                                    <td style='font-weight: 500;'>{$issue_subject} {$upvote_badge}</td>
                                    <td>{$issue_category}</td>
                                    <td>{$attachment_html}</td>
                                    <td>{$issue_date}</td>
                                    <td>
                                        <span class='priority-dot' style='background: {$priority_color};'></span> {$display_priority}
                                    </td>
                                    <td>
                                        <span class='status-badge {$status_class}'>
                                            <i class='fas {$status_icon}' style='font-size: 0.7em;'></i> {$display_status}
                                        </span>
                                    </td>
                                    <td><button class='action-btn update-status-btn' data-id='{$issue_id}' data-status='{$issue_status}' data-category='{$issue_category}' title='Update Status'><i class='fas fa-eye'></i></button></td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='9' style='text-align:center; padding: 2rem;'>No tickets found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <span>Showing <?php echo $offset + 1; ?> to
                            <?php echo min($offset + $results_per_page, $total_records); ?> of <?php echo $total_records; ?>
                            entries</span>
                        <div class="page-nums">
                            <!-- Previous Link -->
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>"
                                    class="page-link"><i class="fas fa-chevron-left"></i></a>
                                <?php
                            else: ?>
                                <div class="page-link" style="opacity: 0.5; cursor: default;"><i
                                        class="fas fa-chevron-left"></i></div>
                                <?php
                            endif; ?>

                            <!-- Page Numbers -->
                            <?php
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);

                            if ($start > 1) {
                                echo "<a href='?page=1&search=" . urlencode($search) . "&status=" . urlencode($status) . "' class='page-link'>1</a>";
                                if ($start > 2)
                                    echo '<span style="display:flex; align-items:center; padding:0 5px;">...</span>';
                            }

                            for ($i = $start; $i <= $end; $i++) {
                                $active = ($i == $page) ? 'active' : '';
                                echo "<a href='?page=$i&search=" . urlencode($search) . "&status=" . urlencode($status) . "' class='page-link $active'>$i</a>";
                            }

                            if ($end < $total_pages) {
                                if ($end < $total_pages - 1)
                                    echo '<span style="display:flex; align-items:center; padding:0 5px;">...</span>';
                                echo "<a href='?page=$total_pages&search=" . urlencode($search) . "&status=" . urlencode($status) . "' class='page-link'>$total_pages</a>";
                            }
                            ?>

                            <!-- Next Link -->
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>"
                                    class="page-link"><i class="fas fa-chevron-right"></i></a>
                                <?php
                            else: ?>
                                <div class="page-link" style="opacity: 0.5; cursor: default;"><i
                                        class="fas fa-chevron-right"></i></div>
                                <?php
                            endif; ?>
                        </div>
                    </div>
                    <?php
                endif; ?>
            </div>

            <!-- Image Modal -->
            <div id="imageModal" class="image-modal">
                <div class="modal-content-wrapper">
                    <span class="close-modal" id="closeModal">&times;</span>
                    <img class="modal-image" id="expandedImg" src="" alt="Full Screen Attachment">
                </div>
            </div>

            <!-- Status Update Modal -->
            <div id="statusModal" class="image-modal" style="align-items: center; justify-content: center;">
                <div class="glass-card" style="width: 400px; position: relative;">
                    <span class="close-modal" id="closeStatusModal"
                        style="top: 10px; right: 10px; z-index: 10;">&times;</span>
                    <h3 style="margin-bottom: 20px; font-family: 'Outfit', sans-serif;">Update Ticket Status</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="issue_id" id="modalIssueId">
                        <input type="hidden" name="modal_category" id="modalCategory">
                        <div class="input-group" style="margin-bottom: 1.5rem;">
                            <label
                                style="display: block; margin-bottom: 0.5rem; color: var(--text-muted); font-size: 0.9rem;">Status</label>
                            <select name="new_status" id="modalStatusSelect" required
                                style="width: 100%; border: 1px solid var(--border-glass); background: var(--bg-glass-card); border-radius: 0.75rem; padding: 0.75rem 1rem; color: var(--text-main); outline: none;">
                                <option value="open" style="color: black;">Open</option>
                                <option value="pending" style="color: black;">Pending</option>
                                <option value="resolved" style="color: black;">Resolved</option>
                                <option value="closed" style="color: black;">Closed</option>
                            </select>
                        </div>
                        <div style="display: flex; gap: 10px; margin-top: 1rem;">
                            <button type="submit" name="update_status" class="btn-primary"
                                style="flex: 1; justify-content: center;">
                                <i class="fas fa-save"></i> Save
                            </button>
                            <button type="submit" name="delete_status" class="btn-primary"
                                style="flex: 1; justify-content: center; background: #ef4444; border-color: #ef4444;"
                                onclick="return confirm('Are you sure you want to delete this ticket? This action cannot be undone.');">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                        <div style="display: flex; gap: 10px; margin-top: 1rem;">
                            <button type="submit" name="forward_email" class="btn-primary"
                                style="flex: 1; justify-content: center; background: #8b5cf6; border-color: #8b5cf6;"
                                title="Send details to Department Email">
                                <i class="fas fa-paper-plane"></i> Forward Mail
                            </button>
                        </div>
                    </form>
                </div>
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
        // Image Modal Logic
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById("imageModal");
            const expandedImg = document.getElementById("expandedImg");
            const closeModal = document.getElementById("closeModal");
            const viewBtns = document.querySelectorAll(".view-image-btn");

            // Open Modal
            viewBtns.forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    expandedImg.src = this.getAttribute('data-img');
                    modal.classList.add('show');
                });
            });

            // Close Modal via button
            closeModal.addEventListener('click', () => {
                modal.classList.remove('show');
                setTimeout(() => { expandedImg.src = ''; }, 300); // clear image after animation
            });

            // Close Modal via background click
            modal.addEventListener('click', (e) => {
                if (e.target === modal || e.target.classList.contains('modal-content-wrapper')) {
                    modal.classList.remove('show');
                    setTimeout(() => { expandedImg.src = ''; }, 300);
                }
            });

            // Close Modal via Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (modal.classList.contains('show')) {
                        modal.classList.remove('show');
                        setTimeout(() => { expandedImg.src = ''; }, 300);
                    }
                    if (statusModal.classList.contains('show')) {
                        statusModal.classList.remove('show');
                    }
                }
            });

            // Status Modal Logic
            const statusModal = document.getElementById("statusModal");
            const closeStatusModal = document.getElementById("closeStatusModal");
            const updateBtns = document.querySelectorAll(".update-status-btn");
            const modalIssueId = document.getElementById("modalIssueId");
            const modalCategory = document.getElementById("modalCategory");
            const modalStatusSelect = document.getElementById("modalStatusSelect");

            updateBtns.forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    modalIssueId.value = this.getAttribute('data-id');
                    modalCategory.value = this.getAttribute('data-category');
                    modalStatusSelect.value = this.getAttribute('data-status');
                    statusModal.classList.add('show');
                });
            });

            closeStatusModal.addEventListener('click', () => {
                statusModal.classList.remove('show');
            });

            statusModal.addEventListener('click', (e) => {
                if (e.target === statusModal) {
                    statusModal.classList.remove('show');
                }
            });
        });
    </script>
    <?php include 'partials/toast.php'; ?>
</body>

</html>