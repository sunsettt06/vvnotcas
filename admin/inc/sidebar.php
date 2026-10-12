<?php
$current_page = isset($_GET['page']) ? $_GET['page'] : 'home';
$user_type = $_settings->userdata('type') ?? 1; // 1 = Admin, 2 = Evaluator
$is_admin = ($user_type == 1);
$staff_name = trim(($_settings->userdata('firstname') ?? '') . ' ' . ($_settings->userdata('lastname') ?? ''));
if (empty($staff_name)) {
    $staff_name = $_settings->userdata('username') ?? 'Staff';
}

// Unreviewed counts
$pending_archives_count = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 0 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$pending_reqs_count = $conn->query("SELECT COUNT(*) as c FROM request_archive_changes WHERE status = 'pending'")->fetch_assoc()['c'] ?? 0;
$pending_facs_count = $conn->query("SELECT COUNT(*) as c FROM facilitator_list WHERE status = 0")->fetch_assoc()['c'] ?? 0;
$trashed_archives_count = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE delete_flag = 1")->fetch_assoc()['c'] ?? 0;
?>

<aside id="appSidebar" class="w-64 bg-slate-900 border-r border-slate-800 flex flex-col justify-between flex-shrink-0 h-screen sticky top-0 text-slate-300 select-none z-30">
  
  <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
    <!-- Logo & Brand Header -->
    <div class="h-16 px-4 flex items-center gap-3 border-b border-slate-800 overflow-hidden flex-shrink-0">
      <div class="w-10 h-10 rounded-xl bg-brand-700 flex items-center justify-center text-white text-base shadow-md flex-shrink-0 p-1.5 overflow-hidden">
        <?php if (is_file(base_app . 'uploads/logo.png')): ?>
          <img src="<?php echo base_url ?>uploads/logo.png" alt="Logo" class="w-full h-full object-contain filter brightness-110">
        <?php else: ?>
          <i class="fa fa-shield-halved"></i>
        <?php endif; ?>
      </div>
      <div class="sidebar-header-text overflow-hidden whitespace-nowrap">
        <span class="font-extrabold text-white text-sm tracking-tight block">VVN OTCAS</span>
        <span class="text-[10px] text-brand-400 font-bold uppercase tracking-wider block">
          <?php echo $is_admin ? 'Admin Console' : 'Evaluator Console' ?>
        </span>
      </div>
    </div>

    <!-- Navigation List -->
    <nav class="p-3 space-y-6 text-xs flex-1 overflow-y-auto overflow-x-hidden sidebar-nav-scroll">
      
      <!-- Group 1: Repository Oversight -->
      <div class="space-y-1">
        <div class="sidebar-group-title px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">Repository Operations</div>
        
        <a href="<?php echo base_url ?>admin/?page=home" title="Dashboard"
           class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'home' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <i class="fa fa-chart-line w-5 text-center text-sm flex-shrink-0"></i>
          <span class="sidebar-text truncate">Dashboard</span>
        </a>

        <a href="<?php echo base_url ?>admin/?page=archives" title="Archives Directory"
           class="sidebar-icon-container flex items-center justify-between px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo ($current_page === 'archives' && (!isset($_GET['tab']) || $_GET['tab'] !== 'trash')) ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <div class="flex items-center gap-3 min-w-0">
            <i class="fa fa-book-bookmark w-5 text-center text-sm flex-shrink-0"></i>
            <span class="sidebar-text truncate">Archives Directory</span>
          </div>
          <?php if ($pending_archives_count > 0): ?>
            <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-slate-950 flex-shrink-0">
              <?php echo $pending_archives_count ?>
            </span>
          <?php endif; ?>
        </a>

        <a href="<?php echo base_url ?>admin/?page=request_archive" title="Change Requests"
           class="sidebar-icon-container flex items-center justify-between px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'request_archive' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <div class="flex items-center gap-3 min-w-0">
            <i class="fa fa-code-pull-request w-5 text-center text-sm flex-shrink-0"></i>
            <span class="sidebar-text truncate">Change Requests</span>
          </div>
          <?php if ($pending_reqs_count > 0): ?>
            <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white flex-shrink-0">
              <?php echo $pending_reqs_count ?>
            </span>
          <?php endif; ?>
        </a>

        <a href="<?php echo base_url ?>admin/?page=archived" title="Historical Archives"
           class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'archived' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <i class="fa fa-box-archive w-5 text-center text-sm flex-shrink-0"></i>
          <span class="sidebar-text truncate">Historical Archives</span>
        </a>

        <a href="<?php echo base_url ?>admin/?page=trash" title="Trash Bin"
           class="sidebar-icon-container flex items-center justify-between px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo ($current_page === 'trash' || ($current_page === 'archives' && isset($_GET['tab']) && $_GET['tab'] === 'trash')) ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <div class="flex items-center gap-3 min-w-0">
            <i class="fa fa-trash-can w-5 text-center text-sm flex-shrink-0 text-rose-400"></i>
            <span class="sidebar-text truncate">Trash Bin</span>
          </div>
          <?php if ($trashed_archives_count > 0): ?>
            <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white flex-shrink-0">
              <?php echo $trashed_archives_count ?>
            </span>
          <?php endif; ?>
        </a>

        <a href="<?php echo base_url ?>admin/?page=awards" title="Annual Awards & Honors"
           class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'awards' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <i class="fa fa-trophy w-5 text-center text-sm flex-shrink-0 text-amber-400"></i>
          <span class="sidebar-text truncate">Awards & Honors</span>
        </a>
      </div>

      <!-- Group 2: Curricular & Master (Admin only) -->
      <?php if ($is_admin): ?>
        <div class="space-y-1">
          <div class="sidebar-group-title px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">Master Institutional Records</div>

          <a href="<?php echo base_url ?>admin/?page=facilitator" title="Facilitators"
           class="sidebar-icon-container flex items-center justify-between px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'facilitator' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
          <div class="flex items-center gap-3 min-w-0">
            <i class="fa fa-chalkboard-user w-5 text-center text-sm flex-shrink-0"></i>
            <span class="sidebar-text truncate">Facilitators</span>
          </div>
          <?php if ($pending_facs_count > 0): ?>
            <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-400 text-slate-950 flex-shrink-0">
              <?php echo $pending_facs_count ?>
            </span>
          <?php endif; ?>
        </a>
          
          <a href="<?php echo base_url ?>admin/?page=students" title="Student Master List"
             class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'students' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
            <i class="fa fa-user-graduate w-5 text-center text-sm flex-shrink-0"></i>
            <span class="sidebar-text truncate">Student Master List</span>
          </a>

          <a href="<?php echo base_url ?>admin/?page=departments" title="Academic Departments"
             class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'departments' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
            <i class="fa fa-building-columns w-5 text-center text-sm flex-shrink-0"></i>
            <span class="sidebar-text truncate">Departments</span>
          </a>

          <a href="<?php echo base_url ?>admin/?page=course" title="Degree Programs"
             class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'course' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
            <i class="fa fa-graduation-cap w-5 text-center text-sm flex-shrink-0"></i>
            <span class="sidebar-text truncate">Degree Programs</span>
          </a>
        </div>

        <div class="space-y-1">
          <div class="sidebar-group-title px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">System Administration</div>
          
          <a href="<?php echo base_url ?>admin/?page=user" title="Staff Accounts"
             class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo $current_page === 'user' ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
            <i class="fa fa-users-gear w-5 text-center text-sm flex-shrink-0"></i>
            <span class="sidebar-text truncate">Staff Accounts</span>
          </a>
          
          <a href="<?php echo base_url ?>admin/?page=system_info#tab-profile" title="System Settings" onclick="if(typeof switchSettingsTab === 'function') switchSettingsTab('profile');"
             class="sidebar-icon-container flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold transition-all <?php echo ($current_page === 'system_info' || $current_page === 'about') ? 'bg-brand-700 text-white shadow-md ring-1 ring-brand-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' ?>">
            <i class="fa fa-sliders w-5 text-center text-sm flex-shrink-0"></i>
            <span class="sidebar-text truncate">System Settings</span>
          </a>
        </div>
      <?php endif; ?>

    </nav>
  </div>

  <!-- Bottom Profile Info -->
  <div class="p-3 border-t border-slate-800 flex-shrink-0 bg-slate-900">
    <div class="flex items-center justify-between sidebar-profile-full">
      <div class="flex items-center gap-2.5 overflow-hidden">
        <div class="w-9 h-9 rounded-full bg-brand-700 text-white font-bold text-xs flex items-center justify-center uppercase flex-shrink-0 shadow-sm">
          <?php echo strtoupper(substr($staff_name, 0, 1) ?: 'A') ?>
        </div>
        <div class="sidebar-profile-text overflow-hidden whitespace-nowrap">
          <span class="text-xs font-bold text-white block leading-tight truncate max-w-[110px]"><?php echo htmlspecialchars($staff_name) ?></span>
          <span class="text-[10px] text-brand-300 block leading-tight font-medium">
            <?php echo $is_admin ? 'Administrator' : 'Evaluator' ?>
          </span>
        </div>
      </div>
      <a href="<?php echo base_url ?>admin/logout.php" title="Sign Out" 
         class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800 flex items-center justify-center transition-colors flex-shrink-0">
        <i class="fa fa-power-off text-xs"></i>
      </a>
    </div>

    <div class="sidebar-profile-collapsed hidden flex-col items-center gap-2 py-1">
      <div class="w-9 h-9 rounded-full bg-brand-700 text-white font-bold text-xs flex items-center justify-center uppercase shadow-sm" title="<?php echo htmlspecialchars($staff_name) ?>">
        <?php echo strtoupper(substr($staff_name, 0, 1) ?: 'A') ?>
      </div>
      <a href="<?php echo base_url ?>admin/logout.php" title="Sign Out" 
         class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800 flex items-center justify-center transition-colors">
        <i class="fa fa-power-off text-xs"></i>
      </a>
    </div>
  </div>

</aside>
<script>
  if (localStorage.getItem('admin_sidebar_collapsed') === 'true') {
    document.getElementById('appSidebar')?.classList.add('sidebar-collapsed');
  }
</script>
