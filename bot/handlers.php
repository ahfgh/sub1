<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/telegram.php';
require_once __DIR__ . '/subscription_service.php';

function bot_handle_update(array $update): void
{
    $message = $update['message'] ?? $update['edited_message'] ?? null;
    if (!is_array($message)) {
        return;
    }

    $chatId = (int)($message['chat']['id'] ?? 0);
    $text = trim((string)($message['text'] ?? ''));
    $from = $message['from'] ?? [];
    if ($chatId <= 0 || $text === '') {
        return;
    }

    $role = bot_is_manager($from) ? 'manager' : 'user';
    $user = bot_user_upsert([
        'chat_id' => $chatId,
        'tg_user_id' => (int)($from['id'] ?? 0),
        'tg_username' => (string)($from['username'] ?? ''),
        'tg_name' => trim(((string)($from['first_name'] ?? '')) . ' ' . ((string)($from['last_name'] ?? ''))),
        'role' => $role,
    ]);

    $lower = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);

    if (str_starts_with($text, '/start')) {
        bot_send_message($chatId,
            "سلام 👋\n"
            . "لینک اشتراک خودت را بفرست یا از دکمه‌ها استفاده کن.\n\n"
            . "اگر مدیر باشی، امکان ساخت لینک جدید هم برایت فعال است.",
            bot_main_keyboard($role === 'manager')
        );
        return;
    }

    if (str_starts_with($text, '/help')) {
        bot_send_message($chatId,
            "دستورها:\n"
            . "/start\n"
            . "/status\n"
            . "/unlink\n"
            . "/alert 1 500  ← هشدار مصرف (ساعت/مگ)\n"
            . "/threshold 200 100 ← حجم کم / بحرانی\n"
            . "/create NAME URL ← فقط مدیر",
            bot_main_keyboard($role === 'manager')
        );
        return;
    }

    if ($text === '📊 وضعیت اشتراک' || str_starts_with($text, '/status')) {
        $token = (string)($user['token'] ?? '');
        if ($token === '') {
            bot_send_message($chatId, "اول لینک اشتراک خودت را بفرست.");
            return;
        }
        $result = bot_fetch_subscription_by_token($token);
        if (!$result['ok']) {
            bot_send_message($chatId, "خطا: " . $result['error']);
            return;
        }
        $info = $result['data'];
        $msg = bot_status_text($info);
        if (!empty($info['is_exhausted'])) {
            $msg .= "\n\n⚠️ حجم شما به پایان رسیده است.";
        } elseif (($info['remaining_mb'] ?? null) !== null && (float)$info['remaining_mb'] < 100) {
            $msg .= "\n\n⚠️ حجم باقی‌مانده شما زیر 100MB است.";
        }
        bot_send_message($chatId, $msg, bot_main_keyboard($role === 'manager'));
        return;
    }

    if ($text === '🔗 ثبت/تغییر لینک اشتراک' || str_starts_with($text, '/unlink')) {
        if (str_starts_with($text, '/unlink')) {
            bot_user_upsert(['chat_id' => $chatId, 'token' => null]);
            bot_send_message($chatId, "لینک اشتراک از حساب شما حذف شد.");
        } else {
            bot_send_message($chatId, "لینک اشتراک خودت را همینجا بفرست.\nمثال:\nhttps://your-domain.com/sub/xxxxxxxx");
        }
        return;
    }

    if ($text === '🔔 تنظیم هشدار مصرف') {
        bot_send_message($chatId, "فرمت تنظیم:\n/alert 1 500\nیعنی اگر در 1 ساعت بیشتر از 500MB مصرف شد، هشدار بده.");
        return;
    }

    if (preg_match('~^/alert\s+(\d{1,2})\s+(\d{1,5}(?:\.\d+)?)$~', $text, $m)) {
        $hours = max(1, min(24, (int)$m[1]));
        $mb = (float)$m[2];
        bot_user_upsert([
            'chat_id' => $chatId,
            'usage_window_hours' => $hours,
            'usage_limit_mb' => $mb,
        ]);
        bot_send_message($chatId, "هشدار مصرف تنظیم شد: اگر در {$hours} ساعت بیشتر از {$mb}MB مصرف شود، پیام می‌گیری.");
        return;
    }

    if ($text === '⚙️ تنظیم حجم کم') {
        bot_send_message($chatId, "فرمت تنظیم:\n/threshold 200 100\nیعنی زیر 200MB هشدار و زیر 100MB هشدار مهم.");
        return;
    }

    if (preg_match('~^/threshold\s+(\d{1,5}(?:\.\d+)?)\s+(\d{1,5}(?:\.\d+)?)$~', $text, $m)) {
        $low = (float)$m[1];
        $critical = (float)$m[2];
        bot_user_upsert([
            'chat_id' => $chatId,
            'low_threshold_mb' => $low,
            'critical_threshold_mb' => $critical,
        ]);
        bot_send_message($chatId, "آستانه‌ها ذخیره شد.\nزیر {$low}MB هشدار عادی\nزیر {$critical}MB هشدار مهم");
        return;
    }

    if ($role === 'manager' && ($text === '🛠 ساخت لینک جدید' || str_starts_with($text, '/create '))) {
        if ($text === '🛠 ساخت لینک جدید') {
            bot_send_message($chatId, "فرمت:\n/create ID لینک_اصلی");
            return;
        }

        if (preg_match('~^/create\s+(\S+)\s+(https?://\S+)$~u', $text, $m)) {
            $name = trim($m[1]);
            $sourceUrl = trim($m[2]);

            if (!is_valid_url($sourceUrl)) {
                bot_send_message($chatId, "لینک معتبر نیست.");
                return;
            }

            $item = upsert_item($name, $sourceUrl);
            $public = app_sub_url($item['token']);
            bot_send_message($chatId, "✅ لینک ساخته شد:\n" . $public);
            return;
        }

        bot_send_message($chatId, "فرمت درست نیست.\n/create ID لینک_اصلی");
        return;
    }

    $token = bot_extract_token_from_text($text);
    if ($token !== null) {
        if (!find_item_by_token($token)) {
            bot_send_message($chatId, "این لینک یا توکن در سیستم پیدا نشد.");
            return;
        }

        bot_user_upsert(['chat_id' => $chatId, 'token' => $token]);
        bot_send_message($chatId, "اشتراک شما ثبت شد ✅\nحالا از دکمه «📊 وضعیت اشتراک» استفاده کن.", bot_main_keyboard($role === 'manager'));
        return;
    }

    bot_send_message($chatId, "متوجه نشدم. /help را بزن یا لینک اشتراکت را بفرست.", bot_main_keyboard($role === 'manager'));
}
