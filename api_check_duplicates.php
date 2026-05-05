<?php
session_start();
include 'partials/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$query = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';

if (strlen($query) < 4) {
    echo json_encode(['status' => 'success', 'data' => []]);
    exit;
}

// Split query into words to find loose matches
$words = explode(" ", $query);
$sql_conditions = [];
foreach($words as $word) {
    if(strlen($word) > 3) {
        $sql_conditions[] = "subject LIKE '%$word%'";
    }
}

if(empty($sql_conditions)) {
    echo json_encode(['status' => 'success', 'data' => []]);
    exit;
}

$condition_string = implode(" OR ", $sql_conditions);

// Only fetch active tickets (not closed/resolved)
$sql = "SELECT id, subject, category, upvotes FROM issues WHERE status NOT IN ('Resolved', 'Closed') AND ($condition_string) ORDER BY upvotes DESC LIMIT 3";
$result = mysqli_query($conn, $sql);

$duplicates = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $duplicates[] = [
            'id' => $row['id'],
            'subject' => htmlspecialchars($row['subject']),
            'category' => htmlspecialchars($row['category']),
            'upvotes' => $row['upvotes']
        ];
    }
}

echo json_encode(['status' => 'success', 'data' => $duplicates]);
?>
