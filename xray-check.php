<?php
header('Content-Type: text/plain; charset=utf-8');

$binary = __DIR__ . '/co/co'; // مسیر جدید فایل xray

// بررسی اینکه فایل xray وجود دارد یا نه
if (!file_exists($binary)) {
    exit("Binary not found: {$binary}\n");
}

// تغییر دادن مجوز فایل به 755
@chmod($binary, 0755);

// بررسی اینکه آیا فایل قابل اجراست یا نه
echo "Binary: {$binary}\n";
echo "Exists: " . (file_exists($binary) ? 'yes' : 'no') . "\n";
echo "Executable: " . (is_executable($binary) ? 'yes' : 'no') . "\n\n";

// اجرای دستور نسخه xray
$cmd = escapeshellarg($binary) . ' version 2>&1';
echo "CMD: {$cmd}\n\n";

$output = [];
$returnCode = 0;
exec($cmd, $output, $returnCode);

// نمایش کد بازگشتی و خروجی
echo "Return code: {$returnCode}\n\n";
echo "Output:\n";
echo implode("\n", $output);
echo "\n";
?>