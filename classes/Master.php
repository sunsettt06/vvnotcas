<?php
require_once(dirname(__DIR__) . '/config.php');

class Master extends DBConnection {
    private $settings;

    public function __construct() {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function __destruct() {
        parent::__destruct();
    }

    public function save_department() {
        extract($_POST);
        $name = $this->conn->real_escape_string($name ?? '');
        $description = trim($description ?? '');
        $status = isset($status) ? intval($status) : 1;

        $id = isset($id) ? intval($id) : 0;
        $check = $this->conn->query("SELECT * FROM `department_list` WHERE `name`='{$name}' " . ($id > 0 ? " AND id != '{$id}'" : ""))->num_rows;
        if ($check > 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'Department Name Already Exists.'));
        }

        $course_ids = isset($_POST['course_ids']) && is_array($_POST['course_ids']) ? $_POST['course_ids'] : [];
        $sanitized_course_ids = [];
        foreach ($course_ids as $cid) {
            $cid = intval($cid);
            if ($cid > 0) {
                $sanitized_course_ids[] = $cid;
            }
        }

        // Auto-generate description / program scope if description is left empty but courses are selected
        if (empty($description) && !empty($sanitized_course_ids)) {
            $c_in = implode(',', $sanitized_course_ids);
            $c_query = $this->conn->query("SELECT name FROM `course_list` WHERE id IN ({$c_in}) ORDER BY name ASC");
            $c_names = [];
            if ($c_query) {
                while ($cr = $c_query->fetch_assoc()) {
                    $c_names[] = $cr['name'];
                }
            }
            if (!empty($c_names)) {
                $description = implode(' | ', $c_names);
            }
        }

        $description_escaped = $this->conn->real_escape_string($description);

        if (empty($id)) {
            $sql = "INSERT INTO `department_list` SET `name`='{$name}', `description`='{$description_escaped}', `status`='{$status}'";
        } else {
            $sql = "UPDATE `department_list` SET `name`='{$name}', `description`='{$description_escaped}', `status`='{$status}' WHERE id = '{$id}'";
        }

        $save = $this->conn->query($sql);
        if ($save) {
            $dept_id = empty($id) ? $this->conn->insert_id : $id;

            // Associate selected courses with this department
            if (!empty($sanitized_course_ids)) {
                $c_in = implode(',', $sanitized_course_ids);
                $this->conn->query("UPDATE `course_list` SET `department_id` = '{$dept_id}' WHERE id IN ({$c_in})");
                $this->conn->query("UPDATE `course_list` SET `department_id` = NULL WHERE `department_id` = '{$dept_id}' AND id NOT IN ({$c_in})");
            } else {
                $this->conn->query("UPDATE `course_list` SET `department_id` = NULL WHERE `department_id` = '{$dept_id}'");
            }

            $msg = empty($id) ? "Department details successfully added." : "Department details have been updated successfully.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(array('status' => 'success', 'msg' => $msg));
        } else {
            return json_encode(array('status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error));
        }
    }

    public function delete_department() {
        extract($_POST);
        $id = intval($id ?? 0);
        $this->conn->query("UPDATE `course_list` SET `department_id` = NULL WHERE department_id = '{$id}'");
        $del = $this->conn->query("DELETE FROM `department_list` WHERE id = '{$id}'");
        if ($del) {
            $this->settings->set_flashdata('success', "Department has been deleted successfully.");
            return json_encode(array('status' => 'success'));
        } else {
            return json_encode(array('status' => 'failed', 'error' => $this->conn->error));
        }
    }

    public function save_course() {
        extract($_POST);
        $name = $this->conn->real_escape_string($name ?? '');
        $description = $this->conn->real_escape_string($description ?? '');
        $department_id = intval($department_id ?? 0);
        $status = isset($status) ? intval($status) : 1;
        $id = isset($id) ? intval($id) : 0;

        $check = $this->conn->query("SELECT * FROM `course_list` WHERE `name`='{$name}' AND `department_id` = '{$department_id}' " . ($id > 0 ? " AND id != '{$id}'" : ""))->num_rows;
        if ($check > 0) {
            return json_encode(array('status' => 'failed', 'msg' => 'Course Name already exists in this Department.'));
        }

        $dept_val = $department_id > 0 ? "'{$department_id}'" : "NULL";
        if (empty($id)) {
            $sql = "INSERT INTO `course_list` SET `department_id`={$dept_val}, `name`='{$name}', `description`='{$description}', `status`='{$status}'";
        } else {
            $sql = "UPDATE `course_list` SET `department_id`={$dept_val}, `name`='{$name}', `description`='{$description}', `status`='{$status}' WHERE id = '{$id}'";
        }

        $save = $this->conn->query($sql);
        if ($save) {
            $msg = empty($id) ? "Course details successfully added." : "Course details have been updated successfully.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(array('status' => 'success', 'msg' => $msg));
        } else {
            return json_encode(array('status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error));
        }
    }

    public function delete_course() {
        extract($_POST);
        $id = intval($id ?? 0);
        $del = $this->conn->query("DELETE FROM `course_list` WHERE id = '{$id}'");
        if ($del) {
            $this->settings->set_flashdata('success', "Course has been deleted successfully.");
            return json_encode(array('status' => 'success'));
        } else {
            return json_encode(array('status' => 'failed', 'error' => $this->conn->error));
        }
    }

    public function save_archive() {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        // Auto-generate Archive Code if new
        if (empty($id)) {
            $pref = date("Ym");
            $code = sprintf("%'.04d", 1);
            while (true) {
                $check = $this->conn->query("SELECT * FROM `archive_list` WHERE archive_code = '{$pref}{$code}'")->num_rows;
                if ($check > 0) {
                    $code = sprintf("%'.04d", abs($code) + 1);
                } else {
                    break;
                }
            }
            $archive_code = $pref . $code;
            $facilitator_id = $this->settings->userdata('id') ?: null;
            $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : ($this->settings->userdata('course_id') ?: 0);
        } else {
            $exist = $this->conn->query("SELECT * FROM `archive_list` WHERE id = '{$id}'")->fetch_assoc();
            $archive_code = $exist['archive_code'];
            $facilitator_id = $exist['facilitator_id'];
            $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : $exist['course_id'];
        }

        $title = $this->conn->real_escape_string($_POST['title'] ?? '');
        $year = intval($_POST['year'] ?? date('Y'));
        $abstract = $this->conn->real_escape_string($_POST['abstract'] ?? '');

        // Handle authors
        $members = '';
        if (isset($_POST['members'])) {
            if (is_array($_POST['members'])) {
                $clean_members = array_filter(array_map('trim', $_POST['members']));
                $members = $this->conn->real_escape_string(implode(", ", $clean_members));
            } else {
                $members = $this->conn->real_escape_string(trim($_POST['members']));
            }
        }

        // Handle keywords
        $keywords = '';
        if (isset($_POST['keywords'])) {
            if (is_array($_POST['keywords'])) {
                $clean_kw = array_filter(array_map('trim', $_POST['keywords']));
                $keywords = $this->conn->real_escape_string(implode(", ", $clean_kw));
            } else {
                $keywords = $this->conn->real_escape_string(trim($_POST['keywords']));
            }
        }

        // Validate PDF if uploaded
        if (isset($_FILES['pdf']) && !empty($_FILES['pdf']['tmp_name'])) {
            $type = mime_content_type($_FILES['pdf']['tmp_name']);
            if ($type !== "application/pdf") {
                return json_encode(array('status' => 'failed', 'msg' => 'Invalid document file type. Only genuine PDF files are permitted.'));
            }
        }

        if (empty($id)) {
            $sql = "INSERT INTO `archive_list` SET 
                `archive_code` = '{$archive_code}',
                `course_id` = '{$course_id}',
                `year` = '{$year}',
                `title` = '{$title}',
                `abstract` = '{$abstract}',
                `members` = '{$members}',
                `keywords` = '{$keywords}',
                `status` = 0,
                `facilitator_id` = " . ($facilitator_id ? "'{$facilitator_id}'" : "NULL");
        } else {
            $sql = "UPDATE `archive_list` SET 
                `course_id` = '{$course_id}',
                `year` = '{$year}',
                `title` = '{$title}',
                `abstract` = '{$abstract}',
                `members` = '{$members}',
                `keywords` = '{$keywords}',
                `status` = 0,
                `resubmit_status` = 1
                WHERE id = '{$id}'";
        }

        $save = $this->conn->query($sql);
        if ($save) {
            $aid = !empty($id) ? $id : $this->conn->insert_id;

            // Handle Removal of Cover Banner
            if (!empty($id) && isset($_POST['remove_img']) && $_POST['remove_img'] == '1' && (empty($_FILES['img']['tmp_name']))) {
                $curr = $this->conn->query("SELECT banner_path FROM archive_list WHERE id = '{$aid}'")->fetch_assoc();
                if (!empty($curr['banner_path'])) {
                    $bfile = base_app . explode('?', $curr['banner_path'])[0];
                    if (is_file($bfile)) @unlink($bfile);
                }
                $this->conn->query("UPDATE archive_list SET `banner_path` = NULL WHERE id = '{$aid}'");
            }

            // Handle Cover Banner Upload
            if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
                if (!is_dir(base_app . 'uploads/banners')) {
                    mkdir(base_app . 'uploads/banners', 0777, true);
                }
                $fname = 'uploads/banners/archive-' . $aid . '.png';
                $dir_path = base_app . $fname;
                $upload = $_FILES['img']['tmp_name'];
                $type = mime_content_type($upload);
                if (in_array($type, ['image/png', 'image/jpeg'])) {
                    if (function_exists('imagecreatetruecolor') && function_exists('imagecopyresampled')) {
                        $new_width = 1280;
                        $new_height = 720;
                        list($width, $height) = getimagesize($upload);
                        $t_image = imagecreatetruecolor($new_width, $new_height);
                        $gdImg = ($type == 'image/png') ? (function_exists('imagecreatefrompng') ? imagecreatefrompng($upload) : null) : (function_exists('imagecreatefromjpeg') ? imagecreatefromjpeg($upload) : null);
                        if ($gdImg) {
                            imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                            if (is_file($dir_path)) unlink($dir_path);
                            imagepng($t_image, $dir_path);
                            imagedestroy($gdImg);
                            imagedestroy($t_image);
                            $this->conn->query("UPDATE archive_list SET `banner_path` = '{$fname}?v=" . time() . "' WHERE id = '{$aid}'");
                        } elseif (move_uploaded_file($upload, $dir_path)) {
                            $this->conn->query("UPDATE archive_list SET `banner_path` = '{$fname}?v=" . time() . "' WHERE id = '{$aid}'");
                        }
                    } elseif (move_uploaded_file($upload, $dir_path)) {
                        $this->conn->query("UPDATE archive_list SET `banner_path` = '{$fname}?v=" . time() . "' WHERE id = '{$aid}'");
                    }
                }
            }

            // Handle Removal of PDF Document
            if (!empty($id) && isset($_POST['remove_pdf']) && $_POST['remove_pdf'] == '1' && (empty($_FILES['pdf']['tmp_name']))) {
                $curr = $this->conn->query("SELECT document_path FROM archive_list WHERE id = '{$aid}'")->fetch_assoc();
                if (!empty($curr['document_path'])) {
                    $dfile = base_app . explode('?', $curr['document_path'])[0];
                    if (is_file($dfile)) @unlink($dfile);
                }
                $this->conn->query("UPDATE archive_list SET `document_path` = NULL WHERE id = '{$aid}'");
            }

            // Handle PDF Document Upload
            if (isset($_FILES['pdf']) && !empty($_FILES['pdf']['tmp_name'])) {
                if (!is_dir(base_app . 'uploads/pdf')) {
                    mkdir(base_app . 'uploads/pdf', 0777, true);
                }
                $fname = 'uploads/pdf/archive-' . $aid . '.pdf';
                $dir_path = base_app . $fname;
                if (move_uploaded_file($_FILES['pdf']['tmp_name'], $dir_path)) {
                    $this->conn->query("UPDATE archive_list SET `document_path` = '{$fname}?v=" . time() . "' WHERE id = '{$aid}'");
                }
            }

            $msg = empty($id) ? "Academic archive submitted successfully. Status is Pending Review." : "Archive resubmitted successfully for review.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(array('status' => 'success', 'id' => $aid, 'msg' => $msg));
        } else {
            return json_encode(array('status' => 'failed', 'msg' => 'Failed to save archive: ' . $this->conn->error));
        }
    }

    public function trash_archive() {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid archive ID']);
        }
        $check = $this->conn->query("SELECT id, archive_code, title FROM `archive_list` WHERE id = '{$id}'");
        if ($check && $check->num_rows > 0) {
            $row = $check->fetch_assoc();
            $trash = $this->conn->query("UPDATE `archive_list` SET delete_flag = 1, date_deleted = NOW() WHERE id = '{$id}'");
            if ($trash) {
                $code = htmlspecialchars($row['archive_code']);
                $msg = "Archive [{$code}] has been moved to Trash. You can retrieve it anytime from the Trash Bin.";
                $this->settings->set_flashdata('success', $msg);
                return json_encode(['status' => 'success', 'msg' => $msg]);
            } else {
                return json_encode(['status' => 'failed', 'error' => 'Database error: ' . $this->conn->error]);
            }
        } else {
            return json_encode(['status' => 'failed', 'error' => 'Archive record not found.']);
        }
    }

    public function restore_archive() {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid archive ID']);
        }
        $check = $this->conn->query("SELECT id, archive_code, title FROM `archive_list` WHERE id = '{$id}' AND delete_flag = 1");
        if ($check && $check->num_rows > 0) {
            $row = $check->fetch_assoc();
            $restore = $this->conn->query("UPDATE `archive_list` SET delete_flag = 0, date_deleted = NULL WHERE id = '{$id}'");
            if ($restore) {
                $code = htmlspecialchars($row['archive_code']);
                $msg = "Archive [{$code}] has been successfully retrieved and restored to the active directory.";
                $this->settings->set_flashdata('success', $msg);
                return json_encode(['status' => 'success', 'msg' => $msg]);
            } else {
                return json_encode(['status' => 'failed', 'error' => 'Database error: ' . $this->conn->error]);
            }
        } else {
            return json_encode(['status' => 'failed', 'error' => 'Archived study not found in trash.']);
        }
    }

    public function restore_all_trash() {
        $check = $this->conn->query("SELECT COUNT(*) as c FROM `archive_list` WHERE delete_flag = 1");
        $count = $check->fetch_assoc()['c'] ?? 0;
        if ($count <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Trash is already empty.']);
        }

        $restore = $this->conn->query("UPDATE `archive_list` SET delete_flag = 0, date_deleted = NULL WHERE delete_flag = 1");
        if ($restore) {
            $msg = "All {$count} trashed study archive(s) have been successfully retrieved and restored.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        } else {
            return json_encode(['status' => 'failed', 'error' => 'Database error: ' . $this->conn->error]);
        }
    }

    public function delete_archive_permanently() {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid archive ID']);
        }

        $this->conn->begin_transaction();
        try {
            $this->conn->query("DELETE FROM `request_archive_changes` WHERE archive_id = '{$id}'");
            $this->conn->query("DELETE FROM `award_list` WHERE archive_id = '{$id}'");
            $get = $this->conn->query("SELECT * FROM `archive_list` WHERE id = '{$id}'");
            if ($get && $get->num_rows > 0) {
                $row = $get->fetch_assoc();
                $this->conn->query("DELETE FROM `archive_list` WHERE id = '{$id}'");

                // Unlink files permanently only after user explicitly purges from trash
                if (!empty($row['banner_path'])) {
                    $bfile = base_app . explode('?', $row['banner_path'])[0];
                    if (is_file($bfile)) @unlink($bfile);
                }
                if (!empty($row['document_path'])) {
                    $dfile = base_app . explode('?', $row['document_path'])[0];
                    if (is_file($dfile)) @unlink($dfile);
                }

                $this->conn->commit();
                $code = htmlspecialchars($row['archive_code']);
                $msg = "Archive [{$code}] and all uploaded documents permanently purged.";
                $this->settings->set_flashdata('success', $msg);
                return json_encode(['status' => 'success', 'msg' => $msg]);
            } else {
                $this->conn->rollback();
                return json_encode(['status' => 'failed', 'error' => 'Archive not found.']);
            }
        } catch (Exception $e) {
            $this->conn->rollback();
            return json_encode(['status' => 'failed', 'error' => $e->getMessage()]);
        }
    }

    public function empty_trash() {
        $this->conn->begin_transaction();
        try {
            $trashed = $this->conn->query("SELECT * FROM `archive_list` WHERE delete_flag = 1");
            $count = 0;
            if ($trashed && $trashed->num_rows > 0) {
                while ($row = $trashed->fetch_assoc()) {
                    $aid = $row['id'];
                    $this->conn->query("DELETE FROM `request_archive_changes` WHERE archive_id = '{$aid}'");
                    $this->conn->query("DELETE FROM `award_list` WHERE archive_id = '{$aid}'");
                    if (!empty($row['banner_path'])) {
                        $bfile = base_app . explode('?', $row['banner_path'])[0];
                        if (is_file($bfile)) @unlink($bfile);
                    }
                    if (!empty($row['document_path'])) {
                        $dfile = base_app . explode('?', $row['document_path'])[0];
                        if (is_file($dfile)) @unlink($dfile);
                    }
                    $count++;
                }
                $this->conn->query("DELETE FROM `archive_list` WHERE delete_flag = 1");
            }
            $this->conn->commit();
            $msg = "Trash successfully emptied. {$count} archive(s) and associated files permanently deleted.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        } catch (Exception $e) {
            $this->conn->rollback();
            return json_encode(['status' => 'failed', 'error' => $e->getMessage()]);
        }
    }

    public function delete_archive() {
        // If permanent flag is requested, perform permanent purge; otherwise safely soft-delete to trash
        if (isset($_POST['permanent']) && $_POST['permanent'] == 1) {
            return $this->delete_archive_permanently();
        }
        return $this->trash_archive();
    }

    public function update_status() {
        extract($_POST);
        $id = intval($id ?? 0);
        $status = intval($status ?? 0);

        $extra_sql = ($status == 1) ? ", resubmit_status = 0" : "";
        $update = $this->conn->query("UPDATE `archive_list` SET status = '{$status}'{$extra_sql} WHERE id = '{$id}'");
        if ($update) {
            $statusText = ($status == 1) ? 'Released' : (($status == 2) ? 'Archived' : 'Pending Release');
            $msg = "Archive status has been updated to {$statusText}.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        } else {
            return json_encode(['status' => 'failed', 'msg' => 'Database error: ' . $this->conn->error]);
        }
    }

    public function request_archive_change() {
        extract($_POST);
        $archive_id = intval($archive_id ?? 0);
        $action_type = in_array($action_type, ['edit', 'delete']) ? $action_type : 'edit';
        $reason = $this->conn->real_escape_string($reason ?? '');
        $facilitator_id = $this->settings->userdata('id') ?: intval($facilitator_id ?? 0);

        $arch = $this->conn->query("SELECT title FROM archive_list WHERE id = '{$archive_id}'")->fetch_assoc();
        $title = $this->conn->real_escape_string($arch['title'] ?? '');

        // Check for existing pending request
        $chk = $this->conn->query("SELECT id FROM request_archive_changes WHERE archive_id = '{$archive_id}' AND status = 'pending'");
        if ($chk && $chk->num_rows > 0) {
            return json_encode(['status' => 'failed', 'msg' => 'A pending request already exists for this archive.']);
        }

        // Clean up any old historical change request for this archive so no duplicate rows exist
        $this->conn->query("DELETE FROM request_archive_changes WHERE archive_id = '{$archive_id}'");

        $sql = "INSERT INTO request_archive_changes SET 
            archive_id = '{$archive_id}',
            title = '{$title}',
            facilitator_id = '{$facilitator_id}',
            action_type = '{$action_type}',
            reason = '{$reason}',
            status = 'pending'";

        if ($this->conn->query($sql)) {
            $this->settings->set_flashdata('success', 'Your change request has been submitted for administrative review.');
            return json_encode(['status' => 'success', 'msg' => 'Request submitted successfully.']);
        } else {
            return json_encode(['status' => 'failed', 'msg' => 'Error: ' . $this->conn->error]);
        }
    }

    public function respond_archive_request() {
        extract($_POST);
        $id = intval($id ?? 0);
        $status = in_array($status, ['approved', 'rejected']) ? $status : 'rejected';
        $response = $this->conn->real_escape_string($response ?? '');

        $req = $this->conn->query("SELECT * FROM request_archive_changes WHERE id = '{$id}'")->fetch_assoc();
        if (!$req) {
            return json_encode(['status' => 'failed', 'msg' => 'Request not found.']);
        }

        if ($status === 'approved' && $req['action_type'] === 'delete') {
            // Delete archive right away
            $_POST['id'] = $req['archive_id'];
            $this->delete_archive();
        }

        $update = $this->conn->query("UPDATE request_archive_changes SET 
            status = '{$status}',
            response = '{$response}',
            response_date = NOW()
            WHERE id = '{$id}'");

        if ($update) {
            $msg = "Request marked as {$status}.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        } else {
            return json_encode(['status' => 'failed', 'msg' => 'Database error: ' . $this->conn->error]);
        }
    }

    public function cancel_archive_request() {
        extract($_POST);
        $id = intval($id ?? 0);
        $del = $this->conn->query("DELETE FROM request_archive_changes WHERE id = '{$id}' AND status = 'pending'");
        if ($del) {
            return json_encode(['status' => 'success']);
        } else {
            return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
        }
    }

    public function evaluator_return_archive() {
        extract($_POST);
        $archive_id = intval($archive_id ?? 0);
        $remarks = trim($remarks ?? '');

        if ($archive_id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid research archive ID.']);
        }

        if (empty($remarks)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please provide evaluation remarks explaining what needs to be revised.']);
        }

        // Verify staff access (Admin or Evaluator)
        $current_login_type = $this->settings->userdata('login_type') ?? ($_SESSION['userdata']['login_type'] ?? null);
        $current_role = $this->settings->userdata('role') ?? ($_SESSION['userdata']['role'] ?? null);
        $current_type = $this->settings->userdata('type') ?? ($_SESSION['userdata']['type'] ?? null);
        $is_staff = ($current_login_type == 1) || in_array($current_role, ['admin', 'evaluator']) || in_array($current_type, [1, 2]);

        if (!$is_staff) {
            return json_encode(['status' => 'failed', 'msg' => 'Unauthorized action. Only Evaluators and Administrators can return research studies.']);
        }

        $qry = $this->conn->query("SELECT * FROM archive_list WHERE id = '{$archive_id}'");
        if (!$qry || $qry->num_rows == 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Research archive not found.']);
        }
        $arch = $qry->fetch_assoc();
        $facilitator_id = intval($arch['facilitator_id'] ?? 0);
        $title = $this->conn->real_escape_string($arch['title'] ?? '');
        $safe_remarks = $this->conn->real_escape_string($remarks);

        // Record in request_archive_changes with action_type='edit', status='approved' so it immediately opens the 24-hr revision window
        $existing = $this->conn->query("SELECT id FROM request_archive_changes WHERE archive_id = '{$archive_id}' ORDER BY id DESC LIMIT 1");
        if ($existing && $existing->num_rows > 0) {
            $ex_id = $existing->fetch_assoc()['id'];
            $this->conn->query("UPDATE request_archive_changes SET 
                `title` = '{$title}',
                `facilitator_id` = '{$facilitator_id}',
                `action_type` = 'edit',
                `reason` = 'Evaluator requested revisions prior to publication.',
                `status` = 'approved',
                `response` = '{$safe_remarks}',
                `request_date` = NOW(),
                `response_date` = NOW()
                WHERE id = '{$ex_id}'");
            // Remove any other duplicate entries for this archive if any exist
            $this->conn->query("DELETE FROM request_archive_changes WHERE archive_id = '{$archive_id}' AND id != '{$ex_id}'");
        } else {
            $this->conn->query("INSERT INTO request_archive_changes SET 
                `archive_id` = '{$archive_id}',
                `title` = '{$title}',
                `facilitator_id` = '{$facilitator_id}',
                `action_type` = 'edit',
                `reason` = 'Evaluator requested revisions prior to publication.',
                `status` = 'approved',
                `response` = '{$safe_remarks}',
                `request_date` = NOW(),
                `response_date` = NOW()");
        }

        // Set status in archive_list: resubmit_status = 2 (Returned for Revision) and status = 0 (Pending Review)
        $update = $this->conn->query("UPDATE archive_list SET `status` = 0, `resubmit_status` = 2 WHERE id = '{$archive_id}'");

        if ($update) {
            $msg = "Research archive has been returned to the facilitator for revision.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        } else {
            return json_encode(['status' => 'failed', 'msg' => 'Database error: ' . $this->conn->error]);
        }
    }

    public function save_award() {
        extract($_POST);
        $id = isset($id) ? intval($id) : 0;
        $school_year = $this->conn->real_escape_string(trim($school_year ?? ''));
        $award_name = $this->conn->real_escape_string(trim($award_name ?? ''));
        $award_category = 'project';
        $archive_id = (!empty($archive_id) && intval($archive_id) > 0) ? intval($archive_id) : "NULL";
        $recipient_name = $this->conn->real_escape_string(trim($recipient_name ?? ''));
        
        // Process multiple individual awardees
        $individual_awardees = '';
        if (isset($_POST['individual_names']) && is_array($_POST['individual_names'])) {
            $indiv_items = [];
            foreach ($_POST['individual_names'] as $idx => $iname) {
                $iname = trim($iname);
                $iaward = trim($_POST['individual_awards'][$idx] ?? '');
                if (!empty($iname) || !empty($iaward)) {
                    $indiv_items[] = [
                        'name' => $iname,
                        'award' => $iaward
                    ];
                }
            }
            if (!empty($indiv_items)) {
                $individual_awardees = $this->conn->real_escape_string(json_encode($indiv_items, JSON_UNESCAPED_UNICODE));
            }
        } elseif (!empty($_POST['individual_awardees'])) {
            $individual_awardees = $this->conn->real_escape_string(trim($_POST['individual_awardees']));
        }

        $course_id = isset($course_id) ? intval($course_id) : 0;
        $citation = $this->conn->real_escape_string(trim($citation ?? ''));
        $date_awarded = !empty($date_awarded) ? "'" . $this->conn->real_escape_string(trim($date_awarded)) . "'" : "NULL";
        $status = isset($status) ? intval($status) : 1;

        if (empty($school_year) || empty($award_name) || empty($recipient_name) || empty($course_id)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please fill in all required fields (Year, Award Name, Authors/Recipients, Degree Program).']);
        }

        if (empty($id)) {
            $sql = "INSERT INTO `award_list` (`school_year`, `award_name`, `award_category`, `archive_id`, `recipient_name`, `individual_awardees`, `course_id`, `citation`, `date_awarded`, `status`) 
                    VALUES ('{$school_year}', '{$award_name}', '{$award_category}', {$archive_id}, '{$recipient_name}', '{$individual_awardees}', '{$course_id}', '{$citation}', {$date_awarded}, '{$status}')";
            $save = $this->conn->query($sql);
            $aid = $this->conn->insert_id;
        } else {
            $sql = "UPDATE `award_list` SET 
                    `school_year` = '{$school_year}', 
                    `award_name` = '{$award_name}', 
                    `award_category` = '{$award_category}', 
                    `archive_id` = {$archive_id}, 
                    `recipient_name` = '{$recipient_name}', 
                    `individual_awardees` = '{$individual_awardees}', 
                    `course_id` = '{$course_id}', 
                    `citation` = '{$citation}', 
                    `date_awarded` = {$date_awarded}, 
                    `status` = '{$status}' 
                    WHERE id = '{$id}'";
            $save = $this->conn->query($sql);
            $aid = $id;
        }

        if ($save) {
            // Check if remove photo requested
            if (!empty($_POST['remove_photo']) && $_POST['remove_photo'] == 1) {
                $old = $this->conn->query("SELECT photo_path FROM `award_list` WHERE id = '{$aid}'")->fetch_assoc();
                if (!empty($old['photo_path'])) {
                    $clean_p = explode('?', $old['photo_path'])[0];
                    if (is_file(base_app . $clean_p)) {
                        @unlink(base_app . $clean_p);
                    }
                }
                $this->conn->query("UPDATE `award_list` SET `photo_path` = NULL WHERE id = '{$aid}'");
            }

            // Check for photo upload
            if (isset($_FILES['photo']) && !empty($_FILES['photo']['tmp_name'])) {
                if (!is_dir(base_app . 'uploads/awards')) {
                    mkdir(base_app . 'uploads/awards', 0777, true);
                }
                $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $fname = 'uploads/awards/award-' . $aid . '.' . ($ext ? strtolower($ext) : 'jpg');
                $target_path = base_app . $fname;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_path)) {
                    $this->conn->query("UPDATE `award_list` SET `photo_path` = '{$fname}?v=" . time() . "' WHERE id = '{$aid}'");
                }
            }

            $msg = empty($id) ? "Award recognition added successfully." : "Award details updated successfully.";
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success', 'msg' => $msg]);
        } else {
            return json_encode(['status' => 'failed', 'msg' => 'An error occurred: ' . $this->conn->error]);
        }
    }

    public function delete_award() {
        extract($_POST);
        $id = intval($id ?? 0);
        $old = $this->conn->query("SELECT photo_path FROM `award_list` WHERE id = '{$id}'")->fetch_assoc();
        if (!empty($old['photo_path'])) {
            $clean_p = explode('?', $old['photo_path'])[0];
            if (is_file(base_app . $clean_p)) {
                @unlink(base_app . $clean_p);
            }
        }
        $del = $this->conn->query("DELETE FROM `award_list` WHERE id = '{$id}'");
        if ($del) {
            $this->settings->set_flashdata('success', "Award entry has been removed.");
            return json_encode(['status' => 'success']);
        } else {
            return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
        }
    }
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
switch ($action) {
    case 'save_department':
        echo $Master->save_department();
        break;
    case 'delete_department':
        echo $Master->delete_department();
        break;
    case 'save_course':
        echo $Master->save_course();
        break;
    case 'delete_course':
        echo $Master->delete_course();
        break;
    case 'save_archive':
        echo $Master->save_archive();
        break;
    case 'trash_archive':
        echo $Master->trash_archive();
        break;
    case 'restore_archive':
        echo $Master->restore_archive();
        break;
    case 'restore_all_trash':
        echo $Master->restore_all_trash();
        break;
    case 'delete_archive_permanently':
    case 'purge_archive':
        echo $Master->delete_archive_permanently();
        break;
    case 'empty_trash':
        echo $Master->empty_trash();
        break;
    case 'delete_archive':
        echo $Master->delete_archive();
        break;
    case 'update_status':
        echo $Master->update_status();
        break;
    case 'request_archive_change':
        echo $Master->request_archive_change();
        break;
    case 'respond_archive_request':
        echo $Master->respond_archive_request();
        break;
    case 'cancel_archive_request':
        echo $Master->cancel_archive_request();
        break;
    case 'evaluator_return_archive':
        echo $Master->evaluator_return_archive();
        break;
    case 'save_award':
        echo $Master->save_award();
        break;
    case 'delete_award':
        echo $Master->delete_award();
        break;
    case 'none':
        break;
    default:
        echo json_encode(['status' => 'error', 'msg' => 'Invalid action']);
        break;
}
