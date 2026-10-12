<?php
require_once(dirname(__DIR__) . '/config.php');

class Login extends DBConnection {
    private $settings;

    public function __construct() {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function __destruct() {
        parent::__destruct();
    }

    public function index() {
        echo "<h1>Access Denied</h1> <a href='" . base_url . "'>Go Back.</a>";
    }

    public function login() {
        extract($_POST);
        $username = $this->conn->real_escape_string($username ?? '');
        $password = $password ?? '';

        $qry = $this->conn->query("SELECT * FROM users WHERE username = '{$username}'");
        if ($qry && $qry->num_rows > 0) {
            $res = $qry->fetch_assoc();
            
            // Verify password (supports bcrypt or md5)
            $is_valid = false;
            if (password_verify($password, $res['password']) || md5($password) === $res['password']) {
                $is_valid = true;
            }

            if (!$is_valid) {
                return json_encode(array('status' => 'incorrect', 'msg' => 'Incorrect password.'));
            }

            $user_status = isset($res['status']) ? $res['status'] : 1;
            if ($user_status != 1 && $user_status !== 'active') {
                return json_encode(array('status' => 'notverified', 'msg' => 'Account is inactive.'));
            }

            // Set user type
            if (!isset($res['type'])) {
                $res['type'] = ($res['role'] === 'evaluator') ? 2 : 1;
            }

            // Clear any active student session to ensure strictly one active role per browser session
            $this->settings->clear_student_session();

            foreach ($res as $k => $v) {
                if (!is_numeric($k) && $k !== 'password') {
                    $this->settings->set_userdata($k, $v);
                }
            }
            $this->settings->set_userdata('login_type', 1);

            // Update last_login
            $this->conn->query("UPDATE users SET last_login = NOW() WHERE id = '{$res['id']}'");

            return json_encode(array('status' => 'success'));
        } else {
            return json_encode(array('status' => 'incorrect', 'msg' => 'Username not found.'));
        }
    }

    public function logout() {
        if ($this->settings->sess_des()) {
            redirect('admin/login.php');
        }
    }

    public function facilitator_login() {
        extract($_POST);
        $email = $this->conn->real_escape_string($email ?? '');
        $password = $password ?? '';

        $qry = $this->conn->query("SELECT *, CONCAT(lastname, ', ', firstname, ' ', COALESCE(middlename,'')) AS fullname FROM facilitator_list WHERE email = '{$email}'");
        if ($qry && $qry->num_rows > 0) {
            $res = $qry->fetch_assoc();
            if (empty($res['password'])) {
                return json_encode(array('status' => 'failed', 'msg' => 'Your facilitator account is not activated yet. Please complete account activation first.'));
            }
            $is_valid = false;
            if (password_verify($password, $res['password']) || md5($password) === $res['password']) {
                $is_valid = true;
                // Transparently upgrade legacy MD5 hash to BCRYPT
                if (password_needs_rehash($res['password'], PASSWORD_BCRYPT) || md5($password) === $res['password']) {
                    $new_hash = password_hash($password, PASSWORD_BCRYPT);
                    $this->conn->query("UPDATE `facilitator_list` SET `password` = '{$new_hash}' WHERE `id` = '{$res['id']}'");
                }
            }

            if (!$is_valid) {
                return json_encode(array('status' => 'failed', 'msg' => 'Invalid email or password.'));
            }

            if ($res['status'] != 1) {
                return json_encode(array('status' => 'failed', 'msg' => 'Your account is pending activation. Please complete account activation.'));
            }

            // Clear any active student session to ensure strictly one active role per browser session
            $this->settings->clear_student_session();

            foreach ($res as $k => $v) {
                if (!is_numeric($k) && $k !== 'password') {
                    $this->settings->set_userdata($k, $v);
                }
            }
            $this->settings->set_userdata('login_type', 2);
            return json_encode(array(
                'status' => 'success',
                'msg' => 'Login successful',
                'redirect' => base_url . 'facilitator/index.php?page=home'
            ));
        } else {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid email or password.'));
        }
    }

    public function facilitator_logout() {
        if ($this->settings->sess_des()) {
            redirect('facilitator/login.php');
        }
    }

    public function student_login() {
        extract($_POST);
        $student_number = $this->conn->real_escape_string($student_number ?? $student_id ?? '');
        $password = $password ?? '';

        $qry = $this->conn->query("SELECT * FROM master_list WHERE student_number = '{$student_number}'");
        if ($qry && $qry->num_rows > 0) {
            $student = $qry->fetch_assoc();
            $is_valid = false;
            if (password_verify($password, $student['password']) || md5($password) === $student['password']) {
                $is_valid = true;
            }

            if (!$is_valid) {
                return json_encode(array('status' => 'failed', 'msg' => 'Incorrect student password.'));
            }

            if ($student['status'] != 1) {
                return json_encode(array('status' => 'failed', 'msg' => 'Your account is not activated yet. Please activate first.'));
            }

            // Clear any active staff/admin session to ensure strictly one active role per browser session
            $this->settings->clear_staff_session();

            $_SESSION['user_id'] = $student['id'];
            $_SESSION['student_number'] = $student['student_number'];
            $_SESSION['username'] = trim($student['firstname'] . ' ' . $student['lastname']);
            $_SESSION['course'] = $student['course'];
            $_SESSION['user_logged_in'] = true;

            return json_encode(array(
                'status' => 'success',
                'msg' => 'Login successful',
                'redirect' => base_url . 'index.php?page=home'
            ));
        } else {
            return json_encode(array('status' => 'failed', 'msg' => 'Student ID not found in institutional records.'));
        }
    }

    public function student_logout() {
        $this->settings->sess_des();
        redirect('login.php');
    }
}

$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$auth = new Login();
switch ($action) {
    case 'login':
        echo $auth->login();
        break;
    case 'logout':
        echo $auth->logout();
        break;
    case 'facilitator_login':
        echo $auth->facilitator_login();
        break;
    case 'facilitator_logout':
        echo $auth->facilitator_logout();
        break;
    case 'student_login':
        echo $auth->student_login();
        break;
    case 'student_logout':
        echo $auth->student_logout();
        break;
    default:
        echo $auth->index();
        break;
}
