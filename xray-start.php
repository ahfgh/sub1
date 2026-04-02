<?php
header('Content-Type: text/plain; charset=utf-8');

$binary = __DIR__ . '/co/co';
$config = __DIR__ . '/co/config.json';
$pidFile = __DIR__ . '/co/xray.pid';
$logFile = __DIR__ . '/co/xray.log';

if (!file_exists($binary)) {
    exit("xray binary not found: $binary\n");
}
if (!file_exists($config)) {
    exit("config not found: $config\n");
}

@chmod($binary, 0755);

if (file_exists($pidFile)) {
    $oldPid = trim((string) @file_get_contents($pidFile));
    if ($oldPid !== '') {
        echo "Xray may already be running. PID: {$oldPid}\n";
        echo "SOCKS5: 127.0.0.1:10808\n";
        echo "HTTP: 127.0.0.1:10809\n";
        exit;
    }
}

$cmd = 'nohup ' . escapeshellarg($binary) . ' run -c ' . escapeshellarg($config) .
       ' > ' . escapeshellarg($logFile) . ' 2>&1 & echo $!';
$output = [];
$returnCode = 0;
exec($cmd, $output, $returnCode);

$pid = trim($output[0] ?? '');

if ($returnCode !== 0 || $pid === '') {
    echo "failed to start xray\n";
    echo "return code: {$returnCode}\n";
    echo implode("\n", $output) . "\n";
    exit;
}

file_put_contents($pidFile, $pid);

echo "Xray started. PID: {$pid}\n";
echo "SOCKS5: 127.0.0.1:10808\n";
echo "HTTP: 127.0.0.1:10809\n";
echo "Config: {$config}\n";
