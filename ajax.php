<?php
/**
 * AJAX action router with strict allowlist, CSRF validation, and RBAC.
 */

ob_start();
require_once __DIR__ . '/includes/security.php';
sec_session_start();

$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

$publicActions = array('login', 'logout');
$adminActions = array(
    'save_settings',
    'save_category', 'delete_category',
    'save_type', 'delete_type',
    'save_supplier', 'delete_supplier',
    'save_product', 'delete_product',
    'save_receiving', 'delete_receiving',
    'save_customer', 'delete_customer',
    'save_expired', 'delete_expired',
    'delete_user',
);
$staffActions = array(
    'save_user',
    'chk_prod_availability',
    'save_sales', 'delete_sales',
);

$allActions = array_merge($publicActions, $adminActions, $staffActions);
if (!in_array($action, $allActions, true)) {
    http_response_code(400);
    echo '0';
    exit;
}

if (!in_array($action, $publicActions, true)) {
    sec_require_login(true);
}
if (in_array($action, $adminActions, true)) {
    sec_require_admin(true);
}

// Verify CSRF token on all POST state-changing endpoints
if ($action !== 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo '0';
        exit;
    }
    if (!sec_verify_csrf()) {
        http_response_code(403);
        echo json_encode(array('error' => 'Invalid or expired CSRF token'));
        exit;
    }
}

require_once __DIR__ . '/admin_class.php';
$crud = new Action();

try {
    $result = $crud->$action();
    if ($result !== null && $result !== '') {
        echo $result;
    }
} catch (D1Exception $ex) {
    error_log('[ajax:' . $action . '] ' . $ex->getMessage());
    http_response_code(500);
    echo '0';
} catch (Exception $ex) {
    error_log('[ajax:' . $action . '] ' . $ex->getMessage());
    http_response_code(500);
    echo '0';
}
