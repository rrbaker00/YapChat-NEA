<?php
session_start();
echo json_encode([
    "success" => true,
    "username" => $_SESSION['username']
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);