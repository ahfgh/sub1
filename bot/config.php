<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

const BOT_TOKEN = '8655757222:AAFM-CbNwj0IDS1Uy3LW6CL_mgn4IGhipQ4';
const BOT_USERNAME = 'v2north_inbot';
const BOT_MANAGER_USERNAME = 'north_admin2'; // without @
const BOT_MANAGER_TELEGRAM_ID = 0; // optional: set real numeric telegram id if you have it

const BOT_PROXY_HOST = '127.0.0.1';
const BOT_PROXY_PORT = 10808; // Xray socks5
const BOT_PROXY_TYPE = CURLPROXY_SOCKS5;

const BOT_DB_FILE = __DIR__ . '/bot.sqlite';
const BOT_DEFAULT_LOW_MB = 200.0;
const BOT_DEFAULT_CRITICAL_MB = 100.0;
const BOT_REQUEST_TIMEOUT = 20;

function bot_api_base(): string
{
    return 'https://api.telegram.org/bot' . BOT_TOKEN . '/';
}

function bot_is_manager(array $from): bool
{
    $id = (int)($from['id'] ?? 0);
    $username = strtolower((string)($from['username'] ?? ''));

    if (BOT_MANAGER_TELEGRAM_ID > 0 && $id === BOT_MANAGER_TELEGRAM_ID) {
        return true;
    }

    return $username !== '' && $username === strtolower(BOT_MANAGER_USERNAME);
}
