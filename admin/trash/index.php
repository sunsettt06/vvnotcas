<?php
$trashed_qry = $conn->query("SELECT a.*, c.name as course_name, 
    CONCAT(f.firstname, ' ', f.lastname) as facilitator_name 
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    LEFT JOIN facilitator_list f ON a.facilitator_id = f.id 
    WHERE a.delete_flag = 1 
    ORDER BY a.date_deleted DESC, a.date_created DESC");

$trash_count = ($trashed_qry) ? $trashed_qry->num_rows : 0;
?>

<div class="space-y-6">
  
  <!-- Header with Breadcrumbs & Action Controls -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
        <a href="<?php echo base_url ?>admin/?page=archives" class="hover:text-brand-600 transition-colors">Archives Directory</a>
        <i class="fa fa-chevron-right text-[9px] opacity-60"></i>
        <span class="text-slate-800 font-bold">Trash Bin</span>
      </div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
        <i class="fa fa-trash-can text-rose-600"></i>
        Archive Trash Bin
        <span class="text-xs font-bold px-2.5 py-0.5 rounded-full <?php echo $trash_count > 0 ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-slate-100 text-slate-600' ?>">
          <?php echo $trash_count ?> <?php echo $trash_count === 1 ? 'Study' : 'Studies' ?>
        </span>
      </h1>
      <p class="text-xs text-slate-500 mt-1">
        Safely manage deleted studies and theses. Uploaded manuscripts (PDFs) and cover images are preserved here to avoid accidental file loss and can be retrieved at any time.
      </p>
    </div>

    <!-- Top Action Buttons -->
    <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
      <a href="<?php echo base_url ?>admin/?page=archives" 
         class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs shadow-sm transition-all">
        <i class="fa fa-arrow-left text-xs"></i>
        <span>Active Directory</span>
      </a>

      <?php if ($trash_count > 0): ?>
        <button type="button" onclick="restoreAll()" 
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-sm transition-all">
          <i class="fa fa-rotate-left text-xs"></i>
          <span>Retrieve All</span>
        </button>

        <button type="button" onclick="emptyTrash()" 
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm transition-all">
          <i class="fa fa-fire text-xs"></i>
          <span>Empty Trash</span>
        </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Safety Retention Alert Card -->
  <!--<div class="p-4 rounded-2xl bg-gradient-to-r from-amber-50 to-rose-50 border border-amber-200/80 text-amber-950 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-sm">
    <div class="flex items-start gap-3">
      <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center flex-shrink-0 shadow-sm mt-0.5">
        <i class="fa fa-shield-halved text-sm"></i>
      </div>
      <div class="text-xs">
        <p class="font-bold text-amber-950">Accidental Deletion Protection Active</p>
        <p class="text-amber-800/90 mt-0.5 leading-relaxed">
          Before permanently deleting any study or uploaded files, items are held in this trash bin. 
          Click <span class="font-semibold text-emerald-800">"Retrieve Study"</span> to instantly restore a research work back to the active catalog with all its original files intact.
          Click <span class="font-semibold text-rose-800">"Permanent Purge"</span> only when you are certain you want to permanently erase the files from disk.
        </p>
      </div>
    </div>
  </div>-->

  <!-- Trashed Records Table -->
  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4">Code</th>
            <th class="py-3.5 px-4">Research Title & Prior Status</th>
            <th class="py-3.5 px-4">Degree Program & Year</th>
            <th class="py-3.5 px-4">Date Trashed</th>
            <th class="py-3.5 px-4">Preserved Files</th>
            <th class="py-3.5 px-4 text-right">Actions & Retrieval</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($trashed_qry && $trashed_qry->num_rows > 0): ?>
            <?php while ($row = $trashed_qry->fetch_assoc()): ?>
              <?php
                $pdf_path = !empty($row['document_path']) ? explode('?', $row['document_path'])[0] : '';
                $has_pdf = !empty($pdf_path) && is_file(base_app . $pdf_path);
                $pdf_size_kb = $has_pdf ? round(filesize(base_app . $pdf_path) / 1024, 1) : 0;

                $banner_path = !empty($row['banner_path']) ? explode('?', $row['banner_path'])[0] : '';
                $has_banner = !empty($banner_path) && is_file(base_app . $banner_path);
              ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <!-- Code -->
                <td class="py-3.5 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">
                  <?php echo htmlspecialchars($row['archive_code']) ?>
                </td>

                <!-- Title & Prior Status -->
                <td class="py-3.5 px-4 max-w-xs">
                  <div class="font-bold text-slate-900 line-clamp-1" title="<?php echo htmlspecialchars($row['title']) ?>">
                    <?php echo htmlspecialchars($row['title']) ?>
                  </div>
                  <div class="flex items-center gap-2 mt-1">
                    <?php if ($row['status'] == 1): ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Prior: Released
                      </span>
                    <?php elseif ($row['status'] == 2): ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        Prior: Archived
                      </span>
                    <?php else: ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                        Prior: Pending
                      </span>
                    <?php endif; ?>
                    <span class="text-[10px] text-slate-400">
                      Adviser: <?php echo htmlspecialchars($row['facilitator_name'] ?: 'Unassigned') ?>
                    </span>
                  </div>
                </td>

                <!-- Program & Year -->
                <td class="py-3.5 px-4 text-slate-600">
                  <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($row['course_name'] ?: '---') ?></div>
                  <span class="text-[10px] text-slate-400">Class of <?php echo htmlspecialchars($row['year']) ?></span>
                </td>

                <!-- Date Trashed -->
                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                  <?php if (!empty($row['date_deleted'])): ?>
                    <div class="font-semibold text-rose-700"><?php echo date("M d, Y", strtotime($row['date_deleted'])) ?></div>
                    <span class="text-[10px] text-slate-400"><?php echo date("h:i A", strtotime($row['date_deleted'])) ?></span>
                  <?php else: ?>
                    <span class="text-slate-400">Recently</span>
                  <?php endif; ?>
                </td>

                <!-- Preserved Files Status -->
                <td class="py-3.5 px-4">
                  <div class="flex flex-col gap-1">
                    <?php if ($has_pdf): ?>
                      <a href="<?php echo base_url . 'secure_pdf_stream.php?id=' . $row['id'] ?>" target="_blank" 
                         title="View uploaded PDF document safely"
                         class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-[10px] font-bold border border-emerald-200 transition-colors w-fit">
                        <i class="fa fa-file-pdf text-emerald-600"></i>
                        <span>PDF Safe (<?php echo $pdf_size_kb ?> KB)</span>
                      </a>
                    <?php else: ?>
                      <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-slate-100 text-slate-400 text-[10px] w-fit">
                        <i class="fa fa-file text-slate-300"></i> No PDF attached
                      </span>
                    <?php endif; ?>

                    <?php if ($has_banner): ?>
                      <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-sky-50 text-sky-800 text-[10px] font-bold border border-sky-200 w-fit">
                        <i class="fa fa-image text-sky-600"></i>
                        <span>Banner Safe</span>
                      </span>
                    <?php endif; ?>
                  </div>
                </td>

                <!-- Action & Retrieval Buttons -->
                <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                  <!-- View Details -->
                  <a href="<?php echo base_url ?>?page=view_archive&id=<?php echo $row['id'] ?>" target="_blank" 
                     title="Preview Study"
                     class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-eye"></i> View
                  </a>

                  <!-- Retrieve / Restore to Directory -->
                  <button type="button" 
                          onclick="restoreArchive(<?php echo $row['id'] ?>, '<?php echo htmlspecialchars(addslashes($row['archive_code'])) ?>')" 
                          title="Retrieve / Restore to active directory"
                          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 hover:text-emerald-800 font-bold text-[11px] border border-emerald-200 transition-colors shadow-sm">
                    <i class="fa fa-rotate-left"></i> Retrieve
                  </button>

                  <!-- Permanent Purge -->
                  <button type="button" 
                          onclick="purgeArchivePermanently(<?php echo $row['id'] ?>, '<?php echo htmlspecialchars(addslashes($row['archive_code'])) ?>')" 
                          title="Permanently Delete (Purge files from disk)"
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] border border-rose-200 transition-colors">
                    <i class="fa fa-trash-can"></i> Purge
                  </button>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="py-16 text-center text-slate-400">
                <div class="flex flex-col items-center justify-center gap-3">
                  <div class="w-14 h-14 rounded-full bg-slate-100 flex items-center justify-center text-slate-300 text-2xl">
                    <i class="fa fa-trash-can"></i>
                  </div>
                  <div class="font-bold text-slate-700 text-sm">Trash Bin is currently empty</div>
                  <p class="text-xs text-slate-400 max-w-sm">
                    No deleted studies in the trash. When archives are deleted from the directory, they will be safely kept here first before permanent file deletion.
                  </p>
                  <a href="<?php echo base_url ?>admin/?page=archives" 
                     class="mt-2 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shadow-sm transition-all">
                    <i class="fa fa-arrow-left text-xs"></i>
                    <span>Go to Archives Directory</span>
                  </a>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
// Retrieve / Restore Single Archive
function restoreArchive(id, code) {
  confirm_modal({
    title: 'Retrieve Archive',
    message: `Retrieve study <strong>[${code}]</strong> and restore it back to the active archives directory?`,
    subtext: 'The archive will be made accessible again in the active repository catalog.',
    type: 'restore',
    confirmText: 'Retrieve Archive',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=restore_archive', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Archive retrieved successfully!', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Retrieval failed', 'error');
        }
      })
      .catch(err => {
        alert_toast('Network or server error during retrieval', 'error');
      });
    }
  });
}

// Permanently Purge Single Archive
function purgeArchivePermanently(id, code) {
  confirm_modal({
    title: 'Permanent Purge Warning',
    message: `Are you sure you want to permanently delete archive <strong>[${code}]</strong>?`,
    subtext: 'This will permanently delete this record from the system AND erase all uploaded files (PDF & banner) from the server disk.<br><strong class="text-rose-700">THIS ACTION CANNOT BE UNDONE.</strong>',
    type: 'danger',
    confirmText: 'Permanently Purge',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=delete_archive_permanently', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Archive permanently purged.', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Purge failed', 'error');
        }
      })
      .catch(err => {
        alert_toast('Network or server error during purge', 'error');
      });
    }
  });
}

// Retrieve All
function restoreAll() {
  confirm_modal({
    title: 'Retrieve All Studies',
    message: 'Retrieve and restore ALL trashed studies back to the active repository directory?',
    subtext: 'All currently trashed items will be restored to their prior repository status.',
    type: 'restore',
    confirmText: 'Restore All',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=restore_all_trash', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: ''
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'All archives retrieved successfully!', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Retrieval failed', 'error');
        }
      })
      .catch(err => {
        alert_toast('Network or server error during retrieval', 'error');
      });
    }
  });
}

// Empty Trash Permanently
function emptyTrash() {
  confirm_modal({
    title: 'Empty Entire Trash Bin',
    message: 'Are you sure you want to empty the entire Trash Bin?',
    subtext: 'ALL trashed studies and their associated uploaded PDF files will be PERMANENTLY REMOVED from disk.<br><strong class="text-rose-700">This action CANNOT be undone.</strong>',
    type: 'danger',
    confirmText: 'Empty Trash',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=empty_trash', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: ''
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Trash successfully emptied.', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Failed to empty trash', 'error');
        }
      })
      .catch(err => {
        alert_toast('Network or server error', 'error');
      });
    }
  });
}
</script>
