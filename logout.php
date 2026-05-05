<?php
session_start();
session_unset();
session_destroy();

session_start();
$_SESSION['toast'] = ['type' => 'success', 'msg' => 'You have been logged out successfully.'];
header("Location: index.php");
exit;
?>
