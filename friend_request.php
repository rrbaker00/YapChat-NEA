<?php
session_start();
require_once 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_friend = trim($_POST['new_friend']);
    $user_id = $_SESSION['user_id'];

    if ($new_friend == $_SESSION['username']) {
        echo "<script>alert('ERROR: You cannot send a request to yourself.'); window.location.href='add_friend.php';</script>";
        exit();
    }

    $conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if (!$conn) {
        error_log("Database connection failed: " . mysqli_connect_error());
        echo "<script>alert('Database connection failed. Please try again later.'); window.location.href='add_friend.php';</script>";
        exit();
    }

    $fetch_id_sql = "SELECT user_id FROM user_info WHERE username = ?";
    $id_stmt = mysqli_prepare($conn, $fetch_id_sql);

    if ($id_stmt) {
        mysqli_stmt_bind_param($id_stmt, "s", $new_friend);
        mysqli_stmt_execute($id_stmt);
        mysqli_stmt_store_result($id_stmt);

        if (mysqli_stmt_num_rows($id_stmt) == 1) {
            mysqli_stmt_bind_result($id_stmt, $friend_id);
            mysqli_stmt_fetch($id_stmt);

            $request_sql = "INSERT INTO friend_requests (user_id, friend_id) VALUES (?, ?)";
            $request_stmt = mysqli_prepare($conn, $request_sql);

            if ($request_stmt) {
                mysqli_stmt_bind_param($request_stmt, "ii", $user_id, $friend_id);

                if (mysqli_stmt_execute($request_stmt)) {
                    echo "<script>alert('Friend request sent successfully!'); window.location.href='add_friend.php';</script>";
                    exit();
                } else {
                    if (mysqli_errno($conn) == 1062) {
                        echo "<script>alert('Friend request already sent.'); window.location.href='add_friend.php';</script>";
                    } else {
                        error_log("Insert error: " . mysqli_stmt_error($request_stmt));
                        echo "<script>alert('An error occurred. Please try again.'); window.location.href='add_friend.php';</script>";
                    }
                }
                mysqli_stmt_close($request_stmt);
            } else {
                error_log("Error preparing request statement: " . mysqli_error($conn));
                echo "<script>alert('An error occurred. Please try again.'); window.location.href='add_friend.php';</script>";
            }
        } else {
            echo "<script>alert('No users found with that username.'); window.location.href='add_friend.php';</script>";
        }
        mysqli_stmt_close($id_stmt);
    } else {
        error_log("Error preparing fetch statement: " . mysqli_error($conn));
        echo "<script>alert('An error occurred. Please try again.'); window.location.href='add_friend.php';</script>";
    }

    mysqli_close($conn);
} else {
    echo "<script>alert('Invalid request.'); window.location.href='add_friend.php';</script>";
}
