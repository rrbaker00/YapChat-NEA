<?php
// signup_process.php

session_start();

// Include the database configuration file
//require_once '/priv/db_config.php';

$DB_SERVER = "mysql-200-123.mysql.prositehosting.net";
$DB_USERNAME  = "rrbaker";
$DB_PASSWORD = "f3wqe4bjT86Dki-";
$DB_NAME = "YapChat_DB";

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and sanitize form data
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $check_password = $_POST['check_password'];
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);

    // Validate that passwords match
    if ($password !== $check_password) {
        echo "Passwords do not match.";
        exit;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email format.";
        exit;
    }

    // Hash the password securely
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Create a new database connection using the constants from db_config.php
    $conn = new mysqli($DB_SERVER, $DB_USERNAME, $DB_PASSWORD, $DB_NAME);

    // Check the database connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Prepare an SQL statement to prevent SQL injection
    $stmt = $conn->prepare("INSERT INTO user_info (username, password, firstname, lastname, email) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $hashed_password, $firstname, $lastname, $email);

    // Execute the statement
    if ($stmt->execute()) {
        echo "New account created successfully.";
        // redirect to login page
        header("Location: index.html");
        exit();
    } else {
        // Check for duplicate entries
        if ($conn->errno == 1062) { // Duplicate entry error code
            echo "Username or email already exists.";
        } else {
            echo "Error: nuh uh". $stmt->error;
        }
    }

    // Close the statement and connection
    $stmt->close();
    $conn->close();
} else {
    echo "Invalid request.";
}
?>

