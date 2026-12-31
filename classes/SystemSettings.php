<?php
if (!class_exists('DBConnection')) {
    require_once dirname(__DIR__) . '/config.php';
}

class SystemSettings extends DBConnection
{
    public function __construct()
    {
        parent::__construct();
    }

    public function check_connection(): bool
    {
        return $this->ping();
    }

    public function load_system_info(): void
    {
        try {
            $rows = $this->fetchAll('SELECT meta_field, meta_value FROM system_info');
            foreach ($rows as $row) {
                $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
            }
        } catch (Throwable $e) {
            // Keep session resilient if DB is temporarily unreachable
        }
    }

    public function update_system_info(): bool
    {
        $rows = $this->fetchAll('SELECT meta_field, meta_value FROM system_info');
        $_SESSION['system_info'] = [];
        foreach ($rows as $row) {
            $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
        }
        return true;
    }

    public function update_settings_info(): string
    {
        tms_require_admin_json();

        try {
            foreach ($_POST as $key => $value) {
                if (in_array($key, ['about_us', 'privacy_policy'], true)) {
                    continue;
                }
                if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', (string) $key)) {
                    continue;
                }
                $val = trim((string) $value);
                $existing = $this->fetchOne('SELECT id FROM system_info WHERE meta_field = ?', [$key]);
                if ($existing) {
                    $this->execute('UPDATE system_info SET meta_value = ? WHERE meta_field = ?', [$val, $key]);
                } else {
                    $this->execute('INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?)', [$key, $val]);
                }
            }

            if (isset($_POST['about_us'])) {
                file_put_contents(base_app . 'about.html', tms_sanitize_rich_html((string) $_POST['about_us']));
            }
            if (isset($_POST['privacy_policy'])) {
                file_put_contents(base_app . 'privacy_policy.html', tms_sanitize_rich_html((string) $_POST['privacy_policy']));
            }

            if (isset($_FILES['img']) && ($_FILES['img']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upload = tms_validate_and_save_image($_FILES['img'], 'uploads');
                if (!$upload['ok']) {
                    return '0';
                }
                $fname = $upload['path'];
                $oldLogo = $_SESSION['system_info']['logo'] ?? '';
                $existing = $this->fetchOne('SELECT id FROM system_info WHERE meta_field = ?', ['logo']);
                if ($existing) {
                    $this->execute('UPDATE system_info SET meta_value = ? WHERE meta_field = ?', [$fname, 'logo']);
                } else {
                    $this->execute('INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?)', ['logo', $fname]);
                }
                if ($oldLogo !== '' && str_starts_with($oldLogo, 'uploads/') && is_file(base_app . $oldLogo)) {
                    @unlink(base_app . $oldLogo);
                }
            }

            if (isset($_FILES['cover']) && ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upload = tms_validate_and_save_image($_FILES['cover'], 'uploads');
                if (!$upload['ok']) {
                    return '0';
                }
                $fname = $upload['path'];
                $oldCover = $_SESSION['system_info']['cover'] ?? '';
                $existing = $this->fetchOne('SELECT id FROM system_info WHERE meta_field = ?', ['cover']);
                if ($existing) {
                    $this->execute('UPDATE system_info SET meta_value = ? WHERE meta_field = ?', [$fname, 'cover']);
                } else {
                    $this->execute('INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?)', ['cover', $fname]);
                }
                if ($oldCover !== '' && str_starts_with($oldCover, 'uploads/') && is_file(base_app . $oldCover)) {
                    @unlink(base_app . $oldCover);
                }
            }

            $this->update_system_info();
            $this->set_flashdata('success', 'System Info Successfully Updated.');
            return '1';
        } catch (Throwable $e) {
            return '0';
        }
    }

    public function set_userdata($field = '', $value = ''): void
    {
        if ($field !== '' && $field !== 'password' && $value !== null) {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    public function userdata($field = '')
    {
        if (!empty($field)) {
            return $_SESSION['userdata'][$field] ?? null;
        }
        return false;
    }

    public function set_flashdata($flash = '', $value = ''): bool
    {
        if (!empty($flash) && !empty($value)) {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
        return false;
    }

    public function chk_flashdata($flash = ''): bool
    {
        return isset($_SESSION['flashdata'][$flash]);
    }

    public function flashdata($flash = '')
    {
        if (!empty($flash) && isset($_SESSION['flashdata'][$flash])) {
            $_tmp = $_SESSION['flashdata'][$flash];
            unset($_SESSION['flashdata'][$flash]);
            return $_tmp;
        }
        return false;
    }

    public function sess_des(): bool
    {
        unset($_SESSION['userdata']);
        return true;
    }

    public function info($field = '')
    {
        if (!empty($field)) {
            return $_SESSION['system_info'][$field] ?? false;
        }
        return false;
    }

    public function set_info($field = '', $value = ''): void
    {
        if (!empty($field) && !empty($value)) {
            $_SESSION['system_info'][$field] = $value;
        }
    }
}

$_settings = new SystemSettings();
if (!isset($_SESSION['system_info'])) {
    $_settings->load_system_info();
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'SystemSettings.php') {
    $action = strtolower($_GET['f'] ?? 'none');
    if ($action === 'update_settings') {
        echo $_settings->update_settings_info();
    }
}
