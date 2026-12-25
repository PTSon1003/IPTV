<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

$config = load_config();
$logo = (string)($config['logo'] ?? '');
$message = (string)($config['message'] ?? '');
$bongdaUrl = (string)($config['bongda_url'] ?? '');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

echo json_encode([
    'message' => $message,
    'logo' => $logo,
    'bongda_url' => $bongdaUrl,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
