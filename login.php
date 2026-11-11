<?php
// Start the session
session_start();

// Pulling login details from the DB config
require_once 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve data from the login form
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Create a new database connection
    $conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

    // Check the database connection
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }

    // Prepare an SQL statement to prevent SQL injection
    $login_sql = "SELECT user_id, password FROM user_info WHERE username = ?";
    $stmt = mysqli_prepare($conn, $login_sql);

    if ($stmt) {
        // Bind parameters
        mysqli_stmt_bind_param($stmt, "s", $username);

        // Execute the statement
        mysqli_stmt_execute($stmt);

        // Get the result
        mysqli_stmt_store_result($stmt);

        // Check if the user exists
        if (mysqli_stmt_num_rows($stmt) == 1) {
            // Bind result variables
            mysqli_stmt_bind_result($stmt, $user_id, $hashed_password);
            mysqli_stmt_fetch($stmt);

            // Verify the password
            if (password_verify($password, $hashed_password)) {
                // Password is correct, start a new session
                session_start();
                $_SESSION["user_id"] = $user_id; // store user_id in session
                $_SESSION["username"] = $username; // Store username in session
                header("location: main.html");
                exit();
            } else {
                echo "Invalid password.";
            }
        } else {
            echo "No users found with that username.";
        }

        // Close the statement
        mysqli_stmt_close($stmt);
    } else {
        echo "Error preparing statement: " . mysqli_error($conn);
    }
    
    // Close the connection
    mysqli_close($conn);
}
?>