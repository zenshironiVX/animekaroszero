<?php

declare(strict_types=1);

/**
 * JSON API สำหรับเว็บอื่นเชื่อมต่อ (ดึงสดทุกครั้ง)
 * ตัวอย่าง: /api.php?path=home&page=1
 */
require __DIR__ . '/lib/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');

$path = trim((string) ($_GET['path'] ?? ''), '/');
$segments = $path !== '' ? explode('/', $path) : [];
$action = $segments[0] ?? 'health';

try {
    $client = app();
    $out = match ($action) {
        'health' => ['ok' => true, 'service' => 'Anime Hub PHP API', 'live' => true],
        'home' => ['ok' => true, 'data' => $client->home(max(1, (int) ($_GET['page'] ?? 1)), true)],
        'anime' => ['ok' => true, 'data' => $client->anime((int) ($segments[1] ?? $_GET['id'] ?? 0), true)],
        'episode' => ['ok' => true, 'data' => $client->episode(
            (int) ($segments[1] ?? $_GET['anime_id'] ?? 0),
            (int) ($segments[2] ?? $_GET['list_id'] ?? 0),
            true
        )],
        'search' => ['ok' => true, 'data' => $client->search((string) ($_GET['q'] ?? ''), max(1, (int) ($_GET['page'] ?? 1)), true)],
        'category' => ['ok' => true, 'data' => $client->category(
            (int) ($segments[1] ?? $_GET['type'] ?? 1),
            max(1, (int) ($_GET['page'] ?? 1)),
            true
        )],
        default => throw new InvalidArgumentException('Unknown path'),
    };
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    $code = $e instanceof RuntimeException && $e->getCode() >= 400 ? $e->getCode() : 500;
    http_response_code($code >= 400 ? $code : 500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
