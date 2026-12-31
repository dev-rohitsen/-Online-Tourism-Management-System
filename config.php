<?php
ob_start();

require_once __DIR__ . '/initialize.php';

$tz = tms_env('APP_TIMEZONE', 'Asia/Manila');
ini_set('date.timezone', $tz);
date_default_timezone_set($tz);

tms_start_secure_session();
tms_send_security_headers();

require_once __DIR__ . '/classes/DBConnection.php';
require_once __DIR__ . '/classes/SystemSettings.php';

$db = new DBConnection();
$conn = $db;

function redirect($url = '')
{
    if (!empty($url)) {
        if (preg_match('#^https?://#i', $url)) {
            $target = $url;
        } elseif ($url === './' || $url === '.') {
            $target = base_url;
        } else {
            $target = base_url . preg_replace('#^\.?/+#', '', $url);
        }
        if (!headers_sent()) {
            header('Location: ' . $target);
            exit;
        }
        echo '<script>location.href=' . json_encode($target) . ';</script>';
        exit;
    }
}

function validate_image($file)
{
    if (!empty($file) && is_string($file)) {
        $clean = ltrim(str_replace('\\', '/', $file), '/');
        if (!str_contains($clean, '..') && is_file(base_app . $clean)) {
            return base_url . $clean;
        }
    }
    return base_url . 'dist/img/no-image-available.png';
}

function isMobileDevice()
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $mobilePatterns = [
        '/iphone/i',
        '/ipod/i',
        '/ipad/i',
        '/android/i',
        '/blackberry/i',
        '/webos/i',
    ];
    foreach ($mobilePatterns as $pattern) {
        if (preg_match($pattern, $ua)) {
            return true;
        }
    }
    return false;
}
