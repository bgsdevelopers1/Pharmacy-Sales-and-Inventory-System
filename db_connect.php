<?php
/**
 * Database bootstrap for Cloudflare D1 (SQLite over HTTPS).
 */

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/D1Client.php';
require_once __DIR__ . '/includes/security.php';

env_load();

if (!isset($conn) || !($conn instanceof D1Client)) {
    try {
        $conn = new D1Client();
    } catch (D1Exception $ex) {
        error_log('[D1 init error] ' . $ex->getMessage());
        if (php_sapi_name() !== 'cli' && !headers_sent()) {
            http_response_code(500);
        }
        exit('Database service is temporarily unavailable.');
    }
}
