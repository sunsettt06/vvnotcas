<?php
if (!class_exists('DBConnection')) {
    require_once(dirname(__DIR__) . '/config.php');
    require_once(dirname(__DIR__) . '/classes/DBConnection.php');
}

class SystemSettings extends DBConnection {
    public function __construct() {
        parent::__construct();
    }

    public function check_connection() {
        return ($this->conn);
    }

    public function load_system_info($force = false) {
        if (!isset($_SESSION['system_info']) || $force) {
            $sql = "SELECT * FROM system_info";
            $qry = $this->conn->query($sql);
            if ($qry) {
                while ($row = $qry->fetch_assoc()) {
                    $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
                }
            }
        }
    }

    public function update_system_info() {
        $sql = "SELECT * FROM system_info";
        $qry = $this->conn->query($sql);
        if ($qry) {
            while ($row = $qry->fetch_assoc()) {
                $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
            }
        }
        return true;
    }

    public function update_settings_info() {
        $resp = ['status' => 'success', 'msg' => ''];
        foreach ($_POST as $key => $value) {
            if (!in_array($key, array("content"))) {
                $val = $this->conn->real_escape_string($value);
                $chk = $this->conn->query("SELECT * FROM system_info WHERE meta_field = '{$key}'");
                if ($chk && $chk->num_rows > 0) {
                    $this->conn->query("UPDATE system_info SET meta_value = '{$val}' WHERE meta_field = '{$key}'");
                } else {
                    $this->conn->query("INSERT INTO system_info SET meta_value = '{$val}', meta_field = '{$key}'");
                }
            }
        }

        if (isset($_POST['content']) && is_array($_POST['content'])) {
            foreach ($_POST['content'] as $k => $v) {
                file_put_contents(base_app . "{$k}.html", $v);
            }
        }

        // Handle Logo Upload
        if (isset($_FILES['img']) && $_FILES['img']['tmp_name'] != '') {
            $fname = 'uploads/logo-' . time() . '.png';
            $dir_path = base_app . $fname;
            $upload = $_FILES['img']['tmp_name'];
            $type = mime_content_type($upload);
            $allowed = array('image/png', 'image/jpeg');
            if (in_array($type, $allowed)) {
                $new_height = 200;
                $new_width = 200;
                list($width, $height) = getimagesize($upload);
                $t_image = imagecreatetruecolor($new_width, $new_height);
                imagealphablending($t_image, false);
                imagesavealpha($t_image, true);
                $gdImg = ($type == 'image/png') ? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
                if ($gdImg) {
                    imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                    imagepng($t_image, $dir_path);
                    imagedestroy($gdImg);
                    imagedestroy($t_image);

                    $chk = $this->conn->query("SELECT * FROM system_info WHERE meta_field = 'logo'");
                    if ($chk && $chk->num_rows > 0) {
                        $this->conn->query("UPDATE system_info SET meta_value = '{$fname}' WHERE meta_field = 'logo'");
                    } else {
                        $this->conn->query("INSERT INTO system_info SET meta_value = '{$fname}', meta_field = 'logo'");
                    }
                }
            }
        }

        // Handle Cover Upload
        if (isset($_FILES['cover']) && $_FILES['cover']['tmp_name'] != '') {
            $fname = 'uploads/cover-' . time() . '.png';
            $dir_path = base_app . $fname;
            $upload = $_FILES['cover']['tmp_name'];
            $type = mime_content_type($upload);
            $allowed = array('image/png', 'image/jpeg');
            if (in_array($type, $allowed)) {
                $new_height = 720;
                $new_width = 1280;
                list($width, $height) = getimagesize($upload);
                $t_image = imagecreatetruecolor($new_width, $new_height);
                $gdImg = ($type == 'image/png') ? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
                if ($gdImg) {
                    imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                    imagepng($t_image, $dir_path);
                    imagedestroy($gdImg);
                    imagedestroy($t_image);

                    $chk = $this->conn->query("SELECT * FROM system_info WHERE meta_field = 'cover'");
                    if ($chk && $chk->num_rows > 0) {
                        $this->conn->query("UPDATE system_info SET meta_value = '{$fname}' WHERE meta_field = 'cover'");
                    } else {
                        $this->conn->query("INSERT INTO system_info SET meta_value = '{$fname}', meta_field = 'cover'");
                    }
                }
            }
        }

        $this->update_system_info();
        $this->set_flashdata('success', 'System Info Successfully Updated.');
        return json_encode(['status' => 'success']);
    }

    public function set_userdata($field = '', $value = '') {
        if (!empty($field)) {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    public function userdata($field = '') {
        if (!empty($field)) {
            return isset($_SESSION['userdata'][$field]) ? $_SESSION['userdata'][$field] : null;
        }
        return false;
    }

    public function set_flashdata($flash = '', $value = '') {
        if (!empty($flash) && !empty($value)) {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
    }

    public function chk_flashdata($flash = '') {
        return isset($_SESSION['flashdata'][$flash]);
    }

    public function flashdata($flash = '') {
        if (!empty($flash)) {
            $tmp = isset($_SESSION['flashdata'][$flash]) ? $_SESSION['flashdata'][$flash] : null;
            unset($_SESSION['flashdata'][$flash]);
            return $tmp;
        }
        return false;
    }

    public function sess_des() {
        if (isset($_SESSION['userdata'])) {
            unset($_SESSION['userdata']);
        }
        unset($_SESSION['user_id']);
        unset($_SESSION['student_number']);
        unset($_SESSION['username']);
        unset($_SESSION['course']);
        unset($_SESSION['user_logged_in']);
        unset($_SESSION['admin_bypass_security']);
        return true;
    }

    public function clear_student_session() {
        unset($_SESSION['user_id']);
        unset($_SESSION['student_number']);
        unset($_SESSION['username']);
        unset($_SESSION['course']);
        unset($_SESSION['user_logged_in']);
        return true;
    }

    public function clear_staff_session() {
        if (isset($_SESSION['userdata'])) {
            unset($_SESSION['userdata']);
        }
        unset($_SESSION['admin_bypass_security']);
        return true;
    }

    public function info($field = '') {
        if (!empty($field)) {
            if (isset($_SESSION['system_info'][$field]) && $_SESSION['system_info'][$field] !== '') {
                return $_SESSION['system_info'][$field];
            }
            // Fallback query if session not loaded or field not cached
            $qry = $this->conn->query("SELECT meta_value FROM system_info WHERE meta_field = '{$field}' LIMIT 1");
            if ($qry && $qry->num_rows > 0) {
                $val = $qry->fetch_assoc()['meta_value'];
                $_SESSION['system_info'][$field] = $val;
                return $val;
            }
        }
        return false;
    }

    public function set_info($field = '', $value = '') {
        if (!empty($field) && !empty($value)) {
            $_SESSION['system_info'][$field] = $value;
        }
    }

    // Automated 5-Year Archival Life Cycle check
    public function check_archival_lifecycle() {
        if (!isset($_SESSION['lifecycle_checked']) || time() - $_SESSION['lifecycle_checked'] > 86400) {
            $this->conn->query("UPDATE archive_list SET status = 2 WHERE status = 1 AND date_created <= NOW() - INTERVAL 5 YEAR");
            // Also clean up expired approved requests older than 24 hours
            $this->conn->query("DELETE FROM request_archive_changes WHERE status = 'approved' AND action_type = 'edit' AND response_date IS NOT NULL AND response_date <= NOW() - INTERVAL 24 HOUR");
            $_SESSION['lifecycle_checked'] = time();
        }
    }
}

$_settings = new SystemSettings();
$_settings->load_system_info();
$_settings->check_archival_lifecycle();

$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
if ($action === 'update_settings') {
    echo $_settings->update_settings_info();
    exit;
}
