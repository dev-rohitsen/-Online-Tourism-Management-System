<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/security.php';

if (!defined('base_app')) {
    define('base_app', str_replace('\\', '/', __DIR__) . '/');
}
if (!defined('base_url')) {
    define('base_url', tms_detect_base_url());
}
