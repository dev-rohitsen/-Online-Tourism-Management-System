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

    /**
     * Authenticate a user against D1 and initialize the session.
     *
     * @return array{status: string, type?: int, msg?: string}
     */
    private function authenticateUser(string $username, string $password, ?int $requiredType = null): array
    {
        if ($username === '' || $password === '') {
            return ['status' => 'incorrect'];
        }

        try {
            $sql = 'SELECT id, firstname, lastname, username, password, avatar, type FROM users WHERE username = ?';
            $params = [$username];
            if ($requiredType !== null) {
                $sql .= ' AND type = ?';
                $params[] = $requiredType;
            }
            $sql .= ' LIMIT 1';

            $user = $this->fetchOne($sql, $params);

            if ($user && password_verify($password, (string) $user['password'])) {
                session_regenerate_id(true);
                unset($user['password']);
                $userType = (int) ($user['type'] ?? 0);
                $_SESSION['userdata'] = $user;
                $_SESSION['userdata']['login_type'] = $userType;

                try {
                    $this->execute("UPDATE users SET last_login = datetime('now') WHERE id = ?", [(int) $user['id']]);
                } catch (Throwable $e) {
                    // Non-fatal: do not block login if last_login update fails
                }

                return ['status' => 'success', 'type' => $userType];
            }
        } catch (Throwable $e) {
            return ['status' => 'failed', 'msg' => 'Authentication error.'];
        }

        return ['status' => 'incorrect'];
    }

    public function login(): string
    {
        header('Content-Type: application/json; charset=utf-8');
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        return json_encode($this->authenticateUser($username, $password, 1));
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

        return json_encode($this->authenticateUser($username, $password, null));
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
