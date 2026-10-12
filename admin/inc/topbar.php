<header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30 select-none">
  <div class="flex items-center gap-3">
    <!-- Sidebar Toggle Button -->
    <button type="button" id="sidebarToggleBtn" title="Toggle Sidebar"
            class="w-9 h-9 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 hover:text-slate-900 flex items-center justify-center transition-all cursor-pointer">
      <i class="fa fa-bars text-sm" id="sidebarToggleIcon"></i>
    </button>

    <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>

    <div class="flex items-center gap-2 text-xs">
      <span class="font-semibold text-slate-400 hidden sm:inline">Virtual Vault Nexus</span>
      <span class="text-slate-300 hidden sm:inline">/</span>
      <span class="font-extrabold text-slate-900 uppercase tracking-wider">
        <?php echo ucwords(str_replace('_', ' ', $page ?? 'Dashboard')) ?>
      </span>
    </div>
  </div>

  <div class="flex items-center gap-3">
    <a href="<?php echo base_url ?>" target="_blank" 
       class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 transition-colors">
      <i class="fa fa-arrow-up-right-from-square text-[11px] text-brand-600"></i>
      <span class="hidden sm:inline">Public Catalog</span>
    </a>
  </div>
</header>

<script>
  (function() {
    const sidebar = document.getElementById('appSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    if (!sidebar || !toggleBtn) return;

    // Check localStorage state
    const isCollapsed = localStorage.getItem('admin_sidebar_collapsed') === 'true';
    if (isCollapsed) {
      sidebar.classList.add('sidebar-collapsed');
    }

    toggleBtn.addEventListener('click', function() {
      sidebar.classList.toggle('sidebar-collapsed');
      const nowCollapsed = sidebar.classList.contains('sidebar-collapsed');
      localStorage.setItem('admin_sidebar_collapsed', nowCollapsed ? 'true' : 'false');
    });
  })();
</script>
