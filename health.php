<?php
/**
 * Health check endpoint for Render Docker health checks.
 * Pings Cloudflare D1 and returns HTTP 200 JSON when healthy.
 */

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/D1Client.php';

env_load();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    $d1 = new D1Client();
    if ($d1->ping()) {
        http_response_code(200);
        echo json_encode(array(
            'status'   => 'ok',
            'database' => 'connected',
        ));
        exit;
    }
    http_response_code(503);
    echo json_encode(array(
        'status'   => 'error',
        'database' => 'unreachable',
    ));
} catch (Exception $ex) {
    error_log('[health.php] ' . $ex->getMessage());
    http_response_code(503);
    echo json_encode(array(
        'status'   => 'error',
        'database' => 'disconnected',
    ));
}
