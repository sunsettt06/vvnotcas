<?php
$archived_qry = $conn->query("SELECT a.*, c.name as course_name, 
    CONCAT(f.firstname, ' ', f.lastname) as facilitator_name 
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    LEFT JOIN facilitator_list f ON a.facilitator_id = f.id 
    WHERE a.status = 2 AND COALESCE(a.delete_flag, 0) = 0 
    ORDER BY a.date_created DESC");
?>

<div class="space-y-6">
  
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Historical Archival Records</h1>
      <p class="text-xs text-slate-500 mt-1">
        Under Clarendon College retention policy, theses and capstone projects active past 5 years transition here. You can restore them to active catalog or move them to the Trash Bin.
      </p>
    </div>
    <a href="<?php echo base_url ?>admin/?page=trash" 
       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs shadow-sm transition-all self-start sm:self-auto">
      <i class="fa fa-trash-can text-rose-600"></i>
      <span>Trash Bin</span>
    </a>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Code</th>
            <th class="py-3.5 px-4">Project Title</th>
            <th class="py-3.5 px-4">Program & Year</th>
            <th class="py-3.5 px-4">Adviser</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($archived_qry && $archived_qry->num_rows > 0): ?>
            <?php while ($row = $archived_qry->fetch_assoc()): ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                  <?php echo htmlspecialchars($row['archive_code']) ?>
                </td>

                <td class="py-3.5 px-4 max-w-xs">
                  <div class="font-bold text-slate-900 line-clamp-1">
                    <?php echo htmlspecialchars($row['title']) ?>
                  </div>
                  <span class="text-[10px] text-slate-400">
                    Archived record &bull; <?php echo number_format($row['click_counter'] ?? 0) ?> total consultations
                  </span>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($row['course_name'] ?: '---') ?></div>
                  <span class="text-[10px] text-slate-400">Class of <?php echo $row['year'] ?></span>
                </td>

                <td class="py-3.5 px-4 text-slate-600">
                  <?php echo htmlspecialchars($row['facilitator_name'] ?: 'Unassigned') ?>
                </td>

                <td class="py-3.5 px-4 text-right space-x-2">
                  <button type="button" onclick="restoreArchive(<?php echo $row['id'] ?>)" 
                          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-rotate-left"></i> Restore to Active
                  </button>
                  <button type="button" onclick="trashArchive(<?php echo $row['id'] ?>, '<?php echo htmlspecialchars(addslashes($row['archive_code'])) ?>')" 
                          title="Move to Trash Bin"
                          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-trash-can"></i> Move to Trash
                  </button>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="5" class="py-12 text-center text-slate-400">
                No historical archives retired currently.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
function restoreArchive(id) {
  confirm_modal({
    title: 'Restore Archive',
    message: 'Restore this archive back to active released status in the public catalog?',
    subtext: 'The study will immediately be visible to students and public visitors.',
    type: 'restore',
    confirmText: 'Restore to Active',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=update_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}&status=1`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Archive restored to active catalog', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast('Error restoring', 'error');
        }
      });
    }
  });
}

function trashArchive(id, code) {
  confirm_modal({
    title: 'Move Archive to Trash',
    message: `Move archive <strong>[${code}]</strong> to the Trash Bin?`,
    subtext: 'Uploaded files (PDF and cover) will be kept in the Trash Bin and can be retrieved at any time.',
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
          alert_toast(data.msg || 'Archive moved to Trash', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Failed to move to trash', 'error');
        }
      });
    }
  });
}
</script>
