<?php
declare(strict_types=1);

require_once __DIR__ . '/handlers.php';
require_once __DIR__ . '/telegram.php';

$offsetFile = __DIR__ . '/poll.offset';
$offset = file_exists($offsetFile) ? (int)trim((string)file_get_contents($offsetFile)) : 0;

$response = bot_api_request('getUpdates', [
    'offset' => $offset,
    'timeout' => 1,
    'allowed_updates' => json_encode(['message', 'edited_message']),
]);

header('Content-Type: text/plain; charset=utf-8');

if (!($response['ok'] ?? false)) {
    echo "getUpdates failed\n";
    var_export($response);
    exit;
}

$results = $response['result'] ?? [];
foreach ($results as $update) {
    bot_handle_update($update);
    $offset = max($offset, ((int)($update['update_id'] ?? 0)) + 1);
}

file_put_contents($offsetFile, (string)$offset);
echo "OK\nProcessed: " . count($results) . "\nOffset: " . $offset;
