<?php
require_once dirname(__DIR__) . '/config.php';

class Login extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function index(): string
    {
        http_response_code(403);
        return '<h1>Access Denied</h1> <a href="' . e(base_url) . '">Go Back.</a>';
    }

    public function login(): string
    {
        header('Content-Type: application/json; charset=utf-8');
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            return json_encode(['status' => 'incorrect']);
        }

        try {
            $user = $this->fetchOne(
                'SELECT id, firstname, lastname, username, password, avatar, type FROM users WHERE username = ? AND type = 1 LIMIT 1',
                [$username]
            );

            if ($user && password_verify($password, (string) $user['password'])) {
                session_regenerate_id(true);
                unset($user['password']);
                $_SESSION['userdata'] = $user;
                $_SESSION['userdata']['login_type'] = 1;

                $this->execute("UPDATE users SET last_login = datetime('now') WHERE id = ?", [(int) $user['id']]);
                return json_encode(['status' => 'success']);
            }
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Authentication error.']);
        }

        return json_encode(['status' => 'incorrect']);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        redirect('admin/login.php');
    }

    public function login_user(): string
    {
        header('Content-Type: application/json; charset=utf-8');
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            return json_encode(['status' => 'incorrect']);
        }

        try {
            $user = $this->fetchOne(
                'SELECT id, firstname, lastname, username, password, avatar, type FROM users WHERE username = ? AND type = 0 LIMIT 1',
                [$username]
            );

            if ($user && password_verify($password, (string) $user['password'])) {
                session_regenerate_id(true);
                unset($user['password']);
                $_SESSION['userdata'] = $user;
                $_SESSION['userdata']['login_type'] = 0;

                $this->execute("UPDATE users SET last_login = datetime('now') WHERE id = ?", [(int) $user['id']]);
                return json_encode(['status' => 'success']);
            }
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Authentication error.']);
        }

        return json_encode(['status' => 'incorrect']);
    }
}

$action = strtolower($_GET['f'] ?? 'none');
$auth = new Login();
switch ($action) {
    case 'login':
        echo $auth->login();
        break;
    case 'login_user':
        echo $auth->login_user();
        break;
    case 'logout':
        $auth->logout();
        break;
    default:
        echo $auth->index();
        break;
}
