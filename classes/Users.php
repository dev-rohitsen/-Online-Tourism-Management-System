<?php
require_once dirname(__DIR__) . '/config.php';

class Users extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_users(): string
    {
        tms_require_admin_json();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $firstname = trim((string) ($_POST['firstname'] ?? ''));
        $lastname = trim((string) ($_POST['lastname'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($firstname === '' || $lastname === '' || $username === '') {
            return '2';
        }

        try {
            $dup = $this->fetchOne(
                'SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1',
                [$username, $id]
            );
            if ($dup) {
                return '3';
            }

            $avatarPath = null;
            if (isset($_FILES['img']) && ($_FILES['img']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upload = tms_validate_and_save_image($_FILES['img'], 'uploads');
                if (!$upload['ok']) {
                    return '2';
                }
                $avatarPath = $upload['path'];
            }

            if ($id <= 0) {
                if ($password === '') {
                    return '2';
                }
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $this->execute(
                    "INSERT INTO users (firstname, lastname, username, password, avatar, type, date_added, date_updated) VALUES (?, ?, ?, ?, ?, 1, datetime('now'), datetime('now'))",
                    [$firstname, $lastname, $username, $hash, $avatarPath]
                );
                $this->settings->set_flashdata('success', 'User Details successfully saved.');
                return '1';
            }

            $existing = $this->fetchOne('SELECT id, avatar, type FROM users WHERE id = ? LIMIT 1', [$id]);
            if (!$existing) {
                return '2';
            }

            $fields = ['firstname = ?', 'lastname = ?', 'username = ?', "date_updated = datetime('now')"];
            $params = [$firstname, $lastname, $username];

            if ($password !== '') {
                $fields[] = 'password = ?';
                $params[] = password_hash($password, PASSWORD_BCRYPT);
            }
            if ($avatarPath !== null) {
                $fields[] = 'avatar = ?';
                $params[] = $avatarPath;
                if (!empty($existing['avatar']) && str_starts_with($existing['avatar'], 'uploads/') && is_file(base_app . $existing['avatar'])) {
                    @unlink(base_app . $existing['avatar']);
                }
            }

            $params[] = $id;
            $this->execute('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?', $params);

            if ($id === tms_current_user_id()) {
                $this->settings->set_userdata('firstname', $firstname);
                $this->settings->set_userdata('lastname', $lastname);
                $this->settings->set_userdata('username', $username);
                if ($avatarPath !== null) {
                    $this->settings->set_userdata('avatar', $avatarPath);
                }
            }

            $this->settings->set_flashdata('success', 'User Details successfully updated.');
            return '1';
        } catch (Throwable $e) {
            return '2';
        }
    }

    public function delete_users(): string
    {
        tms_require_admin_json();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0 || $id === tms_current_user_id()) {
            return '0';
        }

        try {
            $this->execute('DELETE FROM users WHERE id = ?', [$id]);
            $this->settings->set_flashdata('success', 'User Details successfully deleted.');
            return '1';
        } catch (Throwable $e) {
            return '0';
        }
    }
}

$users = new Users();
$action = strtolower($_GET['f'] ?? 'none');
switch ($action) {
    case 'save':
        echo $users->save_users();
        break;
    case 'delete':
        echo $users->delete_users();
        break;
    default:
        http_response_code(404);
        break;
}
