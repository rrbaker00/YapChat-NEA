<?php
$privateKey = file_get_contents('private_key.pem');
$publicKey = file_get_contents('public_key.pem');

$data = 'test message';
openssl_private_encrypt($data, $encrypted, $privateKey);
openssl_public_decrypt($encrypted, $decrypted, $publicKey);

if ($decrypted === $data) {
    echo "Keys match!";
} else {
    echo "Keys do NOT match!";
}
?>
