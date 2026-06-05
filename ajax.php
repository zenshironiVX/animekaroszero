<?php

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$action = $_GET['action'] ?? 'home';

try {
    if ($action === 'home') {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $data = app()->home($page, true);
        $html = '';
        foreach ($data['latest']['items'] as $item) {
            $html .= render_tile($item);
        }
        echo json_encode([
            'ok' => true,
            'html' => $html,
            'total' => $data['latest']['pagination']['total'] ?? 0,
            'synced_at' => $data['synced_at'],
            'count' => count($data['latest']['items']),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'unknown action'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
