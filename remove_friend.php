<?php
session_start();
include 'db_config.php';

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if (!$conn) {
    die(json_encode(['error' => 'Database connection failed']));
}

// Ensure request_id is provided
if (!isset($_POST['request_id'])) {
    die(json_encode(['error' => 'Missing request_id']));
}

$request_id = intval($_POST['request_id']);

// Fetch the group_id and accepted status based on request_id
$sql = "
    SELECT gm.group_id, fr.accepted
    FROM friend_requests fr
    LEFT JOIN group_members gm ON fr.user_id = gm.user_id OR fr.friend_id = gm.user_id
    WHERE fr.request_id = ?
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $request_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$group = mysqli_fetch_assoc($result);

if (!$group) {
    die(json_encode(['error' => 'Friend request not found']));
}

$group_id = $group['group_id'];
$accepted = $group['accepted']; // Check if request was accepted

// If the friend request was accepted, delete related group data
if ($accepted == 1 && !empty($group_id)) {
    // Delete messages in the group
    $delete_msgs_sql = "DELETE FROM msgs WHERE group_id = ?";
    $stmt = mysqli_prepare($conn, $delete_msgs_sql);
    mysqli_stmt_bind_param($stmt, "i", $group_id);
    mysqli_stmt_execute($stmt);

    // Delete group members
    $delete_members_sql = "DELETE FROM group_members WHERE group_id = ?";
    $stmt = mysqli_prepare($conn, $delete_members_sql);
    mysqli_stmt_bind_param($stmt, "i", $group_id);
    mysqli_stmt_execute($stmt);

    // Delete the group itself
    $delete_group_sql = "DELETE FROM `groups` WHERE group_id = ?";
    $stmt = mysqli_prepare($conn, $delete_group_sql);
    mysqli_stmt_bind_param($stmt, "i", $group_id);
    mysqli_stmt_execute($stmt);
}

// Delete the friend request itself
$delete_request_sql = "DELETE FROM friend_requests WHERE request_id = ?";
$stmt = mysqli_prepare($conn, $delete_request_sql);
mysqli_stmt_bind_param($stmt, "i", $request_id);
mysqli_stmt_execute($stmt);

// Close statement and connection
mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode(['success' => 'Friend and associated chats removed successfully']);
?>
