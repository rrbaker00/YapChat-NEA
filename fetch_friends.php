<?php
require 'db_config.php';

session_start();
$user_id = $_SESSION['user_id'];

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if (!$conn) {
    die(json_encode(["error" => "Database connection failed"]));
}

// Updated SQL query to include request_id
$sql = "
    SELECT fr.request_id, g.group_id, u.user_id, u.username, u.firstname, u.lastname
    FROM group_members gm
    JOIN `groups` g ON gm.group_id = g.group_id
    JOIN user_info u ON u.user_id = gm.user_id
    LEFT JOIN friend_requests fr ON (fr.user_id = u.user_id OR fr.friend_id = u.user_id)
    WHERE gm.group_id IN (
        SELECT group_id FROM group_members WHERE user_id = ?
    ) 
    AND u.user_id != ?
    AND fr.accepted = 1
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$friends = [];
while ($row = mysqli_fetch_assoc($result)) {
    $friends[] = [
        "request_id" => $row['request_id'],  // Now included
        "group_id" => $row['group_id'],
        "user_id" => $row['user_id'],
        "username" => $row['username'],
        "firstname" => $row['firstname'],
        "lastname" => $row['lastname']
    ];
}

$response = [
    "friends" => $friends,
    "session_variable" => $user_id
];

mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
