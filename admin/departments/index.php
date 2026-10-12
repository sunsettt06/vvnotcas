<?php
$depts = $conn->query("SELECT d.*, 
    (SELECT COUNT(*) FROM course_list c WHERE c.department_id = d.id) as course_count,
    (SELECT GROUP_CONCAT(c.name ORDER BY c.name ASC SEPARATOR ' | ') FROM course_list c WHERE c.department_id = d.id) as courses_scope,
    (SELECT GROUP_CONCAT(c.id ORDER BY c.name ASC SEPARATOR ',') FROM course_list c WHERE c.department_id = d.id) as course_ids
    FROM department_list d 
    ORDER BY d.name ASC");

$all_courses_qry = $conn->query("SELECT c.*, d.name as dept_name 
    FROM course_list c 
    LEFT JOIN department_list d ON c.department_id = d.id 
    ORDER BY c.name ASC");
$all_courses = [];
while ($row = $all_courses_qry->fetch_assoc()) {
    $all_courses[] = $row;
}
?>

<div class="space-y-6">
  
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Academic Departments</h1>
      <p class="text-xs text-slate-500 mt-1">Manage institutional college divisions and associate curriculum departments.</p>
    </div>
    <button type="button" onclick="openDeptModal()" 
            class="px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
      <i class="fa fa-plus"></i> Add Department
    </button>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Department Name</th>
            <th class="py-3.5 px-4">Program Scope</th>
            <th class="py-3.5 px-4">Degrees</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($depts && $depts->num_rows > 0): ?>
            <?php while ($d = $depts->fetch_assoc()): ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4 font-bold text-slate-900">
                  <?php echo htmlspecialchars($d['name']) ?>
                </td>

                <td class="py-3.5 px-4 text-slate-600 max-w-sm">
                  <?php if (!empty($d['courses_scope'])): ?>
                    <div class="flex flex-wrap gap-1">
                      <?php foreach (explode(' | ', $d['courses_scope']) as $c_badge): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-semibold text-[11px] border border-slate-200">
                          <?php echo htmlspecialchars(trim($c_badge)) ?>
                        </span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($d['description']) && $d['description'] !== $d['courses_scope']): ?>
                    <p class="text-xs text-slate-500 <?php echo !empty($d['courses_scope']) ? 'mt-1.5 text-[11px]' : '' ?> line-clamp-2">
                      <?php echo htmlspecialchars($d['description']) ?>
                    </p>
                  <?php elseif (empty($d['courses_scope']) && empty($d['description'])): ?>
                    <span class="text-slate-400 italic text-[11px]">No courses assigned</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 font-semibold text-slate-800">
                  <?php echo $d['course_count'] ?> Programs
                </td>

                <td class="py-3.5 px-4">
                  <?php if ($d['status'] == 1): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Inactive</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-right space-x-2">
                  <button type="button" onclick='editDept(<?php echo json_encode($d) ?>)' 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">
                    <i class="fa fa-pen"></i> Edit
                  </button>
                  <button type="button" onclick="deleteDept(<?php echo $d['id'] ?>, '<?php echo htmlspecialchars(addslashes($d['name'])) ?>')" 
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

<!-- Dept Modal -->
<div id="deptModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="deptModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <h3 class="text-base font-bold text-slate-900" id="deptModalTitle">Add Department</h3>
      <button type="button" onclick="closeDeptModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="deptForm" class="space-y-4">
      <input type="hidden" name="id" id="deptId">

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Department Name</label>
        <input type="text" name="name" id="deptName" required placeholder="e.g. Department of Information Systems" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none">
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Program Scope / Courses</label>
        <select name="course_ids[]" id="deptCourses" multiple="multiple" 
                class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none"
                data-placeholder="Select degree programs/courses under this department...">
          <?php foreach ($all_courses as $c): ?>
            <option value="<?php echo $c['id'] ?>">
              <?php echo htmlspecialchars($c['name'] . (!empty($c['description']) ? ' — ' . $c['description'] : '')) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="text-[11px] text-slate-400 mt-1">Select the degree programs that fall under this department.</p>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center justify-between">
          <span>Description</span>
          <span class="text-[10px] font-medium text-slate-400 lowercase">(optional)</span>
        </label>
        <textarea name="description" id="deptDesc" rows="3" placeholder="Optional brief department overview or notes..." 
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none"></textarea>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status</label>
        <select name="status" id="deptStatus" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeDeptModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">Cancel</button>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold">Save Department</button>
      </div>
    </form>

  </div>
</div>

<script>
function openDeptModal() {
  document.getElementById('deptForm').reset();
  document.getElementById('deptId').value = '';
  $('#deptCourses').val([]).trigger('change.select2');
  $('#deptStatus').val('1').trigger('change.select2');
  document.getElementById('deptModalTitle').textContent = 'Add Department';
  const m = document.getElementById('deptModal');
  m.classList.remove('hidden');
  setTimeout(() => { m.classList.remove('opacity-0'); document.getElementById('deptModalBox').classList.remove('scale-95'); }, 10);
}

function editDept(data) {
  document.getElementById('deptId').value = data.id;
  document.getElementById('deptName').value = data.name;

  let courseIds = [];
  if (data.course_ids) {
    courseIds = String(data.course_ids).split(',').map(s => s.trim()).filter(Boolean);
  }
  $('#deptCourses').val(courseIds).trigger('change.select2');

  const normDesc = (data.description || '').replace(/\s+/g, ' ').trim();
  const normScope = (data.courses_scope || '').replace(/\s+/g, ' ').trim();
  if (normDesc && normDesc !== normScope) {
    document.getElementById('deptDesc').value = data.description;
  } else {
    document.getElementById('deptDesc').value = '';
  }

  document.getElementById('deptStatus').value = data.status;
  $('#deptStatus').val(data.status).trigger('change.select2');
  document.getElementById('deptModalTitle').textContent = 'Edit Department';
  const m = document.getElementById('deptModal');
  m.classList.remove('hidden');
  setTimeout(() => { m.classList.remove('opacity-0'); document.getElementById('deptModalBox').classList.remove('scale-95'); }, 10);
}

function closeDeptModal() {
  const m = document.getElementById('deptModal');
  m.classList.add('opacity-0'); document.getElementById('deptModalBox').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

document.getElementById('deptForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const isUpdate = !!formData.get('id');
  const deptName = formData.get('name') || 'this department';

  confirm_modal({
    title: isUpdate ? 'Update Department' : 'Save Department',
    message: isUpdate 
      ? `Are you sure you want to save updates to <strong>${deptName}</strong>?` 
      : `Are you sure you want to create and register <strong>${deptName}</strong>?`,
    type: 'primary',
    confirmText: isUpdate ? 'Update Department' : 'Save Department',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=save_department', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Department saved', 'success');
          closeDeptModal();
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || 'Save failed', 'error');
        }
      });
    }
  });
});

function deleteDept(id, name) {
  confirm_modal({
    title: 'Delete Department',
    message: `Are you sure you want to delete department <strong>${name}</strong>?`,
    subtext: 'This will affect associated courses, curriculum listings, and archives.',
    type: 'danger',
    confirmText: 'Delete Department',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=delete_department', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Department deleted', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Delete error', 'error');
        }
      });
    }
  });
}
</script>
