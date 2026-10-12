<?php
// Handle Facilitator CSV Import
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_FILES['csv_file'])) {
    if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, "r");
        $imported = 0;
        $row_idx = 0;
        $header_map = [];

        // Preload departments and courses for fast matching
        $dept_map = [];
        $dept_res = $conn->query("SELECT id, name FROM department_list");
        if ($dept_res) {
            while ($dr = $dept_res->fetch_assoc()) {
                $dept_map[strtolower(trim($dr['name']))] = intval($dr['id']);
                $dept_map[strval($dr['id'])] = intval($dr['id']);
            }
        }

        $course_map = [];
        $course_dept_map = [];
        $course_res = $conn->query("SELECT id, department_id, name FROM course_list");
        if ($course_res) {
            while ($cr = $course_res->fetch_assoc()) {
                $course_map[strtolower(trim($cr['name']))] = intval($cr['id']);
                $course_map[strval($cr['id'])] = intval($cr['id']);
                $course_dept_map[intval($cr['id'])] = intval($cr['department_id']);
            }
        }

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $row_idx++;
            // Remove UTF-8 BOM from first column if present
            if ($row_idx == 1 && isset($data[0])) {
                $data[0] = preg_replace('/[\xEF\xBB\xBF]/', '', $data[0]);
            }

            // Check if row 1 is a header row
            if ($row_idx == 1) {
                $lowered = array_map(function($v) { return strtolower(trim($v)); }, $data);
                if (in_array('email', $lowered) || in_array('firstname', $lowered) || in_array('first name', $lowered) || in_array('username', $lowered)) {
                    foreach ($lowered as $idx => $col_name) {
                        $col_clean = str_replace([' ', '_', '-'], '', $col_name);
                        $header_map[$col_clean] = $idx;
                    }
                    continue; // Skip header row
                }
            }

            if (empty(array_filter($data))) continue;

            // Extract values based on header_map or default positional order
            if (!empty($header_map)) {
                $email = trim($data[$header_map['email'] ?? ($header_map['username'] ?? -1)] ?? '');
                $fn = trim($data[$header_map['firstname'] ?? ($header_map['first'] ?? -1)] ?? '');
                $mn = trim($data[$header_map['middlename'] ?? ($header_map['middle'] ?? -1)] ?? '');
                $ln = trim($data[$header_map['lastname'] ?? ($header_map['last'] ?? -1)] ?? '');
                $dept_val = trim($data[$header_map['department'] ?? ($header_map['departmentid'] ?? -1)] ?? '');
                $course_val = trim($data[$header_map['course'] ?? ($header_map['courseid'] ?? ($header_map['program'] ?? -1))] ?? '');
                $gender = trim($data[$header_map['gender'] ?? -1] ?? 'Unspecified');
            } else {
                $email = trim($data[0] ?? '');
                $fn = trim($data[1] ?? '');
                $mn = trim($data[2] ?? '');
                $ln = trim($data[3] ?? '');
                $dept_val = trim($data[4] ?? '');
                $course_val = trim($data[5] ?? '');
                $gender = trim($data[6] ?? 'Unspecified');
            }

            if (empty($email) || empty($fn) || empty($ln)) {
                continue;
            }

            // Match course
            $course_id = 0;
            $c_key = strtolower($course_val);
            if (isset($course_map[$c_key])) {
                $course_id = $course_map[$c_key];
            } else {
                foreach ($course_map as $cname => $cid) {
                    if (!is_numeric($cname) && !empty($c_key) && (strpos($cname, $c_key) !== false || strpos($c_key, $cname) !== false)) {
                        $course_id = $cid;
                        break;
                    }
                }
            }

            // Match department
            $department_id = 0;
            $d_key = strtolower($dept_val);
            if (isset($dept_map[$d_key])) {
                $department_id = $dept_map[$d_key];
            } elseif ($course_id > 0 && isset($course_dept_map[$course_id])) {
                $department_id = $course_dept_map[$course_id];
            } else {
                foreach ($dept_map as $dname => $did) {
                    if (!is_numeric($dname) && !empty($d_key) && (strpos($dname, $d_key) !== false || strpos($d_key, $dname) !== false)) {
                        $department_id = $did;
                        break;
                    }
                }
            }

            // Normalize gender
            $g_clean = ucfirst(strtolower($gender));
            $gender = in_array($g_clean, ['Male', 'Female']) ? $g_clean : 'Unspecified';

            // Check if facilitator already exists in facilitator_list
            $chk = $conn->prepare("SELECT id FROM facilitator_list WHERE LOWER(email) = LOWER(?)");
            $chk->bind_param("s", $email);
            $chk->execute();
            $chk_res = $chk->get_result();
            if ($chk_res->num_rows == 0) {
                $ins = $conn->prepare("INSERT INTO facilitator_list (firstname, middlename, lastname, email, department_id, course_id, gender, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, '', 0)");
                $ins->bind_param("ssssiis", $fn, $mn, $ln, $email, $department_id, $course_id, $gender);
                if ($ins->execute()) {
                    $imported++;
                }
                $ins->close();
            }
            $chk->close();
        }
        fclose($handle);
        $_settings->set_flashdata('success', "CSV Import completed! {$imported} facilitator records added to the master roster.");
        echo "<script>window.location.href = '" . base_url . "admin/?page=facilitator';</script>";
        exit;
    }
}

$facs = $conn->query("SELECT f.*, d.name as department_name, c.name as course_name 
    FROM facilitator_list f 
    LEFT JOIN department_list d ON f.department_id = d.id 
    LEFT JOIN course_list c ON f.course_id = c.id 
    ORDER BY f.status ASC, f.lastname ASC");

$dept_qry = $conn->query("SELECT * FROM department_list WHERE status = 1 ORDER BY name ASC");
$departments = [];
if ($dept_qry && $dept_qry->num_rows > 0) {
    while ($d = $dept_qry->fetch_assoc()) {
        $departments[] = $d;
    }
}

$courses_qry = $conn->query("SELECT * FROM course_list WHERE status = 1 ORDER BY name ASC");
$courses = [];
if ($courses_qry && $courses_qry->num_rows > 0) {
    while ($c = $courses_qry->fetch_assoc()) {
        $courses[] = $c;
    }
}
?>

<div class="space-y-6">
  
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Academic Facilitator Master List</h1>
      <p class="text-xs text-slate-500 mt-1">Official faculty and adviser roster used for identity verification and account activation.</p>
    </div>
    <div class="flex items-center gap-2">
      <a href="<?php echo base_url ?>admin/export_template.php?type=facilitator" 
         class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa fa-file-excel text-emerald-600"></i> Download Template
      </a>
      <button type="button" onclick="openImportModal()" 
              class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa fa-file-csv text-brand-600"></i> Import CSV
      </button>
      <button type="button" onclick="openFacilitatorModal()" 
              class="px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa fa-plus"></i> Add Facilitator
      </button>
    </div>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Facilitator</th>
            <th class="py-3.5 px-4">Email / Identifier</th>
            <th class="py-3.5 px-4">Department & Program</th>
            <th class="py-3.5 px-4">Activation Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($facs && $facs->num_rows > 0): ?>
            <?php while ($f = $facs->fetch_assoc()): ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center">
                      <?php echo strtoupper(substr($f['firstname'] ?? 'F', 0, 1) . substr($f['lastname'] ?? '', 0, 1)) ?>
                    </div>
                    <div>
                      <span class="font-bold text-slate-900 block"><?php echo htmlspecialchars($f['firstname'] . ' ' . ($f['middlename'] ? $f['middlename'] . ' ' : '') . $f['lastname']) ?></span>
                      <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($f['gender'] ?: 'Unspecified') ?></span>
                    </div>
                  </div>
                </td>

                <td class="py-3.5 px-4 font-mono text-slate-700">
                  <?php echo htmlspecialchars($f['email']) ?>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($f['course_name'] ?: '---') ?></div>
                  <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($f['department_name'] ?: '---') ?></span>
                </td>

                <td class="py-3.5 px-4">
                  <?php if ($f['status'] == 1): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      Activated
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                      Unregistered
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-right space-x-2">
                  <button type="button" onclick='editFacilitator(<?php echo json_encode($f) ?>)' 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-pen"></i> Edit
                  </button>
                  <?php if ($f['status'] == 0): ?>
                    <button type="button" onclick="verifyFacilitator(<?php echo $f['id'] ?>, '<?php echo htmlspecialchars(addslashes($f['firstname'] . ' ' . $f['lastname'])) ?>')" 
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] shadow-sm transition-colors"
                            title="Directly activate without self-registration">
                      <i class="fa fa-check"></i> Activate
                    </button>
                  <?php endif; ?>
                  <button type="button" onclick="deleteFacilitator(<?php echo $f['id'] ?>, '<?php echo htmlspecialchars(addslashes($f['firstname'] . ' ' . $f['lastname'])) ?>')" 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-trash"></i>
                  </button>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="5" class="py-12 text-center text-slate-400">
                No facilitator accounts in the master records yet.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Facilitator Modal (Add / Edit) -->
<div id="facilitatorModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200 max-h-[90vh] overflow-y-auto" id="facilitatorModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <h3 class="text-base font-bold text-slate-900" id="facilitatorModalTitle">Add Facilitator Record</h3>
      <button onclick="closeFacilitatorModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="facilitatorForm" class="space-y-3">
      <input type="hidden" name="id" id="facId">

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">First Name *</label>
          <input type="text" name="firstname" id="facFn" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Middle Name</label>
          <input type="text" name="middlename" id="facMn" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Last Name *</label>
          <input type="text" name="lastname" id="facLn" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Gender</label>
          <select name="gender" id="facGender" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Account Status</label>
          <select name="status" id="facStatus" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
            <option value="0">Unregistered (Awaiting Activation)</option>
            <option value="1">Activated / Active</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Institutional Email / Username *</label>
        <input type="text" name="email" id="facEmail" placeholder="e.g. bsis@clarc.com or jdoe" required 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Department</label>
          <select name="department_id" id="facDept" onchange="filterCoursesByDept()" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
            <option value="">-- Select Department --</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?php echo $d['id'] ?>"><?php echo htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Degree Program / Course</label>
          <select name="course_id" id="facCourse" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
            <option value="">-- Select Course --</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?php echo $c['id'] ?>" data-dept="<?php echo $c['department_id'] ?>"><?php echo htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Password (Optional)</label>
        <input type="password" name="password" id="facPw" placeholder="Leave blank for facilitator self-activation" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
        <p class="text-[10px] text-slate-400 mt-1" id="facPwHelp">
          Leave blank so the facilitator can self-activate. If entered, must contain upper & lowercase letters, numbers, and special characters (min. 8 characters).
        </p>
      </div>

      <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
        <button type="button" onclick="closeFacilitatorModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold hover:bg-slate-50">Cancel</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm">Save Record</button>
      </div>
    </form>

  </div>
</div>

<!-- CSV Import Modal -->
<div id="importModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="importModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <h3 class="text-base font-bold text-slate-900">Batch Import Facilitators (CSV)</h3>
      <button onclick="closeImportModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form action="" method="POST" enctype="multipart/form-data" class="space-y-4" 
          data-confirm="Are you sure you want to batch import facilitator records from the selected CSV file?" 
          data-confirm-title="Confirm Batch CSV Import" 
          data-confirm-btn="Import CSV">
      
      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-2">
        <strong class="text-slate-800 block">Expected CSV Columns:</strong>
        <p class="font-mono text-[10px] bg-white p-2 rounded-lg border border-slate-200 text-slate-700">email, firstname, middlename, lastname, department, course, gender</p>
        <p class="text-[11px] text-slate-500">
          Imported records are automatically set to <strong>Unregistered</strong> so faculty members can activate their own accounts.
        </p>
        <div class="pt-1">
          <a href="<?php echo base_url ?>admin/export_template.php?type=facilitator" 
             class="inline-flex items-center gap-1.5 text-emerald-600 hover:text-emerald-700 font-bold text-[11px]">
            <i class="fa fa-file-excel text-[12px]"></i> Download Excel Template (.csv)
          </a>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Select CSV File</label>
        <input type="file" name="csv_file" accept=".csv" required 
               class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeImportModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold hover:bg-slate-50">Cancel</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold">Import CSV</button>
      </div>
    </form>

  </div>
</div>

<script>
const allCourseOptions = Array.from(document.querySelectorAll('#facCourse option'));

function filterCoursesByDept() {
  const selectedDept = document.getElementById('facDept').value;
  const courseSelect = document.getElementById('facCourse');
  const currentVal = courseSelect.value;
  
  courseSelect.innerHTML = '';
  allCourseOptions.forEach(opt => {
    if (!opt.value || !selectedDept || opt.getAttribute('data-dept') === selectedDept) {
      courseSelect.appendChild(opt.cloneNode(true));
    }
  });

  const match = Array.from(courseSelect.options).some(o => o.value === currentVal);
  if (match) {
    courseSelect.value = currentVal;
  }
}

function openImportModal() {
  const m = document.getElementById('importModal');
  m.classList.remove('hidden');
  setTimeout(() => { m.classList.remove('opacity-0'); document.getElementById('importModalBox').classList.remove('scale-95'); }, 10);
}

function closeImportModal() {
  const m = document.getElementById('importModal');
  m.classList.add('opacity-0'); document.getElementById('importModalBox').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

function openFacilitatorModal() {
  document.getElementById('facilitatorForm').reset();
  document.getElementById('facId').value = '';
  document.getElementById('facStatus').value = '0';
  document.getElementById('facPw').required = false;
  document.getElementById('facPw').placeholder = 'Leave blank for facilitator self-activation';
  document.getElementById('facPwHelp').textContent = 'Leave blank for self-activation (status = Unregistered). If entered, must contain upper & lowercase letters, numbers, and special characters (min. 8 chars).';
  document.getElementById('facilitatorModalTitle').textContent = 'Add Facilitator Record';
  filterCoursesByDept();
  
  const m = document.getElementById('facilitatorModal');
  m.classList.remove('hidden');
  setTimeout(() => { 
    m.classList.remove('opacity-0'); 
    document.getElementById('facilitatorModalBox').classList.remove('scale-95'); 
  }, 10);
}

function editFacilitator(data) {
  document.getElementById('facilitatorForm').reset();
  document.getElementById('facId').value = data.id;
  document.getElementById('facFn').value = data.firstname || '';
  document.getElementById('facMn').value = data.middlename || '';
  document.getElementById('facLn').value = data.lastname || '';
  document.getElementById('facGender').value = data.gender || 'Male';
  document.getElementById('facEmail').value = data.email || '';
  document.getElementById('facStatus').value = data.status ?? '0';
  document.getElementById('facDept').value = data.department_id || '';
  
  filterCoursesByDept();
  document.getElementById('facCourse').value = data.course_id || '';
  
  document.getElementById('facPw').required = false;
  document.getElementById('facPw').placeholder = 'Leave blank to keep unchanged';
  document.getElementById('facPwHelp').textContent = 'Leave blank to keep existing password. If entered, must contain upper & lowercase letters, numbers, and special characters (min. 8 chars).';
  document.getElementById('facilitatorModalTitle').textContent = 'Edit Facilitator Record';
  
  const m = document.getElementById('facilitatorModal');
  m.classList.remove('hidden');
  setTimeout(() => { 
    m.classList.remove('opacity-0'); 
    document.getElementById('facilitatorModalBox').classList.remove('scale-95'); 
  }, 10);
}

function closeFacilitatorModal() {
  const m = document.getElementById('facilitatorModal');
  m.classList.add('opacity-0'); 
  document.getElementById('facilitatorModalBox').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

document.getElementById('facilitatorForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const isUpdate = !!formData.get('id');
  const name = `${formData.get('firstname')} ${formData.get('lastname')}`.trim();

  confirm_modal({
    title: isUpdate ? 'Update Facilitator Record' : 'Save Facilitator Record',
    message: isUpdate 
      ? `Save changes to facilitator record for <strong>${name}</strong>?` 
      : `Save and add facilitator <strong>${name}</strong> to the master roster?`,
    type: 'primary',
    confirmText: isUpdate ? 'Update Record' : 'Save Record',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=save_facilitator', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success' || data.status == 1) {
          alert_toast(data.msg || 'Facilitator record saved successfully!', 'success');
          closeFacilitatorModal();
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || 'Error saving facilitator', 'error');
        }
      })
      .catch(err => {
        console.error('Error saving facilitator:', err);
        alert_toast('Network or server error saving facilitator', 'error');
      });
    }
  });
});

function verifyFacilitator(id, name) {
  confirm_modal({
    title: 'Activate Facilitator Account',
    message: `Manually activate adviser credentials for <strong>${name || 'this facilitator'}</strong>?`,
    subtext: 'This will mark the facilitator as Activated and grant access to the system.',
    type: 'verify',
    confirmText: 'Activate Account',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=verify_facilitator', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Facilitator activated successfully!', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Activation error', 'error');
        }
      });
    }
  });
}

function deleteFacilitator(id, name) {
  confirm_modal({
    title: 'Remove Facilitator Record',
    message: `Remove facilitator <strong>${name}</strong> from the faculty roster?`,
    subtext: 'This record will be permanently deleted from the institutional database.',
    type: 'danger',
    confirmText: 'Remove Facilitator',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=delete_facilitator', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => {
        if (!res.ok) throw new Error('Server returned HTTP ' + res.status);
        return res.json();
      })
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Facilitator record removed', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || data.error || 'Delete error', 'error');
        }
      })
      .catch(err => {
        console.error('Delete facilitator error:', err);
        alert_toast('Network or server error deleting facilitator', 'error');
      });
    }
  });
}
</script>
