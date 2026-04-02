<?php
header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/config.php';

$token = BOT_TOKEN;
$webhookUrl = 'https://north-sub.click/bot/webhook.php';

$ch = curl_init("https://api.telegram.org/bot{$token}/setWebhook");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => ['url' => $webhookUrl],
    CURLOPT_TIMEOUT => 20,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_PROXY => BOT_PROXY_HOST . ':' . BOT_PROXY_PORT,
    CURLOPT_PROXYTYPE => BOT_PROXY_TYPE,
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
