<?php
session_start();
require_once 'db_config.php';

header('Content-Type: application/json'); // Ensure JSON response

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Retrieve form data & sanitize input
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $check_password = $_POST['check_password'];
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $public_key = $_POST['public_key'];

    
    // Ensure passwords match
    if ($password !== $check_password) {
        echo json_encode(["status" => "error", "message" => "Passwords do not match."]);
        exit;
    }

    //  Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status" => "error", "message" => "Invalid email format."]);
        exit;
    }

    //  Connect to database
    $conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if (!$conn) {
        echo json_encode(["status" => "error", "message" => "Database connection failed."]);
        exit;
    }

    //  Check if username or email already exists
    $check_user_sql = "SELECT user_id FROM user_info WHERE username = ? OR email = ?";
    $check_stmt = mysqli_prepare($conn, $check_user_sql);
    if ($check_stmt) {
        mysqli_stmt_bind_param($check_stmt, "ss", $username, $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            echo json_encode(["status" => "error", "message" => "Username or Email already taken."]);
            mysqli_stmt_close($check_stmt);
            mysqli_close($conn);
            exit;
        }
        mysqli_stmt_close($check_stmt);
    }

    //  Hash password securely
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    //  Insert user into database
    $signup_sql = "INSERT INTO user_info (username, password, firstname, lastname, email, public_key) VALUES (?, ?, ?, ?, ?, ?)";
    $signup_stmt = mysqli_prepare($conn, $signup_sql);

    if ($signup_stmt) {
        mysqli_stmt_bind_param($signup_stmt, "ssssss", $username, $hashed_password, $firstname, $lastname, $email, $public_key);
        if (mysqli_stmt_execute($signup_stmt)) {
            echo json_encode(["status" => "success", "message" => "Signup successful!"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Signup failed. Database error."]);
        }
        mysqli_stmt_close($signup_stmt);
    } else {
        echo json_encode(["status" => "error", "message" => "Database error. Please try again later."]);
    }

    mysqli_close($conn);
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
}
