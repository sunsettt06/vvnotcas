<?php
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';
$tab_sql = "";
if ($tab === 'pending') {
    $tab_sql = " AND r.status = 'pending'";
} elseif ($tab === 'approved') {
    $tab_sql = " AND r.status = 'approved'";
} elseif ($tab === 'rejected') {
    $tab_sql = " AND r.status = 'rejected'";
}

// Deduplicated counts for tab badges
$cnt_pending = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r WHERE r.status = 'pending'")->fetch_assoc()['c'] ?? 0;
$cnt_approved = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r WHERE r.status = 'approved'")->fetch_assoc()['c'] ?? 0;
$cnt_rejected = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r WHERE r.status = 'rejected'")->fetch_assoc()['c'] ?? 0;
$cnt_all = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r")->fetch_assoc()['c'] ?? 0;

$requests = $conn->query("SELECT r.*, a.archive_code, a.title as archive_title, a.resubmit_status, a.status as archive_status, 
    CONCAT(f.firstname, ' ', f.lastname) as facilitator_name, f.email as facilitator_email 
    FROM request_archive_changes r 
    LEFT JOIN archive_list a ON r.archive_id = a.id 
    LEFT JOIN facilitator_list f ON r.facilitator_id = f.id 
    WHERE r.id IN (SELECT MAX(id) FROM request_archive_changes GROUP BY archive_id)
    {$tab_sql} 
    ORDER BY r.request_date DESC");
?>

<div class="space-y-6">
  
  <div class="pb-4 border-b border-slate-200">
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Facilitator Change Requests</h1>
    <p class="text-xs text-slate-500 mt-1">Review change and deletion requests from project facilitators. Approving edits initiates a 24-hour resubmission window.</p>
  </div>

  <!-- Filter Tabs -->
  <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
    <a href="<?php echo base_url ?>admin/?page=request_archive&tab=pending" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'pending' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Pending Evaluation</span>
      <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'pending' ? 'bg-amber-600 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $cnt_pending ?></span>
    </a>
    <a href="<?php echo base_url ?>admin/?page=request_archive&tab=approved" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'approved' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Approved Requests</span>
      <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'approved' ? 'bg-emerald-700 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $cnt_approved ?></span>
    </a>
    <a href="<?php echo base_url ?>admin/?page=request_archive&tab=rejected" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'rejected' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Rejected Requests</span>
      <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'rejected' ? 'bg-rose-700 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $cnt_rejected ?></span>
    </a>
    <a href="<?php echo base_url ?>admin/?page=request_archive&tab=all" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>All Requests</span>
      <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'all' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $cnt_all ?></span>
    </a>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Archive</th>
            <th class="py-3.5 px-4">Facilitator</th>
            <th class="py-3.5 px-4">Origin / Action</th>
            <th class="py-3.5 px-4">Reason / Remarks</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($requests && $requests->num_rows > 0): ?>
            <?php while ($r = $requests->fetch_assoc()): ?>
              <?php
              $is_evaluator_return = ($r['reason'] === 'Evaluator requested revisions prior to publication.');
              $is_resubmitted = (isset($r['resubmit_status']) && $r['resubmit_status'] == 1);
              ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4 max-w-xs">
                  <span class="font-mono font-bold text-slate-900 block"><?php echo htmlspecialchars($r['archive_code'] ?: 'ID: ' . $r['archive_id']) ?></span>
                  <span class="font-bold text-slate-800 line-clamp-1"><?php echo htmlspecialchars($r['archive_title'] ?: $r['title']) ?></span>
                </td>

                <td class="py-3.5 px-4">
                  <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($r['facilitator_name'] ?: '---') ?></div>
                  <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($r['facilitator_email']) ?></span>
                </td>

                <td class="py-3.5 px-4">
                  <?php if ($is_evaluator_return): ?>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 flex items-center gap-1 w-max">
                      <i class="fa fa-rotate-left text-[9px]"></i> Evaluator Revision
                    </span>
                  <?php elseif ($r['action_type'] === 'edit'): ?>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center gap-1 w-max">
                      <i class="fa fa-pen-to-square text-[9px]"></i> Edit Request
                    </span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 flex items-center gap-1 w-max">
                      <i class="fa fa-trash-can text-[9px]"></i> Delete Request
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 max-w-xs text-slate-600">
                  <div class="line-clamp-2"><?php echo htmlspecialchars($r['reason']) ?></div>
                  <?php if (!empty($r['response'])): ?>
                    <div class="text-[11px] text-brand-700 italic mt-0.5 font-medium line-clamp-1">Response: "<?php echo htmlspecialchars($r['response']) ?>"</div>
                  <?php endif; ?>
                  <span class="text-[10px] text-slate-400 block mt-0.5"><?php echo date("M d, Y H:i", strtotime($r['request_date'])) ?></span>
                </td>

                <td class="py-3.5 px-4">
                  <?php if ($is_resubmitted): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                      Resubmitted
                    </span>
                  <?php elseif ($r['status'] === 'approved'): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      Approved
                    </span>
                  <?php elseif ($r['status'] === 'rejected'): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                      Rejected
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                      Pending
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-right">
                  <button type="button" 
                          onclick="openReviewModal(<?php echo htmlspecialchars(json_encode($r)) ?>)" 
                          class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-brand-600 text-white font-semibold text-[11px] transition-colors">
                    Review & Respond
                  </button>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="py-12 text-center text-slate-400">
                No change requests found in this queue.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Review Modal -->
<div id="reviewModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="reviewModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <h3 class="text-base font-bold text-slate-900">Review Facilitator Request</h3>
      <button onclick="closeReviewModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="respondForm" class="space-y-4">
      <input type="hidden" name="id" id="reviewRequestId">

      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
        <div class="font-bold text-slate-900" id="reviewModalArchive"></div>
        <div class="text-slate-500" id="reviewModalFacilitator"></div>
        <div class="text-slate-700 pt-1" id="reviewModalReason"></div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Decision</label>
        <div class="grid grid-cols-2 gap-3">
          <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
            <input type="radio" name="status" value="approved" checked class="text-emerald-600">
            <span class="text-xs font-bold text-emerald-700">Approve</span>
          </label>
          <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
            <input type="radio" name="status" value="rejected" class="text-rose-600">
            <span class="text-xs font-bold text-rose-700">Reject</span>
          </label>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Remarks / Feedback Remarks</label>
        <textarea name="response" rows="3" placeholder="Provide explanation or approval remarks..." 
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all"></textarea>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="closeReviewModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold">
          Cancel
        </button>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold uppercase tracking-wider shadow-md">
          Save Decision
        </button>
      </div>
    </form>

  </div>
</div>

<script>
const reviewModal = document.getElementById('reviewModal');
const reviewModalBox = document.getElementById('reviewModalBox');

function openReviewModal(data) {
  document.getElementById('reviewRequestId').value = data.id;
  document.getElementById('reviewModalArchive').textContent = (data.archive_code || '') + ' - ' + (data.archive_title || data.title);
  document.getElementById('reviewModalFacilitator').textContent = 'Requested by: ' + (data.facilitator_name || 'Facilitator') + ' (' + data.action_type.toUpperCase() + ')';
  document.getElementById('reviewModalReason').textContent = 'Reason: ' + data.reason;
  
  reviewModal.classList.remove('hidden');
  setTimeout(() => {
    reviewModal.classList.remove('opacity-0');
    reviewModalBox.classList.remove('scale-95');
  }, 10);
}

function closeReviewModal() {
  reviewModal.classList.add('opacity-0');
  reviewModalBox.classList.add('scale-95');
  setTimeout(() => reviewModal.classList.add('hidden'), 200);
}

document.getElementById('respondForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const decision = formData.get('status') || 'approved';
  const isApproved = decision === 'approved';

  confirm_modal({
    title: isApproved ? 'Approve Change Request' : 'Reject Change Request',
    message: isApproved 
      ? 'Are you sure you want to <strong>APPROVE</strong> this request? A 24-hour edit window will be opened for the facilitator.' 
      : 'Are you sure you want to <strong>REJECT</strong> this change request?',
    type: isApproved ? 'success' : 'danger',
    confirmText: isApproved ? 'Yes, Approve' : 'Yes, Reject',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=respond_archive_request', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(resp => {
        if (resp.status === 'success') {
          alert_toast(resp.msg || 'Decision saved', 'success');
          closeReviewModal();
          setTimeout(() => location.reload(), 800);
        } else {
          alert_toast(resp.msg || 'Error saving decision', 'error');
        }
      });
    }
  });
});
</script>
