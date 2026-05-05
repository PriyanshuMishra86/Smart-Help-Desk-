<?php
session_start();
include 'partials/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

$issue_id = isset($_POST['issue_id']) ? intval($_POST['issue_id']) : 0;
$user_id = $_SESSION['user_id'];

if ($issue_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid issue ID']);
    exit;
}

// Check if already upvoted
$sql_check = "SELECT id FROM ticket_upvotes WHERE issue_id = $issue_id AND user_id = '$user_id'";
$res_check = mysqli_query($conn, $sql_check);
if (mysqli_num_rows($res_check) > 0) {
    echo json_encode(['status' => 'error', 'message' => 'You have already upvoted this ticket.']);
    exit;
}

// Add upvote
$sql_insert = "INSERT INTO ticket_upvotes (issue_id, user_id) VALUES ($issue_id, '$user_id')";
if (mysqli_query($conn, $sql_insert)) {
    // Increment count
    $sql_update = "UPDATE issues SET upvotes = upvotes + 1 WHERE id = $issue_id";
    mysqli_query($conn, $sql_update);
    
    $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Ticket upvoted successfully!'];
    echo json_encode(['status' => 'success', 'message' => 'Upvoted successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
?>
