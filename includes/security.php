<?php
/**
 * Security Helpers
 *
 * Provides proxy-aware secure session configuration, output escaping,
 * rich HTML sanitization, strict page allowlist routing, role/auth guards,
 * CSRF utilities, and validated file upload helpers.
 */

if (!function_exists('tms_is_https')) {
    function tms_is_https(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        if (!empty($_SERVER['HTTP_CF_VISITOR']) && stripos((string) $_SERVER['HTTP_CF_VISITOR'], '"https"') !== false) {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        return false;
    }
}

if (!function_exists('tms_start_secure_session')) {
    function tms_start_secure_session(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        $isHttps = tms_is_https();
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

if (!function_exists('tms_send_security_headers')) {
    function tms_send_security_headers(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('tms_sanitize_rich_html')) {
    /**
     * Sanitize Summernote rich HTML by removing dangerous tags/attributes/URLs
     * while preserving harmless formatting tags.
     */
    function tms_sanitize_rich_html(?string $raw): string
    {
        if ($raw === null || $raw === '') {
            return '';
        }

        // Decode entities once if legacy content was htmlentities()-encoded
        $decoded = html_entity_decode(stripslashes($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Strip dangerous elements completely (with contents)
        $decoded = preg_replace('#<(script|style|iframe|object|embed|form|input|button|textarea|select|meta|link|base)\b[^>]*>.*?</\1>#is', '', $decoded);
        $decoded = preg_replace('#<(script|style|iframe|object|embed|form|input|button|textarea|select|meta|link|base)\b[^>]*\/?>#is', '', $decoded);

        $allowedTags = '<p><br><b><strong><i><em><u><s><sub><sup><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><div><span><table><thead><tbody><tr><th><td><hr>';
        $clean = strip_tags($decoded, $allowedTags);

        // Remove inline event handlers (on*) and javascript:/data: URIs
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/is', '', $clean);
        $clean = preg_replace('/(href|src)\s*=\s*(?:"|\')\s*(?:javascript|vbscript|data):[^"\']*(?:"|\')/is', '$1="#"', $clean);

        return $clean;
    }
}

if (!function_exists('tms_detect_base_url')) {
    function tms_detect_base_url(): string
    {
        if (PHP_SAPI === 'cli' || empty($_SERVER['SCRIPT_NAME'])) {
            return '/';
        }

        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = dirname($scriptName);
        if ($dir === '/' || $dir === '\\' || $dir === '.') {
            return '/';
        }

        // If called from /admin/... or /classes/... or /includes/..., normalize to app root
        $path = preg_replace('#/(admin|classes|includes)(/.*)?$#', '', $dir);
        $path = rtrim((string) $path, '/') . '/';

        return $path === '' ? '/' : $path;
    }
}

if (!function_exists('tms_current_user_id')) {
    function tms_current_user_id(): int
    {
        return isset($_SESSION['userdata']['id']) ? (int) $_SESSION['userdata']['id'] : 0;
    }
}

if (!function_exists('tms_is_logged_in')) {
    function tms_is_logged_in(): bool
    {
        return tms_current_user_id() > 0;
    }
}

if (!function_exists('tms_is_admin')) {
    function tms_is_admin(): bool
    {
        return tms_is_logged_in() && isset($_SESSION['userdata']['type']) && (int) $_SESSION['userdata']['type'] === 1;
    }
}

if (!function_exists('tms_require_auth_json')) {
    function tms_require_auth_json(): void
    {
        if (!tms_is_logged_in()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'unauthorized', 'msg' => 'Authentication required.']);
            exit;
        }
    }
}

if (!function_exists('tms_require_admin_json')) {
    function tms_require_admin_json(): void
    {
        if (!tms_is_logged_in()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'unauthorized', 'msg' => 'Authentication required.']);
            exit;
        }
        if (!tms_is_admin()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'forbidden', 'msg' => 'Admin authorization required.']);
            exit;
        }
    }
}

if (!function_exists('tms_require_admin_page')) {
    function tms_require_admin_page(): void
    {
        if (!tms_is_logged_in()) {
            http_response_code(401);
            echo '<div class="alert alert-danger m-3">Session expired. Please <a href="' . e(base_url . 'admin/login.php') . '">login</a>.</div>';
            exit;
        }
        if (!tms_is_admin()) {
            http_response_code(403);
            echo '<div class="alert alert-danger m-3">Access denied. Administrator privileges required.</div>';
            exit;
        }
    }
}

if (!function_exists('tms_resolve_page')) {
    /**
     * Resolve dynamic ?page= parameter against a strict allowlist (prevents LFI).
     */
    function tms_resolve_page(string $requested, array $allowlist, string $default = 'portal'): ?string
    {
        $page = trim($requested);
        if ($page === '') {
            return $default;
        }
        // Reject traversal or null bytes or non-slug characters
        if (str_contains($page, '..') || str_contains($page, "\0") || !preg_match('#^[a-zA-Z0-9_/]+$#', $page)) {
            return null;
        }
        if (!in_array($page, $allowlist, true)) {
            return null;
        }
        return $page;
    }
}

if (!function_exists('tms_csrf_token')) {
    function tms_csrf_token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('tms_verify_csrf_token')) {
    function tms_verify_csrf_token(?string $token): bool
    {
        if (empty($_SESSION['_csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }
}

if (!function_exists('tms_validate_and_save_image')) {
    /**
     * Validate an uploaded image using MIME sniffing, extension allowlist, and size limit,
     * then store it with a sanitized filename in $targetDir.
     *
     * @return array{ok: bool, path?: string, error?: string}
     */
    function tms_validate_and_save_image(array $file, string $targetDirRel, int $maxBytes = 5242880): array
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed.'];
        }
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'error' => 'Invalid uploaded file.'];
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            return ['ok' => false, 'error' => 'Image file size must be between 1 byte and 5 MB.'];
        }

        $allowedMimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        $mime = '';
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($file['tmp_name']);
        } elseif (function_exists('getimagesize')) {
            $info = @getimagesize($file['tmp_name']);
            $mime = $info['mime'] ?? '';
        }

        if (!isset($allowedMimeToExt[$mime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, GIF, and WEBP images are allowed.'];
        }

        $ext = $allowedMimeToExt[$mime];
        $origName = pathinfo((string) ($file['name'] ?? 'image'), PATHINFO_FILENAME);
        $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '_', $origName);
        $safeBase = trim((string) $safeBase, '_');
        if ($safeBase === '') {
            $safeBase = 'img';
        }
        $safeBase = substr($safeBase, 0, 50);

        $relDir = trim(str_replace('\\', '/', $targetDirRel), '/');
        $absDir = rtrim(base_app, '/') . '/' . $relDir;
        if (!is_dir($absDir) && !@mkdir($absDir, 0775, true)) {
            return ['ok' => false, 'error' => 'Failed to create upload directory.'];
        }

        $filename = time() . '_' . bin2hex(random_bytes(4)) . '_' . $safeBase . '.' . $ext;
        $relPath = $relDir . '/' . $filename;
        $absPath = $absDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $absPath)) {
            return ['ok' => false, 'error' => 'Failed to save uploaded image.'];
        }

        return ['ok' => true, 'path' => $relPath];
    }
}
