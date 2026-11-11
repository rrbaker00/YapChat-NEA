<?php
require_once 'db_config.php';
// Return the public key in a JSON response with a success flag
echo json_encode([
    "success" => true,
    "public_key" => PUBLIC_KEY
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
