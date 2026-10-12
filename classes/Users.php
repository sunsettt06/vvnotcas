<?php
require_once(dirname(__DIR__) . '/config.php');

class Users extends DBConnection {
    private $settings;

    public function __construct() {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function __destruct() {
        parent::__destruct();
    }

    public function save_users() {
        extract($_POST);
        $id = isset($id) ? intval($id) : 0;
        $username = $this->conn->real_escape_string($username ?? '');
        $firstname = $this->conn->real_escape_string($firstname ?? '');
        $middlename = $this->conn->real_escape_string($middlename ?? '');
        $lastname = $this->conn->real_escape_string($lastname ?? '');
        $type = isset($type) ? intval($type) : 2; // 1 = Admin, 2 = Evaluator
        $role = ($type == 1) ? 'admin' : 'evaluator';

        // Check duplicate username
        $chk = $this->conn->query("SELECT id FROM users WHERE username = '{$username}' " . ($id > 0 ? " AND id != '{$id}'" : ""))->num_rows;
        if ($chk > 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Username already exists.']);
        }

        $pw_clause = "";
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $pw_clause = ", `password` = '{$hashed}'";
        }

        if (empty($id)) {
            if (empty($password)) {
                return json_encode(['status' => 'failed', 'msg' => 'Password is required for new users.']);
            }
            $sql = "INSERT INTO users SET 
                `firstname` = '{$firstname}',
                `middlename` = '{$middlename}',
                `lastname` = '{$lastname}',
                `username` = '{$username}',
                `type` = '{$type}',
                `role` = '{$role}',
                `status` = 1 {$pw_clause}";
        } else {
            $sql = "UPDATE users SET 
                `firstname` = '{$firstname}',
                `middlename` = '{$middlename}',
                `lastname` = '{$lastname}',
                `username` = '{$username}',
                `type` = '{$type}',
                `role` = '{$role}'
                {$pw_clause}
                WHERE id = '{$id}'";
        }

        if ($this->conn->query($sql)) {
            $uid = !empty($id) ? $id : $this->conn->insert_id;
            // Update session if editing own profile
            if ($uid == $this->settings->userdata('id')) {
                $this->settings->set_userdata('firstname', $firstname);
                $this->settings->set_userdata('lastname', $lastname);
                $this->settings->set_userdata('username', $username);
                $this->settings->set_userdata('type', $type);
            }
            $this->settings->set_flashdata('success', 'User account successfully saved.');
            return json_encode(['status' => 'success', 'msg' => 'User account successfully saved.']);
        } else {
            return json_encode(['status' => 'failed', 'msg' => 'Error: ' . $this->conn->error]);
        }
    }

    public function delete_users() {
        extract($_POST);
        $id = intval($id ?? 0);
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid user ID.']);
        }
        if ($id == $this->settings->userdata('id')) {
            return json_encode(['status' => 'failed', 'msg' => 'You cannot delete your own account.']);
        }

        try {
            // Clean up any child references in legacy/auxiliary tables if present
            // 1. Research and its dependent tables
            $research_ids = [];
            $rq = $this->conn->query("SELECT id FROM research WHERE facilitator_id = '{$id}'");
            if ($rq && $rq->num_rows > 0) {
                while ($r = $rq->fetch_assoc()) {
                    $research_ids[] = intval($r['id']);
                }
            }
            if (!empty($research_ids)) {
                $r_list = implode(',', $research_ids);
                $this->conn->query("DELETE FROM research_status_history WHERE research_id IN ({$r_list})");
                $this->conn->query("DELETE FROM edit_requests WHERE research_id IN ({$r_list})");
                $this->conn->query("DELETE FROM research_authors WHERE research_id IN ({$r_list})");
                $this->conn->query("DELETE FROM research_keywords WHERE research_id IN ({$r_list})");
                $this->conn->query("DELETE FROM research WHERE id IN ({$r_list})");
            }

            // Also clean up any direct references to this user id
            $this->conn->query("DELETE FROM research_status_history WHERE changed_by = '{$id}'");
            $this->conn->query("DELETE FROM edit_requests WHERE facilitator_id = '{$id}'");

            // 2. Facilitators & courses
            $fac_ids = [];
            $fq = $this->conn->query("SELECT id FROM facilitators WHERE user_id = '{$id}'");
            if ($fq && $fq->num_rows > 0) {
                while ($f = $fq->fetch_assoc()) {
                    $fac_ids[] = intval($f['id']);
                }
            }
            if (!empty($fac_ids)) {
                $f_list = implode(',', $fac_ids);
                $this->conn->query("DELETE FROM facilitator_courses WHERE facilitator_id IN ({$f_list})");
                $this->conn->query("DELETE FROM facilitators WHERE id IN ({$f_list})");
            }

            // 3. Admins, students, notifications
            $this->conn->query("DELETE FROM admins WHERE user_id = '{$id}'");
            $this->conn->query("DELETE FROM students WHERE user_id = '{$id}'");
            $this->conn->query("DELETE FROM notifications WHERE user_id = '{$id}'");

            // 4. Finally delete the user
            $del = $this->conn->query("DELETE FROM users WHERE id = '{$id}'");
            if ($del) {
                $this->settings->set_flashdata('success', 'User deleted successfully.');
                return json_encode(['status' => 'success', 'msg' => 'User deleted successfully.']);
            } else {
                return json_encode(['status' => 'failed', 'msg' => 'Failed to delete user: ' . $this->conn->error]);
            }
        } catch (\Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Database error: ' . $e->getMessage()]);
        }
    }

    public function validate_password_strength($password, $context = []) {
        if (strlen($password) < 8) {
            return "Password must be at least 8 characters long.";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return "Password must include at least one uppercase letter (A-Z).";
        }
        if (!preg_match('/[a-z]/', $password)) {
            return "Password must include at least one lowercase letter (a-z).";
        }
        if (!preg_match('/[0-9]/', $password)) {
            return "Password must include at least one numeric digit (0-9).";
        }
        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            return "Password must include at least one special character (e.g. !@#$%^&*).";
        }
        if (!empty($context)) {
            $pw_lower = strtolower($password);
            foreach ($context as $k => $v) {
                $val = strtolower(trim($v ?? ''));
                if (!empty($val)) {
                    $tokens = [$val];
                    if (strpos($val, '@') !== false) {
                        $parts = explode('@', $val);
                        if (!empty($parts[0])) $tokens[] = $parts[0];
                    }
                    foreach ($tokens as $tok) {
                        if (strlen($tok) >= 3 && strpos($pw_lower, $tok) !== false) {
                            return "Password must be unique and cannot contain your name or email/username.";
                        }
                    }
                }
            }
        }
        return true;
    }

    public function save_facilitator() {
        extract($_POST);
        $id = isset($id) ? intval($id) : 0;
        $firstname = $this->conn->real_escape_string($firstname ?? '');
        $middlename = $this->conn->real_escape_string($middlename ?? '');
        $lastname = $this->conn->real_escape_string($lastname ?? '');
        $email = $this->conn->real_escape_string(trim($email ?? ''));
        $department_id = intval($department_id ?? 0);
        $course_id = intval($course_id ?? 0);
        $gender = $this->conn->real_escape_string($gender ?? 'Male');
        $status = isset($status) ? intval($status) : 1;

        // Check email/username
        if (empty($email)) {
            return json_encode(['status' => 'failed', 'msg' => 'Email or username is required.']);
        }

        // Check duplicate email or username
        $chk = $this->conn->query("SELECT * FROM facilitator_list WHERE email = '{$email}' " . ($id > 0 ? " AND id != '{$id}'" : ""));
        if ($chk && $chk->num_rows > 0) {
            return json_encode(['status' => 'failed', 'msg' => 'An account already exists with this email or username.']);
        }

        $pw_clause = "";
        if (!empty($password)) {
            $pw_err = $this->validate_password_strength($password, [
                'email' => $email,
                'firstname' => $firstname,
                'lastname' => $lastname
            ]);
            if ($pw_err !== true) {
                return json_encode(['status' => 'failed', 'msg' => $pw_err]);
            }
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $pw_clause = ", `password` = '{$hashed}'";
        }

        if (empty($id)) {
            if (empty($password)) {
                $status = 0; // Unregistered / Awaiting facilitator activation
            }
            $sql = "INSERT INTO facilitator_list SET 
                `firstname` = '{$firstname}',
                `middlename` = '{$middlename}',
                `lastname` = '{$lastname}',
                `email` = '{$email}',
                `department_id` = '{$department_id}',
                `course_id` = '{$course_id}',
                `gender` = '{$gender}',
                `status` = '{$status}'
                {$pw_clause}";
        } else {
            $status_clause = isset($status) ? ", `status` = '{$status}'" : "";
            $sql = "UPDATE facilitator_list SET 
                `firstname` = '{$firstname}',
                `middlename` = '{$middlename}',
                `lastname` = '{$lastname}',
                `email` = '{$email}',
                `department_id` = '{$department_id}',
                `course_id` = '{$course_id}',
                `gender` = '{$gender}'
                {$status_clause}
                {$pw_clause}
                WHERE id = '{$id}'";
        }

        if ($this->conn->query($sql)) {
            $fid = !empty($id) ? $id : $this->conn->insert_id;
            if ($fid == $this->settings->userdata('id')) {
                $this->settings->set_userdata('firstname', $firstname);
                $this->settings->set_userdata('lastname', $lastname);
                $this->settings->set_userdata('email', $email);
            }
            $msg = empty($id) ? "Facilitator account successfully created." : "Facilitator account updated successfully.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        } else {
            return json_encode(['status' => 'failed', 'msg' => 'Database error: ' . $this->conn->error]);
        }
    }

    public function verify_facilitator() {
        extract($_POST);
        $id = intval($id ?? 0);
        $update = $this->conn->query("UPDATE `facilitator_list` SET `status` = 1 WHERE id = '{$id}'");
        if ($update) {
            $this->settings->set_flashdata('success', 'Facilitator account has been verified successfully.');
            return json_encode(['status' => 'success']);
        } else {
            return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
        }
    }

    public function delete_facilitator() {
        extract($_POST);
        $id = intval($id ?? 0);
        try {
            $del = $this->conn->query("DELETE FROM `facilitator_list` WHERE id = '{$id}'");
            if ($del) {
                $this->settings->set_flashdata('success', 'Facilitator record deleted successfully.');
                return json_encode(['status' => 'success', 'msg' => 'Facilitator record deleted successfully.']);
            } else {
                return json_encode(['status' => 'failed', 'msg' => $this->conn->error, 'error' => $this->conn->error]);
            }
        } catch (\Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Cannot delete facilitator because linked records exist.', 'error' => $e->getMessage()]);
        }
    }

    public function save_student() {
        extract($_POST);
        $id = isset($id) ? intval($id) : 0;
        $student_number = $this->conn->real_escape_string(trim($student_number ?? ''));
        $firstname = $this->conn->real_escape_string(trim($firstname ?? ''));
        $middle_name = $this->conn->real_escape_string(trim($middle_name ?? ''));
        $lastname = $this->conn->real_escape_string(trim($lastname ?? ''));
        $birthdate = $this->conn->real_escape_string($birthdate ?? '');
        $course = $this->conn->real_escape_string($course ?? '');
        $year = intval($year ?? date('Y'));
        $status = isset($status) ? intval($status) : 0;

        $chk = $this->conn->query("SELECT id FROM master_list WHERE student_number = '{$student_number}' " . ($id > 0 ? " AND id != '{$id}'" : ""));
        if ($chk && $chk->num_rows > 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Student ID already exists in master records.']);
        }

        $pw_clause = "";
        if (!empty($password)) {
            $pw_err = $this->validate_password_strength($password, [
                'student_number' => $student_number,
                'firstname' => $firstname,
                'lastname' => $lastname
            ]);
            if ($pw_err !== true) {
                return json_encode(['status' => 'failed', 'msg' => $pw_err]);
            }
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $pw_clause = ", `password` = '{$hashed}'";
        }

        if (empty($id)) {
            $sql = "INSERT INTO master_list SET 
                student_number = '{$student_number}',
                firstname = '{$firstname}',
                middle_name = '{$middle_name}',
                lastname = '{$lastname}',
                birthdate = '{$birthdate}',
                course = '{$course}',
                year = '{$year}',
                status = '{$status}'
                {$pw_clause}";
        } else {
            $status_clause = isset($status) ? ", `status` = '{$status}'" : "";
            $sql = "UPDATE master_list SET 
                student_number = '{$student_number}',
                firstname = '{$firstname}',
                middle_name = '{$middle_name}',
                lastname = '{$lastname}',
                birthdate = '{$birthdate}',
                course = '{$course}',
                year = '{$year}'
                {$status_clause}
                {$pw_clause}
                WHERE id = '{$id}'";
        }

        if ($this->conn->query($sql)) {
            $msg = empty($id) ? "Student added to master list." : "Student record updated successfully.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        } else {
            return json_encode(['status' => 'failed', 'msg' => 'Error: ' . $this->conn->error]);
        }
    }

    public function verify_student() {
        extract($_POST);
        $id = intval($id ?? 0);
        $update = $this->conn->query("UPDATE `master_list` SET `status` = 1 WHERE id = '{$id}'");
        if ($update) {
            $this->settings->set_flashdata('success', 'Student account marked as activated.');
            return json_encode(['status' => 'success']);
        } else {
            return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
        }
    }

    public function delete_student() {
        extract($_POST);
        $id = intval($id ?? 0);
        try {
            $del = $this->conn->query("DELETE FROM master_list WHERE id = '{$id}'");
            if ($del) {
                $this->settings->set_flashdata('success', 'Student record removed.');
                return json_encode(['status' => 'success', 'msg' => 'Student record removed.']);
            } else {
                return json_encode(['status' => 'failed', 'msg' => $this->conn->error, 'error' => $this->conn->error]);
            }
        } catch (\Throwable $e) {
            return json_encode(['status' => 'failed', 'msg' => 'Error deleting student record.', 'error' => $e->getMessage()]);
        }
    }
}

$users = new Users();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
switch ($action) {
    case 'save':
        echo $users->save_users();
        break;
    case 'delete':
        echo $users->delete_users();
        break;
    case 'save_facilitator':
        echo $users->save_facilitator();
        break;
    case 'verify_facilitator':
        echo $users->verify_facilitator();
        break;
    case 'delete_facilitator':
        echo $users->delete_facilitator();
        break;
    case 'save_student':
        echo $users->save_student();
        break;
    case 'verify_student':
        echo $users->verify_student();
        break;
    case 'delete_student':
        echo $users->delete_student();
        break;
    default:
        echo json_encode(['status' => 'error', 'msg' => 'Invalid action']);
        break;
}
