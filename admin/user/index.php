<?php
$users = $conn->query("SELECT * FROM users ORDER BY COALESCE(NULLIF(lastname, ''), username) ASC, firstname ASC");
?>

<div class="space-y-6">
  
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Staff Administration Accounts</h1>
      <p class="text-xs text-slate-500 mt-1">Manage personnel access levels for Administrators and Academic Evaluators.</p>
    </div>
    <button type="button" onclick="openUserModal()" 
            class="px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-sm transition-colors flex items-center gap-1.5">
      <i class="fa fa-plus"></i> Add Staff Account
    </button>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Staff Name</th>
            <th class="py-3.5 px-4">Username</th>
            <th class="py-3.5 px-4">Access Role</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($users && $users->num_rows > 0): ?>
            <?php while ($u = $users->fetch_assoc()): ?>
              <?php
              $is_evaluator = (isset($u['type']) && $u['type'] == 2) || (isset($u['role']) && $u['role'] === 'evaluator');
              ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">
                      <?php echo strtoupper(substr($u['firstname'] ?? 'U', 0, 1) . substr($u['lastname'] ?? '', 0, 1)) ?>
                    </div>
                    <span class="font-bold text-slate-900">
                      <?php echo htmlspecialchars(($u['firstname'] ?? '') . ' ' . ($u['lastname'] ?? '')) ?: htmlspecialchars($u['username']) ?>
                    </span>
                  </div>
                </td>

                <td class="py-3.5 px-4 font-mono font-semibold text-slate-700">
                  <?php echo htmlspecialchars($u['username']) ?>
                </td>

                <td class="py-3.5 px-4">
                  <?php if (!$is_evaluator): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">
                      Administrator
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                      Evaluator
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4">
                  <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Active
                  </span>
                </td>

                <td class="py-3.5 px-4 text-right space-x-2">
                  <button type="button" onclick='editUser(<?php echo json_encode($u) ?>)' 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">
                    <i class="fa fa-pen"></i> Edit
                  </button>
                  <?php if ($u['id'] != $_settings->userdata('id')): ?>
                    <button type="button" onclick="deleteUser(<?php echo $u['id'] ?>, '<?php echo htmlspecialchars(addslashes($u['username'])) ?>')" 
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px]">
                      <i class="fa fa-trash"></i>
                    </button>
                  <?php endif; ?>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Staff Modal -->
<div id="userModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="userModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <h3 class="text-base font-bold text-slate-900" id="userModalTitle">Add Staff Account</h3>
      <button onclick="closeUserModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="userForm" class="space-y-3">
      <input type="hidden" name="id" id="userId">

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">First Name</label>
          <input type="text" name="firstname" id="userFn" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Last Name</label>
          <input type="text" name="lastname" id="userLn" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Username</label>
        <input type="text" name="username" id="userUn" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Role Type</label>
        <select name="type" id="userType" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
          <option value="1">Administrator (Full Access)</option>
          <option value="2">Evaluator (Review Only)</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Password</label>
        <input type="password" name="password" id="userPw" placeholder="Leave blank to keep unchanged" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 focus:bg-white focus:outline-none">
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeUserModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold">Cancel</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold">Save Staff</button>
      </div>
    </form>

  </div>
</div>

<script>
function openUserModal() {
  document.getElementById('userForm').reset();
  document.getElementById('userId').value = '';
  $('#userType').val('1').trigger('change.select2');
  document.getElementById('userPw').required = true;
  document.getElementById('userModalTitle').textContent = 'Add Staff Account';
  const m = document.getElementById('userModal');
  m.classList.remove('hidden');
  setTimeout(() => { m.classList.remove('opacity-0'); document.getElementById('userModalBox').classList.remove('scale-95'); }, 10);
}

function editUser(data) {
  const roleType = (data.type == 2 || data.role === 'evaluator') ? 2 : 1;
  document.getElementById('userId').value = data.id;
  document.getElementById('userFn').value = data.firstname || '';
  document.getElementById('userLn').value = data.lastname || '';
  document.getElementById('userUn').value = data.username;
  document.getElementById('userType').value = roleType;
  $('#userType').val(roleType).trigger('change.select2');
  document.getElementById('userPw').required = false;
  document.getElementById('userModalTitle').textContent = 'Edit Staff Account';
  const m = document.getElementById('userModal');
  m.classList.remove('hidden');
  setTimeout(() => { m.classList.remove('opacity-0'); document.getElementById('userModalBox').classList.remove('scale-95'); }, 10);
}

function closeUserModal() {
  const m = document.getElementById('userModal');
  m.classList.add('opacity-0'); document.getElementById('userModalBox').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

document.getElementById('userForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const isUpdate = !!formData.get('id');
  const username = formData.get('username') || 'this user';

  confirm_modal({
    title: isUpdate ? 'Update Staff Account' : 'Save Staff Account',
    message: isUpdate 
      ? `Are you sure you want to save updates to account <strong>${username}</strong>?` 
      : `Are you sure you want to create administrator / staff account <strong>${username}</strong>?`,
    type: 'primary',
    confirmText: isUpdate ? 'Update Account' : 'Save Account',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=save', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success' || data.status == 1) {
          alert_toast('Staff account saved', 'success');
          closeUserModal();
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || 'Save error', 'error');
        }
      });
    }
  });
});

function deleteUser(id, un) {
  confirm_modal({
    title: 'Delete Staff Account',
    message: `Are you sure you want to delete staff account <strong>${un}</strong>?`,
    subtext: 'This account will immediately lose all administrative and console access permissions.',
    type: 'danger',
    confirmText: 'Delete Account',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => {
        if (!res.ok) {
          throw new Error('Server returned HTTP ' + res.status);
        }
        return res.json();
      })
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Account deleted successfully', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || data.error || 'Delete error', 'error');
        }
      })
      .catch(err => {
        console.error('Delete user error:', err);
        alert_toast('Network or server error deleting account', 'error');
      });
    }
  });
}
</script>
