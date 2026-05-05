<?php

session_start();
// DataBase Connnection 
include "partials/db_connect.php";


// Add New Student
if (isset($_POST['submit'])) {
    $user_id = $_POST['user_id'];
    $user_name = $_POST['user_name'];
    $user_email = $_POST['user_email'];
    $user_pass = $_POST['user_pass'];
    $department = $_POST['department'];
    $year = $_POST['year'];

    $sql = "INSERT INTO `users` (`user_id`, `user_name`, `user_email`, `department`, `Year`, `user_pass`) VALUES ('$user_id', '$user_name', '$user_email', '$department', '$year', '$user_pass')";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Student added successfully'];
        header("Location: admin-students.php");
        exit;
    } else {
        $_SESSION['toast'] = ['type' => 'error', 'msg' => 'Error: ' . mysqli_error($conn)];
        header("Location: admin-students.php");
        exit;
    }
}


// Update Student
if (isset($_POST['edit_submit'])) {
    $edit_user_id = $_POST['user_id'];
    $edit_user_name = $_POST['user_name'];
    $edit_user_email = $_POST['user_email'];
    $edit_department = $_POST['department'];
    $edit_year = $_POST['year'];
    $edit_user_pass = $_POST['user_pass'];

    if (!empty($edit_user_pass)) {
        $sql = "UPDATE `users` SET `user_name` = '$edit_user_name', `user_email` = '$edit_user_email', `department` = '$edit_department', `Year` = '$edit_year', `user_pass` = '$edit_user_pass' WHERE `user_id` = '$edit_user_id'";
    } else {
        $sql = "UPDATE `users` SET `user_name` = '$edit_user_name', `user_email` = '$edit_user_email', `department` = '$edit_department', `Year` = '$edit_year' WHERE `user_id` = '$edit_user_id'";
    }

    $result = mysqli_query($conn, $sql);
    if ($result) {
        $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Student updated successfully'];
        header("Location: admin-students.php");
        exit;
    } else {
        $_SESSION['toast'] = ['type' => 'error', 'msg' => 'Error: ' . mysqli_error($conn)];
        header("Location: admin-students.php");
        exit;
    }
}


// Delete Student
if (isset($_POST['delete_submit'])) {
    $delete_user_id = $_POST['user_id'];

    $sql = "DELETE FROM `users` WHERE `user_id` = '$delete_user_id'";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Student deleted successfully'];
        header("Location: admin-students.php");
        exit;
    } else {
        $_SESSION['toast'] = ['type' => 'error', 'msg' => 'Error: ' . mysqli_error($conn)];
        header("Location: admin-students.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Admin Panel</title>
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
                        <h2 class="animate-fade-in">Manage Students</h2>
                        <p class="animate-fade-in-delay-1">View and manage student database</p>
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

            <!-- Actions Bar -->
            <div class="glass-card animate-fade-in-delay-1" style="margin-bottom: 2rem; padding: 1rem;">
                <div style="display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                    <form method="GET" action="" style="flex: 1; min-width: 250px; position: relative;">
                        <!-- Using explicit variable lookup to retain value after searching -->
                        <input type="text" name="search" id="studentSearch" placeholder="Search students..."
                            value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
                            style="width: 100%; padding: 0.75rem 1rem 0.75rem 2.5rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        <button type="submit"
                            style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); background: none; border: none; cursor: pointer; padding: 0;"><i
                                class="fas fa-search"></i></button>
                    </form>
                    <button type="button" class="btn-primary" onclick="openModal()">
                        <i class="fas fa-plus"></i> Add Student
                    </button>
                </div>
            </div>

            <!-- Students Table -->
            <div class="glass-card table-responsive animate-fade-in-delay-2" style="padding: 0;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="border-bottom: 1px solid var(--border-glass);">
                        <tr>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">ID</th>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">Name</th>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">Department</th>
                            <th style="padding: 1rem; text-align: left; color: var(--text-muted);">Year</th>
                            <th style="padding: 1rem; text-align: center; color: var(--text-muted);">Action</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php

                        // Fetching the Students Data From Databse.
                        $sql = "SELECT * FROM `users` WHERE user_role = 'student'";

                        if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
                            $search = mysqli_real_escape_string($conn, $_GET['search']);
                            $sql = "SELECT * FROM `users` WHERE user_role = 'student' AND (user_name LIKE '%$search%' OR user_id LIKE '%$search%' OR department LIKE '%$search%')";
                        }

                        $result = mysqli_query($conn, $sql);

                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $user_id = $row['user_id'];
                                $user_name = $row['user_name'];
                                $user_email = $row['user_email'];
                                $department = $row['department'];
                                $year = $row['Year'];

                                $name_parts = explode(' ', trim($user_name));
                                $initials = strtoupper(substr($name_parts[0], 0, 1));
                                if (count($name_parts) > 1) {
                                    $last = end($name_parts);
                                    $initials .= strtoupper(substr($last, 0, 1));
                                }

                                echo '<tr style="border-bottom: 1px solid var(--border-glass);">
                            <td style="padding: 1rem;">' . $user_id . '</td>
                            <td style="padding: 1rem;">
                                <div class="user-cell">
                                    <div class="user-avatar-sm" style="background: var(--primary);">' . $initials . '</div>
                                    <div>
                                        <div style="font-weight: 500;">' . $user_name . '</div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);">' . $user_email . '</div>
                                    </div>
                                </div>
                            </td>
                            
                            <td style="padding: 1rem;">' . $department . '</td>
                            <td style="padding: 1rem;"><span
                                    style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">' . $year . '</span>
                            </td>
                            <td style="padding: 1rem; text-align: right; display: flex; justify-content: space-around;">
                                <button class="icon-btn" style="width: 32px; height: 32px;" onclick="openEditModal(\'' . htmlspecialchars($user_id, ENT_QUOTES) . '\', \'' . htmlspecialchars($user_name, ENT_QUOTES) . '\', \'' . htmlspecialchars($user_email, ENT_QUOTES) . '\', \'' . htmlspecialchars($department, ENT_QUOTES) . '\', \'' . htmlspecialchars($year, ENT_QUOTES) . '\')"><i
                                        class="fas fa-edit"></i></button>
                                <button class="icon-btn" style="width: 32px; height: 32px; color: #ef4444;" onclick="openDeleteModal(\'' . htmlspecialchars($user_id, ENT_QUOTES) . '\')"><i
                                        class="fas fa-trash"></i></button>
                            </td>
                        </tr>';
                            }
                        } else {
                            echo '<tr><td colspan="5" style="padding: 2rem; text-align: center; color: var(--text-muted); font-weight: 500;">No Student Found</td></tr>';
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

    <!-- Add Student Modal -->
    <div id="addStudentModal" class="modal">
        <div class="glass-card modal-content">
            <div class="modal-header">
                <h3>Add New Student</h3>
                <button class="icon-btn" onclick="closeModal()"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="admin-students.php">
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">User ID</label>
                    <input type="text" name="user_id" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Full Name</label>
                    <input type="text" name="user_name" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Email</label>
                    <input type="email" name="user_email" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                </div>
                <div class="priyanshu-custom-select" style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Department</label>
                    <select name="department" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        <option value="">Select Department</option>
                        <option value="Computer Science">Computer Science</option>
                        <option value="Engineering">Engineering</option>
                        <option value="Arts">Arts</option>
                        <option value="Architecture">Architecture</option>
                        <option value="Biology">Biology</option>
                    </select>
                </div>
                <div class="priyanshu-custom-select" style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Year</label>
                    <select name="year" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        <option value="">Select Year</option>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                    </select>
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Password</label>
                    <input type="password" name="user_pass" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                </div>
                <button type="submit" name="submit" class="btn-primary add-student-custom" style="width: 100%;">Create
                    Account</button>
            </form>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div id="editStudentModal" class="modal">
        <div class="glass-card modal-content">
            <div class="modal-header">
                <h3>Edit Student</h3>
                <button class="icon-btn" onclick="closeEditModal()"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="admin-students.php">
                <input type="hidden" name="user_id" id="edit_user_id">

                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Full Name</label>
                    <input type="text" name="user_name" id="edit_user_name" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Email</label>
                    <input type="email" name="user_email" id="edit_user_email" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                </div>
                <div class="priyanshu-custom-select" style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Department</label>
                    <select name="department" id="edit_department" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        <option value="">Select Department</option>
                        <option value="Computer Science">Computer Science</option>
                        <option value="Engineering">Engineering</option>
                        <option value="Arts">Arts</option>
                        <option value="Architecture">Architecture</option>
                        <option value="Biology">Biology</option>
                    </select>
                </div>
                <div class="priyanshu-custom-select" style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Year</label>
                    <select name="year" id="edit_year" required
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                        <option value="">Select Year</option>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                    </select>
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Password (Leave blank to
                        keep current)</label>
                    <input type="password" name="user_pass"
                        style="width: 100%; padding: 0.75rem; background: rgba(255,255,255,0.05); border: 1px solid var(--border-glass); border-radius: 0.5rem; color: var(--text-main); outline: none;">
                </div>
                <button type="submit" name="edit_submit" class="btn-primary add-student-custom"
                    style="width: 100%;">Update Student</button>
            </form>
        </div>
    </div>

    <!-- Delete Student Modal -->
    <div id="deleteStudentModal" class="modal">
        <div class="glass-card modal-content" style="max-width: 400px; text-align: center;">
            <div class="modal-header" style="justify-content: center; border-bottom: none;">
                <h3 style="color: #ef4444;">Delete Student</h3>
            </div>
            <p style="margin-bottom: 1.5rem; color: var(--text-muted);">Are you sure you want to delete this student?
                This action cannot be undone.</p>
            <form method="POST" action="admin-students.php">
                <input type="hidden" name="user_id" id="delete_user_id">

                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <button type="button" class="btn-primary"
                        style="background: transparent; border: 1px solid var(--border-glass);"
                        onclick="closeDeleteModal()">Cancel</button>
                    <button type="submit" name="delete_submit" class="btn-primary"
                        style="background: #ef4444; border: 1px solid #ef4444;">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/script.js?v=<?php echo time(); ?>"></script>
    <?php include 'partials/toast.php'; ?>
</body>

</html>