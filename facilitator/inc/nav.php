<?php
$current_page = isset($_GET['page']) ? $_GET['page'] : 'home';
$fac_name = trim(($_settings->userdata('firstname') ?? '') . ' ' . ($_settings->userdata('lastname') ?? ''));
$fac_email = $_settings->userdata('email') ?? '';
?>

<header class="bg-white border-b border-slate-200 sticky top-0 z-40">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      
      <!-- Brand -->
      <div class="flex items-center gap-6">
        <a href="<?php echo base_url ?>facilitator/?page=home" class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-brand-600 flex items-center justify-center text-white text-base shadow-sm">
            <i class="fa fa-chalkboard-user"></i>
          </div>
          <div>
            <span class="font-extrabold text-slate-900 text-sm tracking-tight block">Facilitator Workspace</span>
            <span class="text-[10px] text-brand-600 font-semibold uppercase tracking-wider block">VVN OTCAS</span>
          </div>
        </a>

        <!-- Desktop Navigation Links -->
        <nav class="hidden md:flex items-center gap-1">
          <a href="<?php echo base_url ?>facilitator/?page=home" 
             class="px-3 py-2 rounded-lg text-xs font-semibold transition-colors <?php echo $current_page === 'home' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
            <i class="fa fa-chart-pie mr-1 text-[11px]"></i> Overview
          </a>

          <a href="<?php echo base_url ?>facilitator/?page=submit-archive" 
             class="px-3 py-2 rounded-lg text-xs font-semibold transition-colors <?php echo $current_page === 'submit-archive' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
            <i class="fa fa-cloud-arrow-up mr-1 text-[11px]"></i> Submit Archive
          </a>

          <a href="<?php echo base_url ?>facilitator/?page=my_archives" 
             class="px-3 py-2 rounded-lg text-xs font-semibold transition-colors <?php echo $current_page === 'my_archives' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
            <i class="fa fa-box-archive mr-1 text-[11px]"></i> My Archives
          </a>

          <a href="<?php echo base_url ?>facilitator/?page=requested_archive_changes" 
             class="px-3 py-2 rounded-lg text-xs font-semibold transition-colors <?php echo $current_page === 'requested_archive_changes' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' ?>">
            <i class="fa fa-code-pull-request mr-1 text-[11px]"></i> Change Requests
          </a>
        </nav>
      </div>

      <!-- Right Profile Area -->
      <div class="flex items-center gap-3">
        <a href="<?php echo base_url ?>" target="_blank" 
           class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors">
          <i class="fa fa-arrow-up-right-from-square text-[10px]"></i> View Catalog
        </a>

        <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>

        <div class="flex items-center gap-2.5">
          <a href="<?php echo base_url ?>facilitator/?page=profile" class="flex items-center gap-2 group">
            <div class="w-8 h-8 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center">
              <?php echo strtoupper(substr($fac_name, 0, 1) ?: 'F') ?>
            </div>
            <div class="hidden sm:block text-left">
              <span class="text-xs font-bold text-slate-800 block leading-tight group-hover:text-brand-600 transition-colors"><?php echo htmlspecialchars($fac_name) ?></span>
              <span class="text-[10px] text-slate-400 block leading-tight">Faculty Facilitator</span>
            </div>
          </a>

          <a href="<?php echo base_url ?>facilitator/logout.php" title="Sign Out" 
             class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors">
            <i class="fa fa-power-off text-xs"></i>
          </a>
        </div>
      </div>

    </div>
  </div>
</header>
