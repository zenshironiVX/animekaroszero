<?php

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';

$config = require __DIR__ . '/config.php';
$route = $_GET['r'] ?? 'home';

if ($route === '' && isset($_SERVER['PATH_INFO'])) {
    $route = trim((string) $_SERVER['PATH_INFO'], '/') ?: 'home';
}

try {
    match ($route) {
        'home' => (function () use ($config) {
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $error = null;
            try {
                $data = app()->home($page, true);
            } catch (Throwable $e) {
                $data = ['latest' => ['items' => [], 'pagination' => []], 'synced_at' => gmdate('c')];
                $error = $e->getMessage();
            }
            require __DIR__ . '/templates/home.php';
        })(),

        'browse' => (function () use ($config) {
            $type = (int) ($_GET['type'] ?? 1);
            if ($type < 1 || $type > 3) {
                $type = 1;
            }
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $error = null;
            try {
                $data = app()->category($type, $page, true);
            } catch (Throwable $e) {
                $data = ['items' => [], 'pagination' => []];
                $error = $e->getMessage();
            }
            require __DIR__ . '/templates/browse.php';
        })(),

        'search' => (function () {
            $q = trim((string) ($_GET['q'] ?? ''));
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $error = null;
            $data = ['items' => [], 'pagination' => []];
            if ($q !== '') {
                try {
                    $data = app()->search($q, $page, true);
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            }
            require __DIR__ . '/templates/search.php';
        })(),

        'anime' => (function () {
            $id = (int) ($_GET['id'] ?? 0);
            $error = null;
            $anime = [];
            if ($id > 0) {
                try {
                    $anime = app()->anime($id, true);
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            } else {
                $error = 'ไม่พบรหัสอนิเมะ';
            }
            require __DIR__ . '/templates/anime.php';
        })(),

        'watch' => (function () {
            $animeId = (int) ($_GET['anime'] ?? 0);
            $listId = (int) ($_GET['ep'] ?? 0);
            $error = null;
            $ep = [];
            if ($animeId > 0 && $listId > 0) {
                try {
                    $ep = app()->episode($animeId, $listId, true);
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            } else {
                $error = 'ลิงก์ไม่ถูกต้อง';
            }
            require __DIR__ . '/templates/watch.php';
        })(),

        default => (function () {
            http_response_code(404);
            echo 'ไม่พบหน้า';
        })(),
    };
} catch (Throwable $e) {
    http_response_code(500);
    echo '<p class="alert-error">' . e($e->getMessage()) . '</p>';
}
