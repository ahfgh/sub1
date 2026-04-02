<?php
header('Content-Type: text/plain; charset=utf-8');

$token = 'توکن-جدید-ربات';

$ch = curl_init("https://api.telegram.org/bot{$token}/getWebhookInfo");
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
curl_close($ch);

if ($error) {
    echo "ERROR: $error\n";
} else {
    echo $response;
}