<?php
require_once dirname(__DIR__, 2) . '/config.php';

$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isLoginPage = ($currentScript === 'login.php');

if (!tms_is_logged_in() && !$isLoginPage) {
    redirect('admin/login.php');
}

if (tms_is_logged_in()) {
    if (!tms_is_admin()) {
        if (!$isLoginPage) {
            redirect('admin/login.php');
        }
    } elseif ($isLoginPage) {
        redirect('admin/index.php');
    }
}
