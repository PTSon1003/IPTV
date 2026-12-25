VIPTV PHP configuration server
===============================

Requirements:
- PHP 8.0+ (recommended PHP 8.1+)
- PHP extensions: fileinfo, json, session
- Web server must allow PHP to write to data/ and uploads/

Install:
1. Upload all files and folders to a directory on a PHP hosting account you control.
2. Make data/ and uploads/ writable by the PHP process (usually 755/775 depending on hosting).
3. Open https://YOUR-DOMAIN/PATH/admin.php
4. On first visit, create a strong admin password (12+ characters).
5. Log in, upload a PNG/JPG logo, enter the message and M3U URL, then save.
6. Test https://YOUR-DOMAIN/PATH/thongbao.php?api=1

API response fields intentionally match the observed app contract:
{
  "message": "...",
  "logo": "https://YOUR-DOMAIN/PATH/uploads/Logo11.png",
  "bongda_url": "https://..."
}

Notes:
- This package provides a separate server and admin page. It does NOT change the APK.
- To make an app use this server, only modify an APK you own or are authorized to modify/distribute, and point its existing configuration API URL to:
  https://YOUR-DOMAIN/PATH/thongbao.php?api=1
- Confirm that the app accepts HTTPS. If it is hard-coded to HTTP or enforces a specific host, additional authorized app-side changes may be needed.
- The API currently returns JSON regardless of the api query value, with the three observed keys.
- The uploaded logo URL is absolute and derived from the current request host/path. Use HTTPS hosting.
- Back up data/config.json and the uploads/ folder.
- Do not expose data/config.json or data/admin.hash. The included .htaccess protects Apache hosting; on Nginx, configure equivalent deny rules for /data/.
