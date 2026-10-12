<?php
$fac_id = $_settings->userdata('id');
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'all';

$tab_sql = "";
if ($tab === 'released') {
    $tab_sql = " AND a.status = 1";
} elseif ($tab === 'pending') {
    $tab_sql = " AND a.status = 0";
} elseif ($tab === 'revision') {
    $tab_sql = " AND a.status = 0 AND a.resubmit_status = 2";
} elseif ($tab === 'archived') {
    $tab_sql = " AND a.status = 2";
}

$rev_count = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE facilitator_id = '{$fac_id}' AND status = 0 AND resubmit_status = 2 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;

$archives = $conn->query("SELECT a.*, c.name as course_name, 
    (SELECT r.response FROM request_archive_changes r WHERE r.archive_id = a.id AND r.status = 'approved' ORDER BY r.response_date DESC, r.id DESC LIMIT 1) as evaluator_remarks 
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    WHERE a.facilitator_id = '{$fac_id}' AND COALESCE(a.delete_flag, 0) = 0 {$tab_sql} 
    ORDER BY a.date_created DESC");
?>

<div class="space-y-6">
  
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">My Submissions</h1>
      <p class="text-xs text-slate-500 mt-1">Review research submissions, approval statuses, and request manuscript changes.</p>
    </div>
    <a href="<?php echo base_url ?>facilitator/?page=submit-archive" 
       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-md transition-all self-start sm:self-auto">
      <i class="fa fa-plus text-xs"></i> Submit New Research
    </a>
  </div>

  <!-- Status Tabs -->
  <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
    <a href="<?php echo base_url ?>facilitator/?page=my_archives&tab=all" 
       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      All Archives
    </a>
    <?php if ($rev_count > 0): ?>
      <a href="<?php echo base_url ?>facilitator/?page=my_archives&tab=revision" 
         class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'revision' ? 'bg-amber-600 text-white' : 'text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200' ?>">
        <i class="fa fa-rotate-left text-[10px]"></i>
        <span>Needs Revision</span>
        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'revision' ? 'bg-amber-700 text-white' : 'bg-amber-200 text-amber-900' ?>"><?php echo $rev_count ?></span>
      </a>
    <?php endif; ?>
    <a href="<?php echo base_url ?>facilitator/?page=my_archives&tab=released" 
       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'released' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      Released
    </a>
    <a href="<?php echo base_url ?>facilitator/?page=my_archives&tab=pending" 
       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'pending' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      Pending Review
    </a>
    <a href="<?php echo base_url ?>facilitator/?page=my_archives&tab=archived" 
       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'archived' ? 'bg-slate-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      Historical Archive
    </a>
  </div>

  <!-- Archives Table -->
  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Code</th>
            <th class="py-3.5 px-4">Project Title</th>
            <th class="py-3.5 px-4">Program & Year</th>
            <th class="py-3.5 px-4">Consultations</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($archives && $archives->num_rows > 0): ?>
            <?php while ($row = $archives->fetch_assoc()): ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                  <?php echo htmlspecialchars($row['archive_code']) ?>
                </td>

                <td class="py-3.5 px-4 max-w-xs">
                  <div class="font-bold text-slate-900 line-clamp-1">
                    <?php echo htmlspecialchars($row['title']) ?>
                  </div>
                  <span class="text-[10px] text-slate-400">
                    Submitted <?php echo date("M d, Y", strtotime($row['date_created'])) ?>
                  </span>
                  <?php if (isset($row['resubmit_status']) && $row['resubmit_status'] == 2 && !empty($row['evaluator_remarks'])): ?>
                    <div class="mt-2 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-snug">
                      <div class="font-bold text-amber-800 flex items-center gap-1 mb-0.5">
                        <i class="fa fa-triangle-exclamation text-[10px]"></i> Evaluator Revision Remarks:
                      </div>
                      <div class="line-clamp-2"><?php echo htmlspecialchars($row['evaluator_remarks']) ?></div>
                    </div>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($row['course_name'] ?: '---') ?></div>
                  <span class="text-[10px] text-slate-400">Class of <?php echo $row['year'] ?></span>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <span class="font-bold text-slate-800"><?php echo number_format($row['click_counter'] ?? 0) ?></span> views
                </td>

                <td class="py-3.5 px-4">
                  <?php if ($row['status'] == 1): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      Released
                    </span>
                  <?php elseif ($row['status'] == 2): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                      Archived
                    </span>
                  <?php elseif (isset($row['resubmit_status']) && $row['resubmit_status'] == 2): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 inline-flex items-center gap-1">
                      <i class="fa fa-rotate-left text-[9px]"></i> Needs Revision
                    </span>
                  <?php elseif (isset($row['resubmit_status']) && $row['resubmit_status'] == 1): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 inline-flex items-center gap-1">
                      <i class="fa fa-rotate text-[9px]"></i> Resubmitted
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                      Pending Review
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-right space-x-1 sm:space-x-2">
                  <a href="<?php echo base_url ?>?page=view_archive&id=<?php echo $row['id'] ?>" target="_blank" 
                     class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-eye"></i> View
                  </a>
                  <?php if (isset($row['resubmit_status']) && $row['resubmit_status'] == 2): ?>
                    <a href="<?php echo base_url ?>facilitator/?page=submit-archive&id=<?php echo $row['id'] ?>" 
                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-sm transition-colors">
                      <i class="fa fa-pen-to-square"></i> Edit & Resubmit
                    </a>
                  <?php else: ?>
                    <button type="button" 
                            data-id="<?php echo $row['id'] ?>" 
                            data-code="<?php echo htmlspecialchars($row['archive_code']) ?>" 
                            data-title="<?php echo htmlspecialchars($row['title']) ?>" 
                            class="request-change-btn inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-brand-50 hover:bg-brand-100 text-brand-700 font-semibold text-[11px] transition-colors">
                      <i class="fa fa-pen-to-square"></i> Request Change
                    </button>
                  <?php endif; ?>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="py-12 text-center text-slate-400">
                No submissions found for the selected filter tab.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Request Change Modal -->
<div id="requestModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="requestModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <div>
        <h3 class="text-base font-bold text-slate-900">Request Archive Change</h3>
        <span class="text-xs text-slate-500" id="modalArchiveCode"></span>
      </div>
      <button id="closeRequestModalBtn" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="requestChangeForm" class="space-y-4">
      <input type="hidden" name="archive_id" id="reqArchiveId">

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Action Requested</label>
        <div class="grid grid-cols-2 gap-3">
          <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
            <input type="radio" name="action_type" value="edit" checked class="text-brand-600">
            <span class="text-xs font-bold text-slate-800">Edit / Resubmit</span>
          </label>
          <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
            <input type="radio" name="action_type" value="delete" class="text-rose-600">
            <span class="text-xs font-bold text-rose-700">Delete Record</span>
          </label>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Justification / Reason <span class="text-rose-500">*</span></label>
        <textarea name="reason" required rows="3" placeholder="Explain why edits or deletion are required for administrative approval..." 
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all"></textarea>
      </div>

      <div class="p-3 rounded-xl bg-brand-50 border border-brand-100 text-[11px] text-brand-800 leading-relaxed">
        <i class="fa fa-info-circle mr-1"></i> If approved for editing, a <strong>24-hour grace window</strong> will open to resubmit revisions.
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" id="cancelRequestModalBtn" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold">
          Cancel
        </button>
        <button type="submit" id="sendRequestBtn" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold uppercase tracking-wider shadow-md">
          Submit Request
        </button>
      </div>
    </form>

  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const modal = document.getElementById('requestModal');
  const modalBox = document.getElementById('requestModalBox');
  const closeBtn = document.getElementById('closeRequestModalBtn');
  const cancelBtn = document.getElementById('cancelRequestModalBtn');
  const reqArchiveId = document.getElementById('reqArchiveId');
  const modalArchiveCode = document.getElementById('modalArchiveCode');
  const form = document.getElementById('requestChangeForm');

  function openModal(id, code, title) {
    reqArchiveId.value = id;
    modalArchiveCode.textContent = code + ' - ' + title;
    modal.classList.remove('hidden');
    setTimeout(() => {
      modal.classList.remove('opacity-0');
      modalBox.classList.remove('scale-95');
    }, 10);
  }

  function closeModal() {
    modal.classList.add('opacity-0');
    modalBox.classList.add('scale-95');
    setTimeout(() => modal.classList.add('hidden'), 200);
  }

  document.querySelectorAll('.request-change-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      openModal(this.getAttribute('data-id'), this.getAttribute('data-code'), this.getAttribute('data-title'));
    });
  });

  closeBtn?.addEventListener('click', closeModal);
  cancelBtn?.addEventListener('click', closeModal);

  form?.addEventListener('submit', function(e) {
    e.preventDefault();
    const data = new FormData(form);
    const actionType = data.get('action_type') || 'edit';
    const isDelete = actionType === 'delete';

    confirm_modal({
      title: isDelete ? 'Request Archive Deletion' : 'Request Edit & Resubmit Window',
      message: isDelete 
        ? 'Submit formal deletion request for this archive? Administrators will review your justification before proceeding.' 
        : 'Submit request to reopen this study for revision? If approved by administrators, a 24-hour editing grace window will be granted.',
      type: isDelete ? 'danger' : 'primary',
      confirmText: isDelete ? 'Submit Deletion Request' : 'Submit Edit Request',
      onConfirm: () => {
        fetch(_base_url_ + 'classes/Master.php?f=request_archive_change', {
          method: 'POST',
          body: data
        })
        .then(res => res.json())
        .then(resp => {
          if (resp.status === 'success') {
            alert_toast('Change request submitted for review!', 'success');
            closeModal();
            setTimeout(() => {
              window.location.href = _base_url_ + 'facilitator/?page=requested_archive_changes';
            }, 1000);
          } else {
            alert_toast(resp.msg || 'Error submitting request', 'error');
          }
        })
        .catch(err => {
          console.error(err);
          alert_toast('Network error', 'error');
        });
      }
    });
  });
});
</script>
