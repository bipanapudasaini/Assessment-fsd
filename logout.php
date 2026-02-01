<?php
// public/logout.php
require_once '../config/db.php';

session_destroy();
$_SESSION['message'] = 'Logged out successfully';
$_SESSION['message_type'] = 'success';
header('Location: index.php');
exit();
?>