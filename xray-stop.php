<?php
header('Content-Type: text/plain; charset=utf-8');

$pidFile = __DIR__ . '/co/xray.pid';

if (!file_exists($pidFile)) {
    exit("pid file not found\n");
}

$pid = trim((string) file_get_contents($pidFile));
if ($pid === '') {
    @unlink($pidFile);
    exit("empty pid file\n");
}

exec('kill ' . escapeshellarg($pid) . ' 2>&1', $output, $returnCode);
@unlink($pidFile);

echo "stop return code: {$returnCode}\n";
echo implode("\n", $output) . "\n";
