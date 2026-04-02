<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function bot_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . BOT_DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bot_users (
            chat_id INTEGER PRIMARY KEY,
            tg_user_id INTEGER NOT NULL DEFAULT 0,
            tg_username TEXT DEFAULT NULL,
            tg_name TEXT DEFAULT NULL,
            token TEXT DEFAULT NULL,
            role TEXT NOT NULL DEFAULT 'user',
            low_threshold_mb REAL NOT NULL DEFAULT 200,
            critical_threshold_mb REAL NOT NULL DEFAULT 100,
            usage_window_hours INTEGER DEFAULT NULL,
            usage_limit_mb REAL DEFAULT NULL,
            last_usage_value_mb REAL DEFAULT NULL,
            last_usage_checked_at TEXT DEFAULT NULL,
            last_notified_low_at TEXT DEFAULT NULL,
            last_notified_critical_at TEXT DEFAULT NULL,
            last_notified_exhausted_at TEXT DEFAULT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        );
    ");

    return $pdo;
}

function bot_user_find(int $chatId): ?array
{
    $st = bot_db()->prepare("SELECT * FROM bot_users WHERE chat_id = :chat_id LIMIT 1");
    $st->execute([':chat_id' => $chatId]);
    $row = $st->fetch();
    return $row ?: null;
}

function bot_user_upsert(array $user): array
{
    $pdo = bot_db();
    $existing = bot_user_find((int)$user['chat_id']);
    $now = gmdate('c');

    if ($existing) {
        $merged = array_merge($existing, $user, ['updated_at' => $now]);
        $st = $pdo->prepare("
            UPDATE bot_users SET
                tg_user_id = :tg_user_id,
                tg_username = :tg_username,
                tg_name = :tg_name,
                token = :token,
                role = :role,
                low_threshold_mb = :low_threshold_mb,
                critical_threshold_mb = :critical_threshold_mb,
                usage_window_hours = :usage_window_hours,
                usage_limit_mb = :usage_limit_mb,
                last_usage_value_mb = :last_usage_value_mb,
                last_usage_checked_at = :last_usage_checked_at,
                last_notified_low_at = :last_notified_low_at,
                last_notified_critical_at = :last_notified_critical_at,
                last_notified_exhausted_at = :last_notified_exhausted_at,
                updated_at = :updated_at
            WHERE chat_id = :chat_id
        ");
        $st->execute([
            ':chat_id' => $merged['chat_id'],
            ':tg_user_id' => $merged['tg_user_id'],
            ':tg_username' => $merged['tg_username'],
            ':tg_name' => $merged['tg_name'],
            ':token' => $merged['token'],
            ':role' => $merged['role'],
            ':low_threshold_mb' => $merged['low_threshold_mb'],
            ':critical_threshold_mb' => $merged['critical_threshold_mb'],
            ':usage_window_hours' => $merged['usage_window_hours'],
            ':usage_limit_mb' => $merged['usage_limit_mb'],
            ':last_usage_value_mb' => $merged['last_usage_value_mb'],
            ':last_usage_checked_at' => $merged['last_usage_checked_at'],
            ':last_notified_low_at' => $merged['last_notified_low_at'],
            ':last_notified_critical_at' => $merged['last_notified_critical_at'],
            ':last_notified_exhausted_at' => $merged['last_notified_exhausted_at'],
            ':updated_at' => $merged['updated_at'],
        ]);
        return bot_user_find((int)$user['chat_id']);
    }

    $row = [
        'chat_id' => (int)$user['chat_id'],
        'tg_user_id' => (int)($user['tg_user_id'] ?? 0),
        'tg_username' => (string)($user['tg_username'] ?? ''),
        'tg_name' => (string)($user['tg_name'] ?? ''),
        'token' => $user['token'] ?? null,
        'role' => (string)($user['role'] ?? 'user'),
        'low_threshold_mb' => (float)($user['low_threshold_mb'] ?? BOT_DEFAULT_LOW_MB),
        'critical_threshold_mb' => (float)($user['critical_threshold_mb'] ?? BOT_DEFAULT_CRITICAL_MB),
        'usage_window_hours' => $user['usage_window_hours'] ?? null,
        'usage_limit_mb' => $user['usage_limit_mb'] ?? null,
        'last_usage_value_mb' => $user['last_usage_value_mb'] ?? null,
        'last_usage_checked_at' => $user['last_usage_checked_at'] ?? null,
        'last_notified_low_at' => null,
        'last_notified_critical_at' => null,
        'last_notified_exhausted_at' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ];

    $st = $pdo->prepare("
        INSERT INTO bot_users (
            chat_id, tg_user_id, tg_username, tg_name, token, role,
            low_threshold_mb, critical_threshold_mb,
            usage_window_hours, usage_limit_mb,
            last_usage_value_mb, last_usage_checked_at,
            last_notified_low_at, last_notified_critical_at, last_notified_exhausted_at,
            created_at, updated_at
        ) VALUES (
            :chat_id, :tg_user_id, :tg_username, :tg_name, :token, :role,
            :low_threshold_mb, :critical_threshold_mb,
            :usage_window_hours, :usage_limit_mb,
            :last_usage_value_mb, :last_usage_checked_at,
            :last_notified_low_at, :last_notified_critical_at, :last_notified_exhausted_at,
            :created_at, :updated_at
        )
    ");
    $st->execute($row);
    return bot_user_find((int)$user['chat_id']);
}

function bot_all_users_with_token(): array
{
    $st = bot_db()->query("SELECT * FROM bot_users WHERE token IS NOT NULL AND token <> '' ORDER BY updated_at DESC");
    return $st->fetchAll() ?: [];
}
