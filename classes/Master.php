<?php
require_once dirname(__DIR__) . '/config.php';

class Master extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_package(): string
    {
        tms_require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $title = trim((string) ($_POST['title'] ?? ''));
        $tourLocation = trim((string) ($_POST['tour_location'] ?? ''));
        $cost = isset($_POST['cost']) ? (float) $_POST['cost'] : 0.0;
        $description = tms_sanitize_rich_html((string) ($_POST['description'] ?? ''));
        $status = isset($_POST['status']) && (int) $_POST['status'] === 0 ? 0 : 1;

        if ($title === '' || $tourLocation === '' || $cost < 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Please fill in all required package fields with valid values.']);
        }

        try {
            if ($id <= 0) {
                $res = $this->query(
                    "INSERT INTO packages (title, tour_location, cost, description, status, date_created) VALUES (?, ?, ?, ?, ?, datetime('now'))",
                    [$title, $tourLocation, $cost, $description, $status]
                );
                $id = (int) $res['last_insert_id'];
            } else {
                $this->execute(
                    'UPDATE packages SET title = ?, tour_location = ?, cost = ?, description = ?, status = ? WHERE id = ?',
                    [$title, $tourLocation, $cost, $description, $status, $id]
                );
            }

            if ($id > 0 && isset($_FILES['img']) && is_array($_FILES['img']['tmp_name'] ?? null)) {
                $uploadDirRel = 'uploads/package_' . $id;
                $hasValidFile = false;

                foreach ($_FILES['img']['tmp_name'] as $idx => $tmpName) {
                    $err = $_FILES['img']['error'][$idx] ?? UPLOAD_ERR_NO_FILE;
                    if ($err === UPLOAD_ERR_NO_FILE || $tmpName === '') {
                        continue;
                    }
                    $singleFile = [
                        'name' => $_FILES['img']['name'][$idx] ?? 'package.jpg',
                        'type' => $_FILES['img']['type'][$idx] ?? '',
                        'tmp_name' => $tmpName,
                        'error' => $err,
                        'size' => $_FILES['img']['size'][$idx] ?? 0,
                    ];
                    $saved = tms_validate_and_save_image($singleFile, $uploadDirRel);
                    if (!$saved['ok']) {
                        return json_encode(['status' => 'failed', 'msg' => $saved['error'] ?? 'Invalid image upload.']);
                    }
                    $hasValidFile = true;
                }

                if ($hasValidFile) {
                    $this->execute('UPDATE packages SET upload_path = ? WHERE id = ?', [$uploadDirRel, $id]);
                }
            }

            $this->settings->set_flashdata('success', 'Package successfully saved.');
            return json_encode(['status' => 'success', 'id' => $id]);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to save package.']);
        }
    }

    public function delete_p_img(): string
    {
        tms_require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $rawPath = trim((string) ($_POST['path'] ?? ''));
        $cleanRel = ltrim(str_replace('\\', '/', $rawPath), '/');

        // Support legacy absolute paths if strictly inside uploads/
        $baseAppNorm = str_replace('\\', '/', rtrim(base_app, '/')) . '/';
        if (str_starts_with(str_replace('\\', '/', $rawPath), $baseAppNorm)) {
            $cleanRel = ltrim(substr(str_replace('\\', '/', $rawPath), strlen($baseAppNorm)), '/');
        }

        if ($cleanRel === '' || str_contains($cleanRel, '..') || !preg_match('#^uploads/package_\d+/[A-Za-z0-9._-]+$#', $cleanRel)) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid image path.']);
        }

        $uploadsRoot = realpath(base_app . 'uploads');
        $targetFile = realpath(base_app . $cleanRel);
        if ($uploadsRoot === false || $targetFile === false || !str_starts_with($targetFile, $uploadsRoot . DIRECTORY_SEPARATOR)) {
            return json_encode(['status' => 'failed', 'error' => 'File does not exist.']);
        }

        if (@unlink($targetFile)) {
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'error' => 'Failed to delete image file.']);
    }

    public function delete_package(): string
    {
        tms_require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid package ID.']);
        }

        try {
            $this->execute('DELETE FROM packages WHERE id = ?', [$id]);
            $pkgDir = base_app . 'uploads/package_' . $id;
            if (is_dir($pkgDir)) {
                $files = scandir($pkgDir);
                if ($files !== false) {
                    foreach ($files as $img) {
                        if ($img === '.' || $img === '..') {
                            continue;
                        }
                        @unlink($pkgDir . '/' . $img);
                    }
                }
                @rmdir($pkgDir);
            }
            $this->settings->set_flashdata('success', 'Tour Package successfully deleted.');
            return json_encode(['status' => 'success']);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'error' => 'Failed to delete package.']);
        }
    }

    public function book_tour(): string
    {
        tms_require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $userId = tms_current_user_id();
        $bookingId = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $packageId = isset($_POST['package_id']) ? (int) $_POST['package_id'] : 0;
        $schedule = trim((string) ($_POST['schedule'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $schedule)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please select a valid schedule date.']);
        }

        $dt = DateTime::createFromFormat('Y-m-d', $schedule);
        if (!$dt || $dt->format('Y-m-d') !== $schedule) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid schedule date.']);
        }

        try {
            if ($bookingId > 0) {
                $existing = $this->fetchOne(
                    'SELECT id, user_id, status FROM book_list WHERE id = ? LIMIT 1',
                    [$bookingId]
                );
                if (!$existing || (int) $existing['user_id'] !== $userId) {
                    return json_encode(['status' => 'failed', 'msg' => 'Booking not found.']);
                }
                if ((int) $existing['status'] !== 0) {
                    return json_encode(['status' => 'failed', 'msg' => 'Only pending bookings can be edited.']);
                }
                $this->execute('UPDATE book_list SET schedule = ? WHERE id = ? AND user_id = ?', [$schedule, $bookingId, $userId]);
                return json_encode(['status' => 'success', 'id' => $bookingId]);
            }

            $pkg = $this->fetchOne('SELECT id FROM packages WHERE id = ? AND status = 1 LIMIT 1', [$packageId]);
            if (!$pkg) {
                return json_encode(['status' => 'failed', 'msg' => 'Selected package is unavailable.']);
            }

            $res = $this->query(
                "INSERT INTO book_list (user_id, package_id, status, schedule, date_created) VALUES (?, ?, 0, ?, datetime('now'))",
                [$userId, $packageId, $schedule]
            );
            return json_encode(['status' => 'success', 'id' => (int) $res['last_insert_id']]);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Unable to process booking.']);
        }
    }

    public function update_book_status(): string
    {
        tms_require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $status = isset($_POST['status']) ? (int) $_POST['status'] : -1;

        if ($id <= 0 || !in_array($status, [0, 1, 2, 3], true)) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid booking status request.']);
        }

        try {
            $booking = $this->fetchOne('SELECT id, user_id, status FROM book_list WHERE id = ? LIMIT 1', [$id]);
            if (!$booking) {
                return json_encode(['status' => 'failed', 'msg' => 'Booking not found.']);
            }

            // Regular users may only cancel their own pending/confirmed bookings
            if (!tms_is_admin()) {
                if ((int) $booking['user_id'] !== tms_current_user_id() || $status !== 2) {
                    http_response_code(403);
                    return json_encode(['status' => 'forbidden', 'msg' => 'Unauthorized booking action.']);
                }
                if (!in_array((int) $booking['status'], [0, 1], true)) {
                    return json_encode(['status' => 'failed', 'msg' => 'This booking cannot be cancelled.']);
                }
            }

            $this->execute('UPDATE book_list SET status = ? WHERE id = ?', [$status, $id]);
            $this->settings->set_flashdata('success', 'Booking successfully updated.');
            return json_encode(['status' => 'success']);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to update booking.']);
        }
    }

    public function register(): string
    {
        header('Content-Type: application/json; charset=utf-8');

        $firstname = trim((string) ($_POST['firstname'] ?? ''));
        $lastname = trim((string) ($_POST['lastname'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($firstname === '' || $lastname === '' || $username === '' || $password === '') {
            return json_encode(['status' => 'failed', 'msg' => 'All fields are required.']);
        }
        if (strlen($password) < 6) {
            return json_encode(['status' => 'failed', 'msg' => 'Password must be at least 6 characters.']);
        }
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            return json_encode(['status' => 'failed', 'msg' => 'Username must be 3-50 characters (letters, numbers, _, ., -).']);
        }

        try {
            $existing = $this->fetchOne('SELECT id FROM users WHERE username = ? LIMIT 1', [$username]);
            if ($existing) {
                return json_encode(['status' => 'failed', 'msg' => 'Username already taken.']);
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $avatar = 'assets/img/user.jpg';

            // Force type = 0 (customer) on public registration
            $res = $this->query(
                "INSERT INTO users (firstname, lastname, username, password, avatar, type, date_added, date_updated) VALUES (?, ?, ?, ?, ?, 0, datetime('now'), datetime('now'))",
                [$firstname, $lastname, $username, $hash, $avatar]
            );
            $newId = (int) $res['last_insert_id'];

            session_regenerate_id(true);
            $_SESSION['userdata'] = [
                'id' => $newId,
                'firstname' => $firstname,
                'lastname' => $lastname,
                'username' => $username,
                'avatar' => $avatar,
                'type' => 0,
                'login_type' => 0,
            ];

            return json_encode(['status' => 'success', 'id' => $newId]);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Registration failed.']);
        }
    }

    public function update_account(): string
    {
        tms_require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $userId = tms_current_user_id();
        $firstname = trim((string) ($_POST['firstname'] ?? ''));
        $lastname = trim((string) ($_POST['lastname'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $cpassword = (string) ($_POST['cpassword'] ?? '');

        if ($firstname === '' || $lastname === '' || $username === '') {
            return json_encode(['status' => 'failed', 'msg' => 'First name, last name, and username are required.']);
        }

        try {
            $currentUser = $this->fetchOne('SELECT id, password FROM users WHERE id = ? LIMIT 1', [$userId]);
            if (!$currentUser) {
                return json_encode(['status' => 'failed', 'msg' => 'User account not found.']);
            }

            $dup = $this->fetchOne('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1', [$username, $userId]);
            if ($dup) {
                return json_encode(['status' => 'failed', 'msg' => 'Username already taken.']);
            }

            $fields = ['firstname = ?', 'lastname = ?', 'username = ?', "date_updated = datetime('now')"];
            $params = [$firstname, $lastname, $username];

            if ($password !== '') {
                if (!password_verify($cpassword, (string) $currentUser['password'])) {
                    return json_encode(['status' => 'failed', 'msg' => 'Current Password is Incorrect']);
                }
                if (strlen($password) < 6) {
                    return json_encode(['status' => 'failed', 'msg' => 'New password must be at least 6 characters.']);
                }
                $fields[] = 'password = ?';
                $params[] = password_hash($password, PASSWORD_BCRYPT);
            }

            $params[] = $userId;
            $this->execute('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?', $params);

            $this->settings->set_userdata('firstname', $firstname);
            $this->settings->set_userdata('lastname', $lastname);
            $this->settings->set_userdata('username', $username);

            return json_encode(['status' => 'success']);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to update account.']);
        }
    }

    public function save_inquiry(): string
    {
        header('Content-Type: application/json; charset=utf-8');

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($name === '' || $email === '' || $subject === '' || $message === '') {
            return json_encode(['status' => 'failed', 'msg' => 'All inquiry fields are required.']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please enter a valid email address.']);
        }

        try {
            $res = $this->query(
                "INSERT INTO inquiry (name, email, subject, message, status, date_created) VALUES (?, ?, ?, ?, 0, datetime('now'))",
                [$name, $email, $subject, $message]
            );
            return json_encode(['status' => 'success', 'id' => (int) $res['last_insert_id']]);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to send inquiry.']);
        }
    }

    public function rate_review(): string
    {
        tms_require_auth_json();
        header('Content-Type: application/json; charset=utf-8');

        $userId = tms_current_user_id();
        $packageId = isset($_POST['package_id']) ? (int) $_POST['package_id'] : 0;
        $rate = isset($_POST['rate']) ? (int) $_POST['rate'] : 0;
        $review = tms_sanitize_rich_html((string) ($_POST['review'] ?? ''));

        if ($packageId <= 0 || $rate < 1 || $rate > 5) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid rating or package.']);
        }

        try {
            $pkg = $this->fetchOne('SELECT id FROM packages WHERE id = ? LIMIT 1', [$packageId]);
            if (!$pkg) {
                return json_encode(['status' => 'failed', 'msg' => 'Package not found.']);
            }

            $doneBooking = $this->fetchOne(
                'SELECT id FROM book_list WHERE user_id = ? AND package_id = ? AND status = 3 LIMIT 1',
                [$userId, $packageId]
            );
            if (!$doneBooking && !tms_is_admin()) {
                return json_encode(['status' => 'failed', 'msg' => 'You can only review completed bookings.']);
            }

            $res = $this->query(
                "INSERT INTO rate_review (user_id, package_id, rate, review, date_created) VALUES (?, ?, ?, ?, datetime('now'))",
                [$userId, $packageId, $rate, $review]
            );
            return json_encode(['status' => 'success', 'id' => (int) $res['last_insert_id']]);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to submit review.']);
        }
    }

    public function delete_inquiry(): string
    {
        tms_require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid ID.']);
        }

        try {
            $this->execute('DELETE FROM inquiry WHERE id = ?', [$id]);
            $this->settings->set_flashdata('success', 'Inquiry Deleted.');
            return json_encode(['status' => 'success']);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'error' => 'Failed to delete inquiry.']);
        }
    }

    public function delete_review(): string
    {
        tms_require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid ID.']);
        }

        try {
            $this->execute('DELETE FROM rate_review WHERE id = ?', [$id]);
            $this->settings->set_flashdata('success', 'Feedback Deleted.');
            return json_encode(['status' => 'success']);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'error' => 'Failed to delete review.']);
        }
    }

    public function delete_booking(): string
    {
        tms_require_admin_json();
        header('Content-Type: application/json; charset=utf-8');

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid ID.']);
        }

        try {
            $this->execute('DELETE FROM book_list WHERE id = ?', [$id]);
            $this->settings->set_flashdata('success', 'Booking Deleted.');
            return json_encode(['status' => 'success']);
        } catch (Throwable $e) {
            return json_encode(['status' => 'failed', 'error' => 'Failed to delete booking.']);
        }
    }
}

$Master = new Master();
$action = strtolower($_GET['f'] ?? 'none');
switch ($action) {
    case 'save_package':
        echo $Master->save_package();
        break;
    case 'delete_package':
        echo $Master->delete_package();
        break;
    case 'delete_p_img':
        echo $Master->delete_p_img();
        break;
    case 'book_tour':
        echo $Master->book_tour();
        break;
    case 'update_book_status':
        echo $Master->update_book_status();
        break;
    case 'register':
        echo $Master->register();
        break;
    case 'update_account':
        echo $Master->update_account();
        break;
    case 'save_inquiry':
        echo $Master->save_inquiry();
        break;
    case 'rate_review':
        echo $Master->rate_review();
        break;
    case 'delete_inquiry':
        echo $Master->delete_inquiry();
        break;
    case 'delete_booking':
        echo $Master->delete_booking();
        break;
    case 'delete_review':
        echo $Master->delete_review();
        break;
    default:
        http_response_code(404);
        echo json_encode(['status' => 'failed', 'msg' => 'Unknown action.']);
        break;
}
