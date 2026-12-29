<?php
/**
 * Security helpers: sessions, CSRF, auth guards, output escaping,
 * upload validation, and HTTP security headers.
 * Compatible with PHP 7.4 and PHP 8.2+.
 */

if (!function_exists('sec_is_https')) {
    function sec_is_https()
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        if (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos((string) $_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"') !== false) {
            return true;
        }
        return false;
    }
}

if (!function_exists('sec_send_headers')) {
    function sec_send_headers()
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 1; mode=block');
    }
}

if (!function_exists('sec_session_start')) {
    function sec_session_start()
    {
        sec_send_headers();
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = sec_is_https();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params(array(
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ));

        session_name('PHARM_SESSID');
        session_start();
    }
}

if (!function_exists('sec_csrf_token')) {
    function sec_csrf_token()
    {
        sec_session_start();
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('sec_verify_csrf')) {
    function sec_verify_csrf()
    {
        sec_session_start();
        $expected = isset($_SESSION['_csrf_token']) ? (string) $_SESSION['_csrf_token'] : '';
        if ($expected === '') {
            return false;
        }
        $provided = '';
        if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $provided = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
        } elseif (isset($_POST['csrf_token'])) {
            $provided = (string) $_POST['csrf_token'];
        }
        return $provided !== '' && hash_equals($expected, $provided);
    }
}

if (!function_exists('sec_is_logged_in')) {
    function sec_is_logged_in()
    {
        sec_session_start();
        return !empty($_SESSION['login_id']) && (int) $_SESSION['login_id'] > 0;
    }
}

if (!function_exists('sec_is_admin')) {
    function sec_is_admin()
    {
        return sec_is_logged_in() && isset($_SESSION['login_type']) && (int) $_SESSION['login_type'] === 1;
    }
}

if (!function_exists('sec_require_login')) {
    function sec_require_login($jsonResponse = false)
    {
        if (!sec_is_logged_in()) {
            if ($jsonResponse) {
                http_response_code(401);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(array('error' => 'Authentication required'));
                exit;
            }
            header('Location: login.php');
            exit;
        }
    }
}

if (!function_exists('sec_require_admin')) {
    function sec_require_admin($jsonResponse = false)
    {
        sec_require_login($jsonResponse);
        if (!sec_is_admin()) {
            if ($jsonResponse) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(array('error' => 'Admin authorization required'));
                exit;
            }
            http_response_code(403);
            echo '<div class="container-fluid mt-4"><div class="alert alert-danger"><b>Access Denied:</b> You do not have permission to view this page.</div></div>';
            exit;
        }
    }
}

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) ($value === null ? '' : $value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('sec_clean_str')) {
    function sec_clean_str($value, $maxLen = 500)
    {
        $str = trim((string) ($value === null ? '' : $value));
        $str = str_replace("\0", '', $str);
        if ($maxLen > 0 && strlen($str) > $maxLen) {
            $str = function_exists('mb_substr') ? mb_substr($str, 0, $maxLen, 'UTF-8') : substr($str, 0, $maxLen);
        }
        return $str;
    }
}

if (!function_exists('sec_clean_code')) {
    function sec_clean_code($value, $maxLen = 64)
    {
        $str = preg_replace('/\s+/', '', (string) ($value === null ? '' : $value));
        $str = preg_replace('/[^A-Za-z0-9\-_]/', '', $str);
        return substr($str, 0, $maxLen);
    }
}

if (!function_exists('sec_random_ref')) {
    function sec_random_ref($digits = 8)
    {
        $max = (int) pow(10, $digits) - 1;
        return str_pad((string) random_int(1, $max), $digits, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('sec_validate_date')) {
    function sec_validate_date($value)
    {
        $str = trim((string) ($value === null ? '' : $value));
        if ($str === '') {
            return null;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $str);
        if ($dt && $dt->format('Y-m-d') === $str) {
            return $str;
        }
        return null;
    }
}

if (!function_exists('sec_validate_upload')) {
    /**
     * Validate an uploaded file (extension, MIME via finfo, size, image integrity).
     * Returns ['ok' => true, 'ext' => string] or ['ok' => false, 'error' => string].
     */
    function sec_validate_upload(array $file, array $allowedExts = array('jpg', 'jpeg', 'png', 'webp'), array $allowedMimes = array('image/jpeg', 'image/png', 'image/webp'), $maxBytes = 2097152)
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return array('ok' => false, 'error' => 'File upload failed.');
        }
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return array('ok' => false, 'error' => 'Invalid uploaded file.');
        }
        if (!isset($file['size']) || (int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            return array('ok' => false, 'error' => 'File size exceeds limit.');
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            return array('ok' => false, 'error' => 'File type not allowed.');
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            if (!in_array($mime, $allowedMimes, true)) {
                return array('ok' => false, 'error' => 'Invalid file MIME type.');
            }
        }

        if (strpos((string) ($allowedMimes[0] ?? ''), 'image/') === 0 && @getimagesize($file['tmp_name']) === false) {
            return array('ok' => false, 'error' => 'Uploaded file is not a valid image.');
        }

        return array('ok' => true, 'ext' => $ext);
    }
}
