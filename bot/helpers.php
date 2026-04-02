<?php
declare(strict_types=1);

function bot_extract_token_from_text(string $text): ?string
{
    $text = trim($text);

    if (preg_match('~(?:/sub/|token=)([a-f0-9]{16,128})~i', $text, $m)) {
        return strtolower($m[1]);
    }

    if (preg_match('~^[a-f0-9]{16,128}$~i', $text)) {
        return strtolower($text);
    }

    return null;
}

function bot_parse_size_to_mb(?string $value): ?float
{
    if ($value === null) return null;
    $text = strtoupper(trim($value));
    if ($text === '') return null;

    if (!preg_match('/([\d.]+)\s*(KB|MB|GB|B)/i', $text, $m)) {
        return null;
    }

    $num = (float)$m[1];
    $unit = strtoupper($m[2]);

    return match ($unit) {
        'GB' => $num * 1024,
        'MB' => $num,
        'KB' => $num / 1024,
        'B'  => $num / (1024 * 1024),
        default => null,
    };
}

function bot_normalize_config_name(?string $raw): string
{
    $raw = trim((string)$raw);
    if ($raw === '') return 'نامشخص';

    if (preg_match('/\b(VIP\d{1,8})\b/i', $raw, $m)) {
        return strtoupper($m[1]);
    }

    return preg_replace('/\s*-\s*North_VPN\s*$/i', '', $raw) ?: $raw;
}

function bot_status_text(array $info): string
{
    $name = bot_normalize_config_name($info['config_name'] ?? '');
    $remaining = (string)($info['remaining'] ?? 'نامشخص');
    $usage = (string)($info['usage'] ?? 'نامشخص');
    $expiry = (string)($info['expiry'] ?? 'نامشخص');
    $last = (string)($info['last_connection'] ?? 'نامشخص');

    return "📦 کانفیگ: {$name}\n"
        . "📉 باقی‌مانده: {$remaining}\n"
        . "📊 مصرف: {$usage}\n"
        . "📅 انقضا: {$expiry}\n"
        . "🕒 آخرین اتصال: {$last}";
}
