<?php
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'all';

if ($tab === 'trash') {
    include __DIR__ . '/../trash/index.php';
    return;
}

$filter_sql = "";
if ($tab === 'pending') {
    $filter_sql = " WHERE a.status = 0 AND COALESCE(a.delete_flag, 0) = 0";
} elseif ($tab === 'released') {
    $filter_sql = " WHERE a.status = 1 AND COALESCE(a.delete_flag, 0) = 0";
} elseif ($tab === 'archived') {
    $filter_sql = " WHERE a.status = 2 AND COALESCE(a.delete_flag, 0) = 0";
} else {
    $filter_sql = " WHERE COALESCE(a.delete_flag, 0) = 0";
}

$count_all = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$count_pending = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 0 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$count_released = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$count_archived = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 2 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$count_trash = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE delete_flag = 1")->fetch_assoc()['c'] ?? 0;

$archives = $conn->query("SELECT a.*, c.name as course_name, 
    CONCAT(f.firstname, ' ', f.lastname) as facilitator_name 
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    LEFT JOIN facilitator_list f ON a.facilitator_id = f.id 
    {$filter_sql} 
    ORDER BY a.date_created DESC");
?>

<div class="space-y-6">
  
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Academic Archives Directory</h1>
      <p class="text-xs text-slate-500 mt-1">Review research submissions, manage publication statuses, and evaluate student works.</p>
    </div>

    <!-- Quick Navigation to Trash Bin -->
    <a href="<?php echo base_url ?>admin/?page=trash" 
       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs shadow-sm transition-all self-start sm:self-auto">
      <i class="fa fa-trash-can text-rose-600"></i>
      <span>Trash Bin</span>
      <?php if ($count_trash > 0): ?>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white leading-none">
          <?php echo $count_trash ?>
        </span>
      <?php endif; ?>
    </a>
  </div>

  <!-- Filter Tabs -->
  <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
    <a href="<?php echo base_url ?>admin/?page=archives&tab=all" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>All Works</span>
      <span class="opacity-75 text-[10px] font-bold px-1.5 py-0.2 rounded-full <?php echo $tab === 'all' ? 'bg-slate-800 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $count_all ?></span>
    </a>
    <a href="<?php echo base_url ?>admin/?page=archives&tab=pending" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'pending' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Pending Release</span>
      <span class="opacity-75 text-[10px] font-bold px-1.5 py-0.2 rounded-full <?php echo $tab === 'pending' ? 'bg-amber-600 text-white' : 'bg-amber-100 text-amber-800' ?>"><?php echo $count_pending ?></span>
    </a>
    <a href="<?php echo base_url ?>admin/?page=archives&tab=released" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'released' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Released</span>
      <span class="opacity-75 text-[10px] font-bold px-1.5 py-0.2 rounded-full <?php echo $tab === 'released' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-800' ?>"><?php echo $count_released ?></span>
    </a>
    <a href="<?php echo base_url ?>admin/?page=archives&tab=archived" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'archived' ? 'bg-slate-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Archived</span>
      <span class="opacity-75 text-[10px] font-bold px-1.5 py-0.2 rounded-full <?php echo $tab === 'archived' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $count_archived ?></span>
    </a>
    <a href="<?php echo base_url ?>admin/?page=trash" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors text-rose-700 hover:bg-rose-50 border border-transparent hover:border-rose-200 ml-auto">
      <i class="fa fa-trash-can text-xs"></i>
      <span>Trash Bin</span>
      <span class="text-[10px] font-bold px-1.5 py-0.2 rounded-full <?php echo $count_trash > 0 ? 'bg-rose-500 text-white' : 'bg-slate-200 text-slate-600' ?>"><?php echo $count_trash ?></span>
    </a>
  </div>

  <!-- Table -->
  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Code</th>
            <th class="py-3.5 px-4">Research Title</th>
            <th class="py-3.5 px-4">Program & Year</th>
            <th class="py-3.5 px-4">Adviser</th>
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
                    Created <?php echo date("M d, Y", strtotime($row['date_created'])) ?>
                  </span>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($row['course_name'] ?: '---') ?></div>
                  <span class="text-[10px] text-slate-400">Class of <?php echo $row['year'] ?></span>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <?php echo htmlspecialchars($row['facilitator_name'] ?: 'Unassigned') ?>
                </td>

                <td class="py-3.5 px-4">
                  <select data-prev="<?php echo $row['status'] ?>" onchange="handleStatusChange(<?php echo $row['id'] ?>, this)" 
                          class="no-select2 text-[11px] font-bold rounded-lg border px-2.5 py-1 focus:outline-none transition-colors <?php 
                          echo ($row['status'] == 1) ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 
                               (($row['status'] == 2) ? 'bg-slate-100 text-slate-700 border-slate-200' : 'bg-amber-50 text-amber-800 border-amber-200'); ?>">
                    <option value="0" <?php echo $row['status'] == 0 ? 'selected' : '' ?>>Pending Release</option>
                    <option value="1" <?php echo $row['status'] == 1 ? 'selected' : '' ?>>Released</option>
                    <option value="2" <?php echo $row['status'] == 2 ? 'selected' : '' ?>>Archived</option>
                  </select>
                  <?php if ($row['status'] == 0 && isset($row['resubmit_status']) && $row['resubmit_status'] == 2): ?>
                    <div class="mt-1">
                      <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                        <i class="fa fa-rotate-left text-[9px]"></i> Needs Revision
                      </span>
                    </div>
                  <?php elseif ($row['status'] == 0 && isset($row['resubmit_status']) && $row['resubmit_status'] == 1): ?>
                    <div class="mt-1">
                      <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                        <i class="fa fa-rotate text-[9px]"></i> Resubmitted
                      </span>
                    </div>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-right space-x-1 sm:space-x-2">
                  <a href="<?php echo base_url ?>?page=view_archive&id=<?php echo $row['id'] ?>" target="_blank" 
                     class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">
                    <i class="fa fa-eye"></i> View
                  </a>
                  <?php if ($row['status'] == 0): ?>
                    <button type="button" 
                            data-id="<?php echo $row['id'] ?>"
                            data-code="<?php echo htmlspecialchars($row['archive_code']) ?>"
                            data-title="<?php echo htmlspecialchars($row['title']) ?>"
                            data-facilitator="<?php echo htmlspecialchars($row['facilitator_name'] ?: 'Facilitator') ?>"
                            title="Return research to facilitator for revision with remarks"
                            class="return-archive-btn inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-[11px] transition-colors cursor-pointer">
                      <i class="fa fa-rotate-left"></i> Return
                    </button>
                  <?php endif; ?>
                  <button type="button" onclick="trashArchive(<?php echo $row['id'] ?>, '<?php echo htmlspecialchars(addslashes($row['archive_code'])) ?>', '<?php echo htmlspecialchars(addslashes($row['title'])) ?>')" 
                          title="Move to Trash (Files preserved for safe retrieval)"
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-trash-can"></i>
                  </button>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="py-12 text-center text-slate-400">
                No archives found for the selected tab.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Evaluator Return for Revision Modal -->
<div id="returnArchiveModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="returnArchiveModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-sm">
          <i class="fa fa-rotate-left"></i>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-900">Return for Revision</h3>
          <span class="text-xs text-slate-500" id="returnArchiveModalCode"></span>
        </div>
      </div>
      <button type="button" onclick="closeReturnModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="returnArchiveForm" class="space-y-4">
      <input type="hidden" name="archive_id" id="returnArchiveId">

      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
        <div class="font-bold text-slate-900 line-clamp-2" id="returnArchiveModalTitle"></div>
        <div class="text-slate-500" id="returnArchiveModalFacilitator"></div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
          Revision Instructions / Remarks <span class="text-rose-500">*</span>
        </label>
        <textarea name="remarks" id="returnArchiveRemarks" required rows="4" 
                  placeholder="Specify the required revisions for the facilitator (e.g. Chapter 3 methodology citations, abstract formatting, manuscript updates)..." 
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all"></textarea>
      </div>

      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
        <i class="fa fa-circle-info mr-1"></i> Returning this archive will notify the facilitator, grant an active <strong>24-hour editing grace window</strong>, and display your remarks directly in their workspace.
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="closeReturnModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold">
          Cancel
        </button>
        <button type="submit" id="returnSubmitBtn" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shadow-md transition-all flex items-center gap-1.5">
          <i class="fa fa-paper-plane text-[10px]"></i> Send to Facilitator
        </button>
      </div>
    </form>

  </div>
</div>

<script>
function handleStatusChange(id, selectEl) {
  const prevStatus = selectEl.getAttribute('data-prev');
  const newStatus = selectEl.value;
  if (prevStatus === newStatus) return;

  const statusNames = { '0': 'Pending Release', '1': 'Released', '2': 'Archived' };
  const targetName = statusNames[newStatus] || 'Selected Status';

  confirm_modal({
    title: 'Update Archive Status',
    message: `Change the status of this research archive to <strong>${targetName}</strong>?`,
    subtext: 'This will modify visibility in the public and departmental directories.',
    type: newStatus == '1' ? 'success' : (newStatus == '2' ? 'warning' : 'primary'),
    confirmText: 'Update Status',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=update_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}&status=${encodeURIComponent(newStatus)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Status updated!', 'success');
          selectEl.setAttribute('data-prev', newStatus);
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || 'Update error', 'error');
          selectEl.value = prevStatus;
        }
      })
      .catch(err => {
        alert_toast('Network or server error', 'error');
        selectEl.value = prevStatus;
      });
    },
    onCancel: () => {
      selectEl.value = prevStatus;
    }
  });
}

function trashArchive(id, code, title) {
  confirm_modal({
    title: 'Move Archive to Trash',
    message: `Move archive <strong>[${code}]</strong> to the Trash Bin?`,
    subtext: 'To avoid accidental deletion of uploaded studies, this archive will be moved to the Trash Bin first. Uploaded files (PDF and banner) will NOT be deleted and can be retrieved at any time.',
    type: 'trash',
    confirmText: 'Move to Trash',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=trash_archive', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Archive moved to Trash successfully.', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Failed to move to trash', 'error');
        }
      })
      .catch(err => {
        alert_toast('Network or server error', 'error');
      });
    }
  });
}

// Return for Revision Modal Functions
window.openReturnArchiveModal = function(id, code, title, facilitator) {
  const modal = document.getElementById('returnArchiveModal');
  const box = document.getElementById('returnArchiveModalBox');
  const idEl = document.getElementById('returnArchiveId');
  const codeEl = document.getElementById('returnArchiveModalCode');
  const titleEl = document.getElementById('returnArchiveModalTitle');
  const facEl = document.getElementById('returnArchiveModalFacilitator');
  const remEl = document.getElementById('returnArchiveRemarks');

  if (!modal || !box) return;

  if (idEl) idEl.value = id;
  if (codeEl) codeEl.textContent = code ? `Archive: ${code}` : `Archive ID: ${id}`;
  if (titleEl) titleEl.textContent = title || 'Untitled Research';
  if (facEl) facEl.textContent = 'Facilitator: ' + (facilitator || 'Unassigned');
  if (remEl) remEl.value = '';

  modal.classList.remove('hidden');
  setTimeout(() => {
    modal.classList.remove('opacity-0');
    box.classList.remove('scale-95');
    if (remEl) remEl.focus();
  }, 10);
};

window.closeReturnModal = function() {
  const modal = document.getElementById('returnArchiveModal');
  const box = document.getElementById('returnArchiveModalBox');
  if (!modal || !box) return;

  modal.classList.add('opacity-0');
  box.classList.add('scale-95');
  setTimeout(() => {
    modal.classList.add('hidden');
  }, 200);
};

// Event delegation for opening Return Modal
document.addEventListener('click', function(e) {
  const btn = e.target.closest('.return-archive-btn');
  if (btn) {
    e.preventDefault();
    window.openReturnArchiveModal(
      btn.getAttribute('data-id'),
      btn.getAttribute('data-code'),
      btn.getAttribute('data-title'),
      btn.getAttribute('data-facilitator')
    );
  }
});

// Event delegation for Return Form Submission
document.addEventListener('submit', function(e) {
  if (e.target && e.target.id === 'returnArchiveForm') {
    e.preventDefault();
    const id = document.getElementById('returnArchiveId')?.value;
    const remarks = document.getElementById('returnArchiveRemarks')?.value.trim();
    const returnSubmitBtn = document.getElementById('returnSubmitBtn');

    if (!remarks) {
      alert_toast('Please provide revision instructions / remarks.', 'warning');
      return;
    }

    if (returnSubmitBtn) {
      returnSubmitBtn.disabled = true;
      returnSubmitBtn.innerHTML = '<i class="fa fa-spinner fa-spin text-[10px]"></i> Returning...';
    }

    fetch(_base_url_ + 'classes/Master.php?f=evaluator_return_archive', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `archive_id=${encodeURIComponent(id)}&remarks=${encodeURIComponent(remarks)}`
    })
    .then(res => res.json())
    .then(data => {
      if (data.status === 'success') {
        alert_toast(data.msg || 'Research returned to facilitator for revision.', 'success');
        window.closeReturnModal();
        setTimeout(() => location.reload(), 700);
      } else {
        alert_toast(data.msg || 'Error processing return.', 'error');
        if (returnSubmitBtn) {
          returnSubmitBtn.disabled = false;
          returnSubmitBtn.innerHTML = '<i class="fa fa-paper-plane text-[10px]"></i> Send to Facilitator';
        }
      }
    })
    .catch(err => {
      console.error(err);
      alert_toast('Network or server error.', 'error');
      if (returnSubmitBtn) {
        returnSubmitBtn.disabled = false;
        returnSubmitBtn.innerHTML = '<i class="fa fa-paper-plane text-[10px]"></i> Send to Facilitator';
      }
    });
  }
});
</script>
