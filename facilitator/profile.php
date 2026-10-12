<?php
$fac_id = $_settings->userdata('id');
$fac = $conn->query("SELECT * FROM facilitator_list WHERE id = '{$fac_id}'")->fetch_assoc();
?>

<div class="max-w-2xl mx-auto space-y-6">
  <div class="pb-4 border-b border-slate-200">
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Adviser Profile & Security</h1>
    <p class="text-xs text-slate-500 mt-1">Manage your faculty account details and access credentials.</p>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm">
    <form id="profileForm" class="space-y-4">
      <input type="hidden" name="id" value="<?php echo $fac_id ?>">

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">First Name</label>
          <input type="text" name="firstname" required value="<?php echo htmlspecialchars($fac['firstname'] ?? '') ?>" 
                 class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Middle Name</label>
          <input type="text" name="middlename" value="<?php echo htmlspecialchars($fac['middlename'] ?? '') ?>" 
                 class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Last Name</label>
          <input type="text" name="lastname" required value="<?php echo htmlspecialchars($fac['lastname'] ?? '') ?>" 
                 class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email / Username</label>
        <input type="text" name="email" required value="<?php echo htmlspecialchars($fac['email'] ?? '') ?>" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Gender</label>
        <select name="gender" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
          <option value="Male" <?php echo ($fac['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
          <option value="Female" <?php echo ($fac['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
        </select>
      </div>

      <div class="pt-4 border-t border-slate-100">
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">New Password (Leave blank to keep unchanged)</label>
        <input type="password" name="password" placeholder="••••••••" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
      </div>

      <div class="pt-4 border-t border-slate-100 flex justify-end">
        <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider shadow-md transition-all">
          Save Profile Changes
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('profileForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);

  confirm_modal({
    title: 'Update Profile Changes',
    message: 'Are you sure you want to save the updates to your faculty profile and credentials?',
    type: 'primary',
    confirmText: 'Save Changes',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Users.php?f=save_facilitator', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Profile updated successfully!', 'success');
          setTimeout(() => location.reload(), 1000);
        } else {
          alert_toast(data.msg || 'Update failed', 'error');
        }
      });
    }
  });
});
</script>
