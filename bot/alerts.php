<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/subscription_service.php';
require_once __DIR__ . '/telegram.php';

header('Content-Type: text/plain; charset=utf-8');

$users = bot_all_users_with_token();
$now = time();
$count = 0;

foreach ($users as $user) {
    $chatId = (int)$user['chat_id'];
    $token = (string)$user['token'];
    if ($chatId <= 0 || $token === '') continue;

    $result = bot_fetch_subscription_by_token($token);
    if (!$result['ok']) continue;

    $info = $result['data'];
    $remainingMb = isset($info['remaining_mb']) ? (float)$info['remaining_mb'] : null;

    // exhausted
    if (!empty($info['is_exhausted']) && empty($user['last_notified_exhausted_at'])) {
        bot_send_message($chatId,
            "⛔️ حجم شما تمام شده است.\n"
            . ($info['support_message'] ?? SUPPORT_MESSAGE)
            . "\n\n" . SUPPORT_TELEGRAM_URL . "\n" . SUPPORT_CHAT_URL
        );
        bot_user_upsert(['chat_id' => $chatId, 'last_notified_exhausted_at' => gmdate('c')]);
        $count++;
        continue;
    }

    // critical
    if ($remainingMb !== null && $remainingMb < (float)$user['critical_threshold_mb'] && empty($user['last_notified_critical_at'])) {
        bot_send_message($chatId, "⚠️ هشدار مهم: حجم باقی‌مانده شما زیر " . $user['critical_threshold_mb'] . "MB است.");
        bot_user_upsert(['chat_id' => $chatId, 'last_notified_critical_at' => gmdate('c')]);
        $count++;
    }

    // low
    if ($remainingMb !== null && $remainingMb < (float)$user['low_threshold_mb'] && empty($user['last_notified_low_at'])) {
        bot_send_message($chatId, "📢 هشدار: حجم باقی‌مانده شما زیر " . $user['low_threshold_mb'] . "MB است.");
        bot_user_upsert(['chat_id' => $chatId, 'last_notified_low_at' => gmdate('c')]);
        $count++;
    }

    // usage window
    $usageWindow = isset($user['usage_window_hours']) ? (int)$user['usage_window_hours'] : 0;
    $usageLimit = isset($user['usage_limit_mb']) ? (float)$user['usage_limit_mb'] : 0.0;
    $usageMb = bot_parse_size_to_mb((string)($info['usage'] ?? ''));

    if ($usageWindow > 0 && $usageLimit > 0 && $usageMb !== null) {
        $lastCheckedAt = !empty($user['last_usage_checked_at']) ? strtotime((string)$user['last_usage_checked_at']) : false;
        $lastUsageVal = isset($user['last_usage_value_mb']) ? (float)$user['last_usage_value_mb'] : null;

        if ($lastCheckedAt !== false && $lastUsageVal !== null) {
            $hours = ($now - $lastCheckedAt) / 3600;
            if ($hours >= $usageWindow) {
                $delta = max(0, $usageMb - $lastUsageVal);
                if ($delta >= $usageLimit) {
                    bot_send_message($chatId, "📈 هشدار مصرف: در {$usageWindow} ساعت گذشته حدود " . round($delta, 2) . "MB مصرف شده است.");
                    $count++;
                }
                bot_user_upsert([
                    'chat_id' => $chatId,
                    'last_usage_value_mb' => $usageMb,
                    'last_usage_checked_at' => gmdate('c'),
                ]);
            }
        } else {
            bot_user_upsert([
                'chat_id' => $chatId,
                'last_usage_value_mb' => $usageMb,
                'last_usage_checked_at' => gmdate('c'),
            ]);
        }
    }
}

echo "Alerts done. Sent: {$count}\n";
