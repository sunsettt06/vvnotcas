<?php
$message = '';
$type = '';

// Handle CSV Import
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_FILES['csv_file'])) {
    if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, "r");
        $imported = 0;
        $row_idx = 0;

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $row_idx++;
            if ($row_idx == 1 && (strtolower($data[0]) == 'student_number' || strtolower($data[0]) == 'student id')) {
                continue; // Skip header row
            }
            if (empty($data[0])) continue;

            $s_num = trim($data[0]);
            $fn = trim($data[1] ?? '');
            $mn = trim($data[2] ?? '');
            $ln = trim($data[3] ?? '');
            $bdate = trim($data[4] ?? '2000-01-01');
            $course = trim($data[5] ?? 'BSIS');
            $yr = intval($data[6] ?? date('Y'));

            $chk = $conn->query("SELECT id FROM master_list WHERE student_number = '{$s_num}'");
            if ($chk->num_rows == 0) {
                $ins = $conn->prepare("INSERT INTO master_list (student_number, firstname, middle_name, lastname, birthdate, course, year, status) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
                $ins->bind_param("ssssssi", $s_num, $fn, $mn, $ln, $bdate, $course, $yr);
                if ($ins->execute()) {
                    $imported++;
                }
                $ins->close();
            }
        }
        fclose($handle);
        $_settings->set_flashdata('success', "CSV Import completed! {$imported} student records added.");
        echo "<script>window.location.href = '" . base_url . "admin/?page=students';</script>";
        exit;
    }
}

$students = $conn->query("SELECT * FROM master_list ORDER BY lastname ASC, firstname ASC");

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
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Student Registrar Master List</h1>
      <p class="text-xs text-slate-500 mt-1">Official student directory used for identity verification and account activation.</p>
    </div>
    <div class="flex items-center gap-2">
      <a href="<?php echo base_url ?>admin/export_template.php?type=student" 
         class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa fa-file-excel text-emerald-600"></i> Download Template
      </a>
      <button type="button" onclick="openImportModal()" 
              class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa fa-file-csv text-brand-600"></i> Import CSV
      </button>
      <button type="button" onclick="openAddStudentModal()" 
              class="px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa fa-plus"></i> Add Student
      </button>
    </div>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Student ID</th>
            <th class="py-3.5 px-4">Full Name</th>
            <th class="py-3.5 px-4">Birthdate</th>
            <th class="py-3.5 px-4">Course & Year</th>
            <th class="py-3.5 px-4">Activation Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($students && $students->num_rows > 0): ?>
            <?php while ($s = $students->fetch_assoc()): ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                  <?php echo htmlspecialchars($s['student_number']) ?>
                </td>

                <td class="py-3.5 px-4 font-semibold text-slate-800">
                  <?php echo htmlspecialchars($s['lastname'] . ', ' . $s['firstname'] . ($s['middle_name'] ? ' ' . $s['middle_name'] : '')) ?>
                </td>

                <td class="py-3.5 px-4 text-slate-600 font-mono">
                  <?php echo htmlspecialchars($s['birthdate'] ?: '---') ?>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <span class="font-bold text-slate-800"><?php echo htmlspecialchars($s['course']) ?></span>
                  <span class="text-[10px] text-slate-400 block"><?php echo $s['year'] ?></span>
                </td>

                <td class="py-3.5 px-4">
                  <?php if ($s['status'] == 1): ?>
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
                  <button type="button" onclick='editStudent(<?php echo json_encode($s) ?>)' 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-pen"></i> Edit
                  </button>
                  <?php if ($s['status'] == 0): ?>
                    <button type="button" onclick="verifyStudent(<?php echo $s['id'] ?>, '<?php echo htmlspecialchars(addslashes($s['student_number'])) ?>')" 
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] shadow-sm transition-colors"
                            title="Directly activate without self-registration">
                      <i class="fa fa-check"></i> Activate
                    </button>
                  <?php endif; ?>
                  <button type="button" onclick="deleteStudent(<?php echo $s['id'] ?>, '<?php echo htmlspecialchars(addslashes($s['student_number'])) ?>')" 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-trash"></i>
                  </button>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="py-12 text-center text-slate-400">
                No students enrolled in master records yet.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Student Modal (Add / Edit) -->
<div id="studentModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200 max-h-[90vh] overflow-y-auto" id="studentModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <h3 class="text-base font-bold text-slate-900" id="studentModalTitle">Add Student Record</h3>
      <button onclick="closeStudentModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="studentForm" class="space-y-3">
      <input type="hidden" name="id" id="studId">

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Student ID Number *</label>
        <input type="text" name="student_number" id="studNum" required placeholder="e.g. IS001G21" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">First Name *</label>
          <input type="text" name="firstname" id="studFn" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Middle Name</label>
          <input type="text" name="middle_name" id="studMn" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Last Name *</label>
          <input type="text" name="lastname" id="studLn" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:outline-none">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Birthdate *</label>
          <input type="date" name="birthdate" id="studBdate" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Degree Program / Course *</label>
          <select name="course" id="studCourse" required 
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
            <option value="">-- Select Course --</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?php echo htmlspecialchars($c['name']) ?>">
                <?php echo htmlspecialchars($c['name'] . (!empty($c['description']) ? ' — ' . $c['description'] : '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Batch Year</label>
          <input type="number" name="year" id="studYear" value="<?php echo date('Y') ?>" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Account Status</label>
          <select name="status" id="studStatus" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:outline-none">
            <option value="0">Unregistered (Awaiting Activation)</option>
            <option value="1">Activated / Active</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Password (Optional)</label>
        <input type="password" name="password" id="studPw" placeholder="Leave blank to keep unchanged / self-activation" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
        <p class="text-[10px] text-slate-400 mt-1" id="studPwHelp">
          Leave blank so the student can self-activate. If entered, must contain upper & lowercase letters, numbers, and special characters (min. 8 characters).
        </p>
      </div>

      <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
        <button type="button" onclick="closeStudentModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold hover:bg-slate-50">Cancel</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm">Save Student</button>
      </div>
    </form>

  </div>
</div>

<!-- CSV Import Modal -->
<div id="importModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="importModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <h3 class="text-base font-bold text-slate-900">Batch Import Students (CSV)</h3>
      <button onclick="closeImportModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form action="" method="POST" enctype="multipart/form-data" class="space-y-4" 
          data-confirm="Are you sure you want to batch import student records from the selected CSV file?" 
          data-confirm-title="Confirm Batch CSV Import" 
          data-confirm-btn="Import CSV">
      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-2">
        <strong class="text-slate-800 block">Expected CSV Format:</strong>
        <p class="font-mono text-[10px] bg-white p-2 rounded-lg border border-slate-200 text-slate-700">student_number, firstname, middle_name, lastname, birthdate (YYYY-MM-DD), course, year</p>
        <div class="pt-1">
          <a href="<?php echo base_url ?>admin/export_template.php?type=student" 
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
function openAddStudentModal() {
  document.getElementById('studentForm').reset();
  document.getElementById('studId').value = '';
  document.getElementById('studStatus').value = '0';
  document.getElementById('studYear').value = '<?php echo date('Y') ?>';
  $('#studCourse').val('').trigger('change.select2');
  $('#studStatus').val('0').trigger('change.select2');
  document.getElementById('studPw').required = false;
  document.getElementById('studPw').placeholder = 'Leave blank for student self-activation';
  document.getElementById('studPwHelp').textContent = 'Leave blank so the student can self-activate. If entered, must contain upper & lowercase letters, numbers, and special characters (min. 8 characters).';
  document.getElementById('studentModalTitle').textContent = 'Add Student Record';
  
  const m = document.getElementById('studentModal');
  m.classList.remove('hidden');
  setTimeout(() => { 
    m.classList.remove('opacity-0'); 
    document.getElementById('studentModalBox').classList.remove('scale-95'); 
  }, 10);
}

function editStudent(data) {
  document.getElementById('studentForm').reset();
  document.getElementById('studId').value = data.id;
  document.getElementById('studNum').value = data.student_number || '';
  document.getElementById('studFn').value = data.firstname || '';
  document.getElementById('studMn').value = data.middle_name || '';
  document.getElementById('studLn').value = data.lastname || '';
  document.getElementById('studBdate').value = data.birthdate || '';
  document.getElementById('studCourse').value = data.course || '';
  $('#studCourse').val(data.course || '').trigger('change.select2');
  document.getElementById('studYear').value = data.year || '<?php echo date('Y') ?>';
  document.getElementById('studStatus').value = data.status ?? '0';
  $('#studStatus').val(data.status ?? '0').trigger('change.select2');
  
  document.getElementById('studPw').required = false;
  document.getElementById('studPw').placeholder = 'Leave blank to keep unchanged';
  document.getElementById('studPwHelp').textContent = 'Leave blank to keep existing password. If entered, must contain upper & lowercase letters, numbers, and special characters (min. 8 chars).';
  document.getElementById('studentModalTitle').textContent = 'Edit Student Record';
  
  const m = document.getElementById('studentModal');
  m.classList.remove('hidden');
  setTimeout(() => { 
    m.classList.remove('opacity-0'); 
    document.getElementById('studentModalBox').classList.remove('scale-95'); 
  }, 10);
}

function closeStudentModal() {
  const m = document.getElementById('studentModal');
  m.classList.add('opacity-0'); 
  document.getElementById('studentModalBox').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

function openImportModal() {
  const m = document.getElementById('importModal');
  m.classList.remove('hidden');
  setTimeout(() => { m.classList.remove('opacity-0'); document.getElementById('importModalBox').classList.remove('scale-95'); }, 10);
}

function closeImportModal() {
  const m = document.getElementById('importModal');
  m.classList.add('opacity-0'); 
  document.getElementById('importModalBox').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

document.getElementById('studentForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const isUpdate = !!formData.get('id');
  const sNum = formData.get('student_number') || 'this student';

  confirm_modal({
    title: isUpdate ? 'Update Student Record' : 'Save Student Record',
    message: isUpdate 
      ? `Save changes to student record <strong>${sNum}</strong>?` 
      : `Save and register student record <strong>${sNum}</strong> to the registrar master list?`,
    type: 'primary',
    confirmText: isUpdate ? 'Update Student' : 'Save Student',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=save_student', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Student record saved!', 'success');
          closeStudentModal();
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || 'Save error', 'error');
        }
      })
      .catch(err => {
        console.error('Error saving student:', err);
        alert_toast('Network or server error saving student record', 'error');
      });
    }
  });
});

function verifyStudent(id, sNum) {
  confirm_modal({
    title: 'Activate Student Account',
    message: `Manually mark student record <strong>${sNum}</strong> as Activated?`,
    subtext: 'This updates the account status directly in the registrar master list.',
    type: 'verify',
    confirmText: 'Activate Account',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=verify_student', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Student marked as activated!', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Activation error', 'error');
        }
      })
      .catch(err => {
        console.error('Error verifying student:', err);
        alert_toast('Network error activating student', 'error');
      });
    }
  });
}

function deleteStudent(id, sNum) {
  confirm_modal({
    title: 'Remove Student Record',
    message: `Remove student <strong>${sNum}</strong> from the registrar master list?`,
    subtext: 'This student will no longer be recognized as eligible for account creation unless re-enrolled.',
    type: 'danger',
    confirmText: 'Remove Student',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=delete_student', {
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
          alert_toast(data.msg || 'Student removed', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || data.error || 'Delete error', 'error');
        }
      })
      .catch(err => {
        console.error('Delete student error:', err);
        alert_toast('Network or server error deleting student', 'error');
      });
    }
  });
}
</script>
