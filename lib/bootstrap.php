<?php

declare(strict_types=1);

require_once __DIR__ . '/DataMapper.php';
require_once __DIR__ . '/PlayerResolver.php';
require_once __DIR__ . '/AhzClient.php';
require_once __DIR__ . '/waku.php';
require_once __DIR__ . '/helpers.php';

$config = require dirname(__DIR__) . '/config.php';

function app(): AhzClient
{
    static $client;
    if (!$client) {
        $client = new AhzClient(require dirname(__DIR__) . '/config.php');
    }
    return $client;
}
