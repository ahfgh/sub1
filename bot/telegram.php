<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function bot_api_request(string $method, array $params = []): array
{
    $url = bot_api_base() . $method;

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => BOT_REQUEST_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_PROXY => BOT_PROXY_HOST . ':' . BOT_PROXY_PORT,
        CURLOPT_PROXYTYPE => BOT_PROXY_TYPE,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $params,
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error !== '') {
        return ['ok' => false, 'error' => $error, 'http_code' => $httpCode];
    }

    $decoded = json_decode((string)$response, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'error' => 'invalid telegram response', 'http_code' => $httpCode, 'raw' => $response];
    }

    return $decoded + ['http_code' => $httpCode];
}

function bot_send_message(int $chatId, string $text, ?array $keyboard = null): array
{
    $params = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
    ];

    if ($keyboard !== null) {
        $params['reply_markup'] = json_encode($keyboard, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    return bot_api_request('sendMessage', $params);
}

function bot_main_keyboard(bool $isManager = false): array
{
    $rows = [
        [['text' => '📊 وضعیت اشتراک']],
        [['text' => '🔔 تنظیم هشدار مصرف'], ['text' => '⚙️ تنظیم حجم کم']],
        [['text' => '🔗 ثبت/تغییر لینک اشتراک']],
    ];

    if ($isManager) {
        $rows[] = [['text' => '🛠 ساخت لینک جدید']];
    }

    return [
        'keyboard' => $rows,
        'resize_keyboard' => true,
        'persistent' => true,
    ];
}
