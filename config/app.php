<?php

declare(strict_types=1);

$isBuiltInServer = in_array(($_SERVER['SERVER_PORT'] ?? ''), ['8080', '8090'], true);

return [
    'name' => 'Smartly Allocated Seat',
    'institution' => 'University of Lay Adventists of Kigali',
    'base_url' => $isBuiltInServer ? '/index.php' : '/smartly-allocated-seat/public/index.php',
    'asset_url' => $isBuiltInServer ? '' : '/smartly-allocated-seat/public',
];
