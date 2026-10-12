<?php
$courses = $conn->query("SELECT c.*, d.name as department_name, 
    (SELECT COUNT(*) FROM archive_list a WHERE a.course_id = c.id AND COALESCE(a.delete_flag, 0) = 0) as project_count 
    FROM course_list c 
    LEFT JOIN department_list d ON c.department_id = d.id 
    ORDER BY d.name ASC, c.name ASC");

$depts = $conn->query("SELECT * FROM department_list WHERE status = 1 ORDER BY name ASC");
$dept_options = [];
while ($d = $depts->fetch_assoc()) {
    $dept_options[] = $d;
}
?>

<div class="space-y-6">
  
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Academic Degree Programs</h1>
      <p class="text-xs text-slate-500 mt-1">Manage curricular degree programs linked to academic departments.</p>
    </div>
    <button type="button" onclick="openCourseModal()" 
            class="px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
      <i class="fa fa-plus"></i> Add Degree Program
    </button>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Program Code</th>
            <th class="py-3.5 px-4">Degree Title</th>
            <th class="py-3.5 px-4">Academic Department</th>
            <th class="py-3.5 px-4">Total Archives</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($courses && $courses->num_rows > 0): ?>
            <?php while ($c = $courses->fetch_assoc()): ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4 font-bold text-slate-900">
                  <span class="px-2.5 py-1 rounded-lg bg-brand-50 text-brand-700 border border-brand-200">
                    <?php echo htmlspecialchars($c['name']) ?>
                  </span>
                </td>

                <td class="py-3.5 px-4 font-medium text-slate-800 max-w-sm">
                  <?php echo htmlspecialchars($c['description']) ?>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <?php echo htmlspecialchars($c['department_name'] ?: '---') ?>
                </td>

                <td class="py-3.5 px-4 font-semibold text-slate-800">
                  <?php echo $c['project_count'] ?> Works
                </td>

                <td class="py-3.5 px-4">
                  <?php if ($c['status'] == 1): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Inactive</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-right space-x-2">
                  <button type="button" onclick='editCourse(<?php echo json_encode($c) ?>)' 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">
                    <i class="fa fa-pen"></i> Edit
                  </button>
                  <button type="button" onclick="deleteCourse(<?php echo $c['id'] ?>, '<?php echo htmlspecialchars(addslashes($c['name'])) ?>')" 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px]">
                    <i class="fa fa-trash"></i>
                  </button>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Course Modal -->
<div id="courseModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="courseModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <h3 class="text-base font-bold text-slate-900" id="courseModalTitle">Add Degree Program</h3>
      <button onclick="closeCourseModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="courseForm" class="space-y-4">
      <input type="hidden" name="id" id="courseId">

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Department</label>
        <select name="department_id" id="courseDeptId" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none">
          <option value="">-- Select Department --</option>
          <?php foreach ($dept_options as $do): ?>
            <option value="<?php echo $do['id'] ?>"><?php echo htmlspecialchars($do['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Course Name / Program Code *</label>
        <input type="text" name="name" id="courseName" required placeholder="e.g. BSIS, BSA, BMMA, BSED - English" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none">
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Full Degree Title</label>
        <textarea name="description" id="courseDesc" rows="2" placeholder="e.g. Bachelor of Science in Information System" 
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none"></textarea>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status</label>
        <select name="status" id="courseStatus" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeCourseModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">Cancel</button>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold">Save Program</button>
      </div>
    </form>

  </div>
</div>

<script>
function openCourseModal() {
  document.getElementById('courseForm').reset();
  document.getElementById('courseId').value = '';
  $('#courseDeptId').val('').trigger('change.select2');
  $('#courseStatus').val('1').trigger('change.select2');
  document.getElementById('courseModalTitle').textContent = 'Add Degree Program';
  const m = document.getElementById('courseModal');
  m.classList.remove('hidden');
  setTimeout(() => { m.classList.remove('opacity-0'); document.getElementById('courseModalBox').classList.remove('scale-95'); }, 10);
}

function editCourse(data) {
  document.getElementById('courseId').value = data.id;
  document.getElementById('courseDeptId').value = data.department_id;
  document.getElementById('courseName').value = data.name;
  document.getElementById('courseDesc').value = data.description || '';
  document.getElementById('courseStatus').value = data.status;
  $('#courseDeptId').val(data.department_id).trigger('change.select2');
  $('#courseStatus').val(data.status).trigger('change.select2');
  document.getElementById('courseModalTitle').textContent = 'Edit Degree Program';
  const m = document.getElementById('courseModal');
  m.classList.remove('hidden');
  setTimeout(() => { m.classList.remove('opacity-0'); document.getElementById('courseModalBox').classList.remove('scale-95'); }, 10);
}

function closeCourseModal() {
  const m = document.getElementById('courseModal');
  m.classList.add('opacity-0'); document.getElementById('courseModalBox').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

document.getElementById('courseForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const isUpdate = !!formData.get('id');
  const courseCode = formData.get('name') || 'this program';

  confirm_modal({
    title: isUpdate ? 'Update Degree Program' : 'Save Degree Program',
    message: isUpdate 
      ? `Are you sure you want to save updates to <strong>${courseCode}</strong>?` 
      : `Are you sure you want to add <strong>${courseCode}</strong> to the curriculum catalog?`,
    type: 'primary',
    confirmText: isUpdate ? 'Update Program' : 'Save Program',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=save_course', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Course saved', 'success');
          closeCourseModal();
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || 'Save failed', 'error');
        }
      });
    }
  });
});

function deleteCourse(id, name) {
  confirm_modal({
    title: 'Delete Degree Program',
    message: `Are you sure you want to delete degree program <strong>${name}</strong>?`,
    subtext: 'This program will no longer be available for student enrollments or new research categorizations.',
    type: 'danger',
    confirmText: 'Delete Program',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=delete_course', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Course deleted', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Delete error', 'error');
        }
      });
    }
  });
}
</script>
