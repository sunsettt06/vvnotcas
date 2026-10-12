<?php
require_once(dirname(__DIR__) . '/config.php');

// Ensure only authenticated staff/admin can download templates
if (!isset($_SESSION['userdata']['id'])) {
    redirect('admin/login.php');
    exit;
}

$type = strtolower(trim($_GET['type'] ?? 'student'));

if ($type === 'facilitator') {
    $filename = "facilitator_template_" . date('Ymd') . ".csv";
    
    // Fetch active degree programs and departments for reference in sample data
    $dept_q = $conn->query("SELECT name FROM department_list WHERE status = 1 LIMIT 2");
    $depts = [];
    if ($dept_q) {
        while ($d = $dept_q->fetch_assoc()) $depts[] = $d['name'];
    }
    $d1 = $depts[0] ?? 'Department of Information Systems';
    $d2 = $depts[1] ?? 'Department of Business Management and Accountancy';

    $course_q = $conn->query("SELECT name FROM course_list WHERE status = 1 LIMIT 2");
    $courses = [];
    if ($course_q) {
        while ($c = $course_q->fetch_assoc()) $courses[] = $c['name'];
    }
    $c1 = $courses[0] ?? 'BSIS';
    $c2 = $courses[1] ?? 'BSA';

    $headers = ['email', 'firstname', 'middlename', 'lastname', 'department', 'course', 'gender'];
    $rows = [
        ['bsis@clarc.com', 'Roderick', 'F.', 'Mayo', $d1, $c1, 'Male'],
        ['bsa@clarc.com', 'Maria', 'S.', 'Santos', $d2, $c2, 'Female']
    ];
} else {
    // Default to student
    $filename = "student_template_" . date('Ymd') . ".csv";
    
    $course_q = $conn->query("SELECT name FROM course_list WHERE status = 1 LIMIT 2");
    $courses = [];
    if ($course_q) {
        while ($c = $course_q->fetch_assoc()) $courses[] = $c['name'];
    }
    $c1 = $courses[0] ?? 'BSIS';
    $c2 = $courses[1] ?? 'BSA';
    $year = date('Y');

    $headers = ['student_number', 'firstname', 'middle_name', 'lastname', 'birthdate', 'course', 'year'];
    $rows = [
        ['IS001G21', 'Trisha', 'Dionisio', 'Abarracoso', '2002-06-06', $c1, $year],
        ['IS002G21', 'Juan', 'Protacio', 'Dela Cruz', '2003-08-15', $c2, $year]
    ];
}

// Send HTTP headers to force Excel download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Output UTF-8 BOM so Microsoft Excel automatically recognizes encoding and delimiters properly
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');
fputcsv($output, $headers);
foreach ($rows as $row) {
    fputcsv($output, $row);
}
fclose($output);
exit;
