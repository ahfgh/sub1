<?php
header('Content-Type: text/plain; charset=utf-8');

$url = 'https://api.telegram.org/bot8655757222:AAFM-CbNwj0IDS1Uy3LW6CL_mgn4IGhipQ4/getMe';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_PROXY => '127.0.0.1:10808',
    CURLOPT_PROXYTYPE => CURLPROXY_SOCKS5,
]);
$response = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($error) {
    echo "ERROR: $error\n";
} else {
    echo "HTTP CODE: $httpCode\n\n";
    echo $response;
}