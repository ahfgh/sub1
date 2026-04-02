<?php
header('Content-Type: text/plain; charset=utf-8');

$tests = [
    'getMe' => 'https://api.telegram.org',
    'botMe' => 'https://api.telegram.org/bot8655757222:AAFM-CbNwj0IDS1Uy3LW6CL_mgn4IGhipQ4/getMe',
];

foreach ($tests as $name => $url) {
    echo "=== TEST: {$name} ===\n";
    echo "URL: {$url}\n";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT => 'TelegramAccessTest/1.0',
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    if ($error) {
        echo "ERROR: {$error}\n\n";
        continue;
    }

    echo "HTTP CODE: {$httpCode}\n";
    echo "FINAL URL: {$finalUrl}\n";
    echo "RESPONSE:\n";
    echo mb_substr((string)$response, 0, 1000) . "\n\n";
}