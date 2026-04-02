<?php
declare(strict_types=1);

require_once __DIR__ . '/handlers.php';

header('Content-Type: text/plain; charset=utf-8');

$raw = file_get_contents('php://input');
if ($raw === false || trim($raw) === '') {
    http_response_code(200);
    echo "OK";
    exit;
}

$update = json_decode($raw, true);
if (!is_array($update)) {
    http_response_code(200);
    echo "INVALID_JSON";
    exit;
}

try {
    bot_handle_update($update);
    http_response_code(200);
    echo "OK";
} catch (Throwable $e) {
    http_response_code(200);
    echo "HANDLER_ERROR";
}
