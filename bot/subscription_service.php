<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/fetch.php';
require_once __DIR__ . '/helpers.php';

function bot_fetch_subscription_by_token(string $token): array
{
    $item = find_item_by_token($token);
    if (!$item) {
        return ['ok' => false, 'error' => 'لینک اشتراک پیدا نشد.'];
    }

    $remote = fetch_remote_content($item['source_url']);
    if (!$remote['ok']) {
        return ['ok' => false, 'error' => $remote['error'] ?? 'خطا در دریافت اطلاعات'];
    }

    $parsed = parse_subscription_data($remote['body'], $remote['content_type']);
    if (!($parsed['ok'] ?? false)) {
        return ['ok' => false, 'error' => $parsed['error'] ?? 'خطا در پردازش اطلاعات'];
    }

    return [
        'ok' => true,
        'item' => $item,
        'data' => $parsed['data'] ?? [],
    ];
}
