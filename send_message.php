<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $group_id = intval($_POST['group_id']);
    $sender_id = $_SESSION['user_id'];
    $encryptedMessage = $_POST['message'];

    $conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if (!$conn) {
        echo json_encode(['error' => 'Database connection failed']);
        exit;
    }

    // Load the private key from a predefined constant or variable
    $privateKeyPath = 'private_key.pem';

    $privateKey = file_get_contents($privateKeyPath);
    $privateKeyResource = openssl_pkey_get_private($privateKey);
    if (!$privateKeyResource) {
        die("Failed to load private key: " . openssl_error_string());
    }


    // Decrypt the message with RSA-OAEP padding
    $decryptedMessage = '';
    // Ensure that the encrypted message is base64-decoded before passing to openssl_private_decrypt
    $encryptedMessage = base64_decode($encryptedMessage);
    if (!openssl_private_decrypt($encryptedMessage, $decryptedMessage, $privateKeyResource, OPENSSL_PKCS1_OAEP_PADDING)) {
        echo json_encode(['error' => 'Something went wrong'. openssl_error_string()]);
    }

    // Convert the decrypted message encoding if needed
    $decryptedMessage = mb_convert_encoding($decryptedMessage, 'UTF-8', 'UTF-8');

    // Prepare the SQL statement to insert the decrypted message into the database
    $sql = "INSERT INTO msgs (group_id, sender_id, message) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        // Bind the values to the SQL statement
        mysqli_stmt_bind_param($stmt, "iis", $group_id, $sender_id, $decryptedMessage);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Something went wrong']);
    }
}