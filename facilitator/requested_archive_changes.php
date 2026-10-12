<?php
$fac_id = $_settings->userdata('id');
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'all';

$tab_sql = "";
if ($tab === 'active') {
    // Active actions: pending evaluation or approved edits in active 24h grace window not yet resubmitted
    $tab_sql = " AND (r.status = 'pending' OR (r.status = 'approved' AND r.action_type = 'edit' AND r.response_date >= NOW() - INTERVAL 1 DAY AND COALESCE(a.resubmit_status, 0) != 1 AND COALESCE(a.status, 0) != 1))";
} elseif ($tab === 'pending') {
    $tab_sql = " AND r.status = 'pending'";
} elseif ($tab === 'approved') {
    $tab_sql = " AND r.status = 'approved'";
} elseif ($tab === 'completed') {
    $tab_sql = " AND (COALESCE(a.resubmit_status, 0) = 1 OR COALESCE(a.status, 0) = 1 OR (r.status = 'approved' AND r.action_type = 'edit' AND r.response_date < NOW() - INTERVAL 1 DAY))";
}

// Deduplicated counts for tab badges
$cnt_all = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r WHERE r.facilitator_id = '{$fac_id}'")->fetch_assoc()['c'] ?? 0;
$cnt_active = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r LEFT JOIN archive_list a ON r.archive_id = a.id WHERE r.facilitator_id = '{$fac_id}' AND (r.status = 'pending' OR (r.status = 'approved' AND r.action_type = 'edit' AND r.response_date >= NOW() - INTERVAL 1 DAY AND COALESCE(a.resubmit_status, 0) != 1 AND COALESCE(a.status, 0) != 1))")->fetch_assoc()['c'] ?? 0;
$cnt_pending = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r WHERE r.facilitator_id = '{$fac_id}' AND r.status = 'pending'")->fetch_assoc()['c'] ?? 0;
$cnt_approved = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r WHERE r.facilitator_id = '{$fac_id}' AND r.status = 'approved'")->fetch_assoc()['c'] ?? 0;

$requests = $conn->query("SELECT r.*, a.archive_code, a.title as archive_title, a.resubmit_status, a.status as archive_status 
    FROM request_archive_changes r 
    LEFT JOIN archive_list a ON r.archive_id = a.id 
    WHERE r.facilitator_id = '{$fac_id}' 
      AND r.id IN (SELECT MAX(id) FROM request_archive_changes WHERE facilitator_id = '{$fac_id}' GROUP BY archive_id)
      {$tab_sql} 
    ORDER BY r.request_date DESC");
?>

<div class="space-y-6">
  
  <div class="pb-4 border-b border-slate-200">
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Requested Archive Changes</h1>
    <p class="text-xs text-slate-500 mt-1">
      Track change approvals and evaluator revision directives. Approved edit requests feature an active 24-hour resubmission grace period.
    </p>
  </div>

  <!-- Filter Tabs -->
  <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
    <a href="<?php echo base_url ?>facilitator/?page=requested_archive_changes&tab=all" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>All Requests</span>
      <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'all' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $cnt_all ?></span>
    </a>
    <a href="<?php echo base_url ?>facilitator/?page=requested_archive_changes&tab=active" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'active' ? 'bg-amber-600 text-white' : 'text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200' ?>">
      <i class="fa fa-bolt text-[10px]"></i>
      <span>Action Needed</span>
      <?php if ($cnt_active > 0): ?>
        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'active' ? 'bg-amber-700 text-white' : 'bg-amber-200 text-amber-900' ?>"><?php echo $cnt_active ?></span>
      <?php endif; ?>
    </a>
    <a href="<?php echo base_url ?>facilitator/?page=requested_archive_changes&tab=pending" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'pending' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Pending Evaluation</span>
      <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'pending' ? 'bg-amber-600 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $cnt_pending ?></span>
    </a>
    <a href="<?php echo base_url ?>facilitator/?page=requested_archive_changes&tab=approved" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'approved' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Approved</span>
      <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold <?php echo $tab === 'approved' ? 'bg-emerald-700 text-white' : 'bg-slate-200 text-slate-700' ?>"><?php echo $cnt_approved ?></span>
    </a>
    <a href="<?php echo base_url ?>facilitator/?page=requested_archive_changes&tab=completed" 
       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors <?php echo $tab === 'completed' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      <span>Completed / Resubmitted</span>
    </a>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Archive</th>
            <th class="py-3.5 px-4">Origin / Action</th>
            <th class="py-3.5 px-4">Stated Reason</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4">Remarks / Notes</th>
            <th class="py-3.5 px-4 text-right">Window / Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($requests && $requests->num_rows > 0): ?>
            <?php while ($r = $requests->fetch_assoc()): ?>
              <?php
              $is_evaluator_return = ($r['reason'] === 'Evaluator requested revisions prior to publication.');
              $is_approved_edit = ($r['status'] === 'approved' && $r['action_type'] === 'edit');
              $is_already_resubmitted = (isset($r['resubmit_status']) && $r['resubmit_status'] == 1);
              $is_already_released = (isset($r['archive_status']) && $r['archive_status'] == 1);
              $is_expired = false;
              $time_left_str = '';

              if ($is_approved_edit && !empty($r['response_date'])) {
                  $approved_time = strtotime($r['response_date']);
                  $expiry_time = $approved_time + 86400; // 24 hours
                  $remaining = $expiry_time - time();
                  if ($remaining > 0) {
                      $hours = floor($remaining / 3600);
                      $mins = floor(($remaining % 3600) / 60);
                      $time_left_str = "{$hours}h {$mins}m remaining";
                  } else {
                      $is_expired = true;
                      $time_left_str = "Expired";
                  }
              }
              ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4 max-w-xs">
                  <span class="font-mono font-bold text-slate-900 block"><?php echo htmlspecialchars($r['archive_code'] ?: 'ID: ' . $r['archive_id']) ?></span>
                  <span class="text-xs font-semibold text-slate-700 line-clamp-1"><?php echo htmlspecialchars($r['archive_title'] ?: $r['title']) ?></span>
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

                <td class="py-3.5 px-4 text-slate-600 max-w-xs">
                  <div class="line-clamp-2"><?php echo htmlspecialchars($r['reason']) ?></div>
                  <span class="text-[10px] text-slate-400">Date: <?php echo date("M d, Y H:i", strtotime($r['request_date'])) ?></span>
                </td>

                <td class="py-3.5 px-4">
                  <?php if ($is_already_released): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      Released
                    </span>
                  <?php elseif ($is_already_resubmitted): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                      Revisions Submitted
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
                      Pending Review
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-slate-600 max-w-xs">
                  <?php if (!empty($r['response'])): ?>
                    <div class="italic text-slate-800 line-clamp-2">"<?php echo htmlspecialchars($r['response']) ?>"</div>
                    <span class="text-[10px] text-slate-400">Response: <?php echo date("M d, Y H:i", strtotime($r['response_date'])) ?></span>
                  <?php else: ?>
                    <span class="text-slate-400 italic">Awaiting review...</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-right">
                  <?php if ($is_already_released): ?>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      <i class="fa fa-circle-check text-[9px]"></i> Released
                    </span>
                  <?php elseif ($is_already_resubmitted): ?>
                    <div class="space-y-0.5">
                      <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                        <i class="fa fa-clock-rotate-left text-[9px]"></i> Resubmitted
                      </span>
                      <span class="text-[10px] text-slate-400 block">Under Review</span>
                    </div>
                  <?php elseif ($is_approved_edit && !$is_expired): ?>
                    <div class="space-y-1">
                      <a href="<?php echo base_url ?>facilitator/?page=submit-archive&id=<?php echo $r['archive_id'] ?>" 
                         class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition-colors">
                        <i class="fa fa-pen-to-square text-[10px]"></i> Edit Now
                      </a>
                      <div class="text-[10px] text-emerald-600 font-bold flex items-center justify-end gap-1">
                        <i class="fa fa-clock text-[9px]"></i> <?php echo $time_left_str ?>
                      </div>
                    </div>
                  <?php elseif ($is_approved_edit && $is_expired): ?>
                    <span class="text-[10px] font-bold text-slate-400 block">24h Grace Expired</span>
                  <?php elseif ($r['status'] === 'pending'): ?>
                    <button type="button" onclick="cancelRequest(<?php echo $r['id'] ?>)" class="text-xs font-semibold text-rose-600 hover:underline">
                      Cancel Request
                    </button>
                  <?php else: ?>
                    <span class="text-slate-400 text-xs">&mdash;</span>
                  <?php endif; ?>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="py-12 text-center text-slate-400">
                No change requests found in this view.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
function cancelRequest(id) {
  confirm_modal({
    title: 'Cancel Change Request',
    message: 'Are you sure you want to cancel this pending change request?',
    subtext: 'The request will be withdrawn and will no longer be considered by administrators.',
    type: 'warning',
    confirmText: 'Withdraw Request',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=cancel_archive_request', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Request cancelled', 'success');
          setTimeout(() => location.reload(), 800);
        } else {
          alert_toast('Error cancelling request', 'error');
        }
      });
    }
  });
}
</script>
