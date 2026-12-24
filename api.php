<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$baseDir = __DIR__;
$dataDir = $baseDir . '/data';
$genDir  = $baseDir . '/g';
$dbFile  = $dataDir . '/gifts.json';

if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);
if (!is_dir($genDir))  mkdir($genDir, 0755, true);
if (!file_exists($dbFile)) file_put_contents($dbFile, '{}');

function sanitize_slug($raw) {
    $raw = strtolower(trim((string)$raw));
    $raw = preg_replace('/[^a-z0-9-_]+/', '-', $raw);
    $raw = trim($raw, '-');
    return substr($raw, 0, 64);
}

function load_db($dbFile) {
    $json = @file_get_contents($dbFile);
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $slug = sanitize_slug($_GET['slug'] ?? '');
    if ($slug === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Slug kosong']);
        exit;
    }
    $db = load_db($dbFile);
    if (!isset($db[$slug])) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Surat tidak ditemukan']);
        exit;
    }
    echo json_encode(['ok' => true, 'gift' => $db[$slug]]);
    exit;
}

if ($method === 'POST') {
    $rawBody = file_get_contents('php://input');
    $body = json_decode($rawBody, true);
    if (!is_array($body)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'JSON tidak valid']);
        exit;
    }

    $slug = sanitize_slug($body['slug'] ?? '');
    if ($slug === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Request slug tidak valid']);
        exit;
    }

    $db = load_db($dbFile);
    $record = $body;
    $record['slug'] = $slug;
    $record['updatedAt'] = gmdate('c');

    $db[$slug] = $record;
    file_put_contents($dbFile, json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $title = htmlspecialchars((string)($record['title'] ?? $record['scrollTitle'] ?? 'GiftSurat'), ENT_QUOTES, 'UTF-8');
    $safeSlugJson = json_encode($slug, JSON_UNESCAPED_UNICODE);
    $safeGiftJson = str_replace('<', '\\u003c', json_encode($record, JSON_UNESCAPED_UNICODE));

    $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$title} — GiftSurat</title>
  <script>
    window.__GIFT_DATA__ = {$safeGiftJson};
    try {
      localStorage.setItem('giftsurat_gift_' + {$safeSlugJson}, JSON.stringify(window.__GIFT_DATA__));
    } catch (e) {}
    window.location.replace('/#' + encodeURIComponent({$safeSlugJson}));
  </script>
</head>
<body>Mengalihkan ke surat...</body>
</html>
HTML;

    file_put_contents($genDir . '/' . $slug . '.html', $html);

    echo json_encode([
        'ok' => true,
        'slug' => $slug,
        'hashUrl' => 'https://giftsurat.my.id/#' . $slug,
        'filePath' => 'g/' . $slug . '.html',
        'gift' => $record
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method tidak diizinkan']);
