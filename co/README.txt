1) فایل config.json را داخل پوشه co آپلود کن.
2) فایل xray-start.php را در public_html بگذار و یک بار در مرورگر باز کن.
3) اگر پیام started دیدی، xray بالا آمده.
4) بعد فایل telegram-proxy-test.php را باز کن و جای PUT_BOT_TOKEN_HERE توکن بات خودت را بگذار.
5) اگر getMe جواب ok:true داد، یعنی تلگرام از طریق xray باز شده.
6) بعد از تست، فایل xray-stop.php هم برای توقف xray است.

نکته:
- binary شما باید همین مسیر باشد: /public_html/co/co
- config هم باید اینجا باشد: /public_html/co/config.json
