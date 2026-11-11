<?php
session_start();
header('Content-Type: application/json');
include 'db_config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'User not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$group_id = intval($_GET['group_id']);

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Fetch recipient's public key (Base64 string)
$query = "SELECT public_key FROM user_info WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $public_key_base64);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (empty($public_key_base64)) {
    echo json_encode(['error' => 'Public key not found for recipient.']);
    exit;
}

// Convert Base64 to PEM format
$public_key_pem = "-----BEGIN PUBLIC KEY-----\n" .
    chunk_split($public_key_base64, 64, "\n") .
    "-----END PUBLIC KEY-----\n";

// Load the public key
$public_key = openssl_pkey_get_public($public_key_pem);
if (!$public_key) {
    echo json_encode(['error' => 'Failed to load recipient public key.']);
    exit;
}

// Fetch messages
$sql = "SELECT m.sender_id, u.username, m.message, m.timestamp FROM msgs m
        JOIN user_info u ON m.sender_id = u.user_id WHERE m.group_id = ? ORDER BY m.timestamp ASC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $group_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$messages = [];

$MAX_RSA_SIZE = 190; // RSA-2048 OAEP safe max message length

while ($row = mysqli_fetch_assoc($result)) {
    $plain_text_message = $row['message'];

    // Restrict message size
    if (strlen($plain_text_message) > $MAX_RSA_SIZE) {
        $plain_text_message = substr($plain_text_message, 0, $MAX_RSA_SIZE);
    }

    // Encrypt message using the PEM key
    $encrypted_message = '';
    if (!openssl_public_encrypt($plain_text_message, $encrypted_message, $public_key, OPENSSL_PKCS1_OAEP_PADDING)) {
        echo json_encode(['error' => 'Encryption failed: ' . openssl_error_string()]);
        exit;
    }

    // Convert encrypted message to Base64
    $encrypted_message_base64 = str_replace(["\r", "\n"], '', base64_encode($encrypted_message));

    $messages[] = [
        'sender_id' => $row['sender_id'],
        'username' => $row['username'],
        'message' => $encrypted_message_base64,
        'timestamp' => $row['timestamp']
    ];
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode($messages);
