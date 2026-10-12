<?php
$current_page = isset($_GET['page']) ? $_GET['page'] : 'home';
$fac_id = $_settings->userdata('id') ?? 0;
$fac_name = trim(($_settings->userdata('firstname') ?? '') . ' ' . ($_settings->userdata('lastname') ?? ''));
if (empty($fac_name)) {
    $fac_name = $_settings->userdata('email') ?? 'Facilitator';
}

// Facilitator specific pending and action counts
$my_pending = 0;
$needs_revision = 0;
$my_reqs = 0;

if ($fac_id) {
    // 1. Total pending archives submitted by facilitator
    $q1 = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 0 AND facilitator_id = '{$fac_id}' AND COALESCE(delete_flag, 0) = 0");
    if ($q1) $my_pending = intval($q1->fetch_assoc()['c'] ?? 0);

    // 2. Studies returned by evaluators requiring facilitator revision/action
    $q_rev = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE facilitator_id = '{$fac_id}' AND status = 0 AND resubmit_status = 2 AND COALESCE(delete_flag, 0) = 0");
    if ($q_rev) $needs_revision = intval($q_rev->fetch_assoc()['c'] ?? 0);

    // 3. Change Requests notifying the facilitator:
    // Any change requests for this facilitator that are pending review OR approved edit requests with active 24-hr grace period where revisions haven't been resubmitted yet
    $q2 = $conn->query("SELECT COUNT(DISTINCT r.archive_id) as c FROM request_archive_changes r 
                        LEFT JOIN archive_list a ON r.archive_id = a.id 
                        WHERE (r.facilitator_id = '{$fac_id}' OR a.facilitator_id = '{$fac_id}') 
                        AND (r.status = 'pending' OR (r.status = 'approved' AND r.action_type = 'edit' AND r.response_date >= NOW() - INTERVAL 1 DAY AND COALESCE(a.resubmit_status, 0) != 1 AND COALESCE(a.status, 0) != 1))");
    if ($q2) $my_reqs = intval($q2->fetch_assoc()['c'] ?? 0);
}
?>

<aside id="facSidebar" class="w-64 bg-slate-900 border-r border-slate-800 flex flex-col justify-between flex-shrink-0 h-screen sticky top-0 text-slate-300 select-none z-30">
  
  <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
    <!-- Logo & Brand Header -->
    <div class="h-16 px-4 flex items-center gap-3 border-b border-slate-800 overflow-hidden flex-shrink-0">
      <div class="w-10 h-10 rounded-xl bg-brand-700 flex items-center justify-center text-white text-base shadow-md flex-shrink-0 p-1.5 overflow-hidden">
        <?php if (is_file(base_app . 'uploads/logo.png')): ?>
          <img src="<?php echo base_url ?>uploads/logo.png" alt="Logo" class="w-full h-full object-contain filter brightness-110">
        <?php else: ?>
          <i class="fa fa-chalkboard-user"></i>
        <?php endif; ?>
      </div>
      <div class="sidebar-header-text overflow-hidden whitespace-nowrap">
        <span class="font-extrabold text-white text-sm tracking-tight block">VVN OTCAS</span>
        <span class="text-[10px] text-brand-400 font-bold uppercase tracking-wider block">Facilitator Portal</span>
      </div>
    </div>

    <!-- Navigation List -->
    <nav class="p-3 space-y-6 text-xs flex-1 overflow-y-auto overflow-x-hidden sidebar-nav-scroll">
      
      <div class="space-y-1">
        <div class="sidebar-group-title px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">Workspace Navigation</div>
        
        <a href="<?php echo base_url ?>facilitator/?page=home" title="Overview"
           class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'home' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <div class="relative flex items-center justify-center">
            <i class="fa fa-chart-pie w-5 text-center text-sm flex-shrink-0"></i>
            <?php if ($needs_revision > 0 || $my_reqs > 0): ?>
              <span class="hidden sidebar-dot w-2 h-2 rounded-full bg-amber-400 absolute -top-1 -right-1 ring-2 ring-slate-900"></span>
            <?php endif; ?>
          </div>
          <span class="sidebar-text truncate">Overview</span>
        </a>

        <a href="<?php echo base_url ?>facilitator/?page=submit-archive" title="Submit Archive"
           class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'submit-archive' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <i class="fa fa-cloud-arrow-up w-5 text-center text-sm flex-shrink-0"></i>
          <span class="sidebar-text truncate">Submit Archive</span>
        </a>

        <a href="<?php echo base_url ?>facilitator/?page=my_archives" title="My Archives"
           class="sidebar-icon-container flex items-center justify-between px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'my_archives' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <div class="flex items-center gap-3 min-w-0">
            <div class="relative flex items-center justify-center">
              <i class="fa fa-box-archive w-5 text-center text-sm flex-shrink-0"></i>
              <?php if ($needs_revision > 0): ?>
                <span class="hidden sidebar-dot w-2 h-2 rounded-full bg-amber-400 absolute -top-1 -right-1 ring-2 ring-slate-900"></span>
              <?php endif; ?>
            </div>
            <span class="sidebar-text truncate">My Archives</span>
          </div>
          <?php if ($needs_revision > 0): ?>
            <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-slate-950 flex-shrink-0 animate-pulse shadow-xs" title="<?php echo $needs_revision ?> study returned for revision">
              <?php echo $needs_revision ?>
            </span>
          <?php elseif ($my_pending > 0): ?>
            <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-700 text-slate-300 flex-shrink-0" title="<?php echo $my_pending ?> pending review">
              <?php echo $my_pending ?>
            </span>
          <?php endif; ?>
        </a>

        <a href="<?php echo base_url ?>facilitator/?page=requested_archive_changes" title="Change Requests"
           class="sidebar-icon-container flex items-center justify-between px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'requested_archive_changes' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <div class="flex items-center gap-3 min-w-0">
            <div class="relative flex items-center justify-center">
              <i class="fa fa-code-pull-request w-5 text-center text-sm flex-shrink-0"></i>
              <?php if ($my_reqs > 0): ?>
                <span class="hidden sidebar-dot w-2 h-2 rounded-full bg-rose-500 absolute -top-1 -right-1 ring-2 ring-slate-900"></span>
              <?php endif; ?>
            </div>
            <span class="sidebar-text truncate">Change Requests</span>
          </div>
          <?php if ($my_reqs > 0): ?>
            <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white flex-shrink-0 shadow-xs" title="<?php echo $my_reqs ?> change request(s) / active revision window">
              <?php echo $my_reqs ?>
            </span>
          <?php endif; ?>
        </a>

        <a href="<?php echo base_url ?>facilitator/?page=profile" title="My Profile"
           class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'profile' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <i class="fa fa-user-gear w-5 text-center text-sm flex-shrink-0"></i>
          <span class="sidebar-text truncate">My Profile</span>
        </a>
      </div>

    </nav>
  </div>

  <!-- Bottom Profile Info -->
  <div class="p-3 border-t border-slate-800 flex-shrink-0 bg-slate-900">
    <div class="flex items-center justify-between sidebar-profile-full">
      <div class="flex items-center gap-2.5 overflow-hidden">
        <div class="w-9 h-9 rounded-full bg-brand-700 text-white font-bold text-xs flex items-center justify-center uppercase flex-shrink-0 shadow-sm">
          <?php echo strtoupper(substr($fac_name, 0, 1) ?: 'F') ?>
        </div>
        <div class="sidebar-profile-text overflow-hidden whitespace-nowrap">
          <span class="text-xs font-bold text-white block leading-tight truncate max-w-[110px]"><?php echo htmlspecialchars($fac_name) ?></span>
          <span class="text-[10px] text-brand-300 block leading-tight font-medium">Faculty Facilitator</span>
        </div>
      </div>
      <a href="<?php echo base_url ?>facilitator/logout.php" title="Sign Out" 
         class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800 flex items-center justify-center transition-colors flex-shrink-0">
        <i class="fa fa-power-off text-xs"></i>
      </a>
    </div>

    <div class="sidebar-profile-collapsed hidden flex-col items-center gap-2 py-1">
      <div class="w-9 h-9 rounded-full bg-brand-700 text-white font-bold text-xs flex items-center justify-center uppercase shadow-sm" title="<?php echo htmlspecialchars($fac_name) ?>">
        <?php echo strtoupper(substr($fac_name, 0, 1) ?: 'F') ?>
      </div>
      <a href="<?php echo base_url ?>facilitator/logout.php" title="Sign Out" 
         class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800 flex items-center justify-center transition-colors">
        <i class="fa fa-power-off text-xs"></i>
      </a>
    </div>
  </div>

</aside>
<script>
  if (localStorage.getItem('fac_sidebar_collapsed') === 'true') {
    document.getElementById('facSidebar')?.classList.add('sidebar-collapsed');
  }
</script>
