<?php
session_start();
include 'db_config.php'; // Database connection setup

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

//Check if request_id is provided
if (!isset($_POST['request_id'])) {
    echo json_encode(['error' => 'Request ID is required']);
    exit;
}

$request_id = intval($_POST['request_id']);

//Retrieve friend request details
$sql = "SELECT user_id, friend_id FROM friend_requests WHERE request_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $request_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$request = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$request) {
    echo json_encode(['error' => 'Invalid friend request']);
    exit;
}

$user_id = $request['user_id'];   // Sender of the request
$friend_id = $request['friend_id']; // Receiver (currently logged-in user)

//Accept the friend request
$sql = "UPDATE friend_requests SET accepted = 1 WHERE request_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $request_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

//Create a new group
$create_group_sql = "INSERT INTO `groups` VALUES (DEFAULT)";
mysqli_query($conn, $create_group_sql);
$group_id = mysqli_insert_id($conn);

// Add both users to the group_members table
$insert_members_sql = "INSERT INTO group_members (group_id, user_id) VALUES (?, ?)";
$stmt = mysqli_prepare($conn, $insert_members_sql);

mysqli_stmt_bind_param($stmt, "ii", $group_id, $user_id);
mysqli_stmt_execute($stmt);

mysqli_stmt_bind_param($stmt, "ii", $group_id, $friend_id);
mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);

echo json_encode(['success' => 'Friend request accepted and users added to group']);
mysqli_close($conn);
