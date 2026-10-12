<?php
$current_page = isset($_GET['page']) ? $_GET['page'] : 'home';
$is_student = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$student_name = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$student_num = isset($_SESSION['student_number']) ? $_SESSION['student_number'] : '';

// Staff check (Admin, Evaluator, Facilitator)
$is_staff = (isset($_SESSION['userdata']['login_type']) && in_array($_SESSION['userdata']['login_type'], [1, 2])) 
         || (isset($_SESSION['userdata']['id']) && !empty($_SESSION['userdata']['id']));

$staff_name = 'Staff';
$staff_role = 'Staff';
$staff_portal = base_url . 'admin/';
$staff_logout = base_url . 'admin/classes/Login.php?f=logout';

if ($is_staff) {
    if (isset($_SESSION['userdata']['firstname'])) {
        $staff_name = trim($_SESSION['userdata']['firstname'] . ' ' . ($_SESSION['userdata']['lastname'] ?? ''));
    } elseif (isset($_SESSION['userdata']['username'])) {
        $staff_name = $_SESSION['userdata']['username'];
    }
    
    if (isset($_SESSION['userdata']['login_type']) && $_SESSION['userdata']['login_type'] == 2) {
        $staff_role = 'Facilitator';
        $staff_portal = base_url . 'facilitator/';
        $staff_logout = base_url . 'classes/Login.php?f=facilitator_logout';
    } elseif ((isset($_SESSION['userdata']['type']) && $_SESSION['userdata']['type'] == 2) || (isset($_SESSION['userdata']['role']) && $_SESSION['userdata']['role'] === 'evaluator')) {
        $staff_role = 'Evaluator';
        $staff_portal = base_url . 'admin/';
        $staff_logout = base_url . 'classes/Login.php?f=logout';
    } else {
        $staff_role = 'Administrator';
        $staff_portal = base_url . 'admin/';
        $staff_logout = base_url . 'classes/Login.php?f=logout';
    }

    // Auto-resolve any legacy dual-session collision (Staff takes precedence, clean orphaned student)
    if ($is_student) {
        $_settings->clear_student_session();
        $is_student = false;
    }
}
?>

<header class="sticky top-0 z-40 w-full glass-nav border-b border-slate-200/80 transition-all duration-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-20">
      
      <!-- Brand Logo & Title -->
      <a href="<?php echo base_url ?>" class="flex items-center gap-3 group">
        <div class="flex items-center gap-2">
          <!-- System Logo (VVNOTCAS) -->
          <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-gradient-to-br from-brand-700 via-brand-800 to-brand-950 flex items-center justify-center p-1.5 shadow-sm shadow-brand-900/30 group-hover:scale-105 transition-transform duration-200" title="Virtual Vault Nexus">
            <?php if (is_file(base_app . 'uploads/logo.png')): ?>
              <img src="<?php echo base_url ?>uploads/logo.png" alt="VVNOTCAS Logo" class="w-full h-full object-contain filter brightness-110">
            <?php else: ?>
              <i class="fa fa-vault text-white text-xl"></i>
            <?php endif; ?>
          </div>

          <!-- School Logo (Clarendon College) -->
          <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white border border-slate-200/90 flex items-center justify-center p-1 shadow-sm group-hover:scale-105 transition-transform duration-200" title="Clarendon College">
            <?php if (is_file(base_app . 'uploads/school_logo.png')): ?>
              <img src="<?php echo base_url ?>uploads/school_logo.png" alt="Clarendon College Seal" class="w-full h-full object-contain">
            <?php elseif (is_file(base_app . 'uploads/vvn.png')): ?>
              <img src="<?php echo base_url ?>uploads/vvn.png" alt="Clarendon College Seal" class="w-full h-full object-contain">
            <?php else: ?>
              <i class="fa fa-graduation-cap text-brand-700 text-lg"></i>
            <?php endif; ?>
          </div>
        </div>

        <div>
          <div class="flex items-center gap-2">
            <span class="font-extrabold text-slate-900 text-base sm:text-lg tracking-tight group-hover:text-brand-700 transition-colors">
              Virtual Vault <span class="text-brand-700 font-bold">Nexus</span>
            </span>
            <!--<span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-brand-50 text-brand-800 border border-brand-200/80">
              VVN OTCAS
            </span>-->
          </div>
          <p class="text-[10px] sm:text-[11px] font-medium text-slate-500 tracking-wide uppercase">Online Thesis and Capstone Archiving System</p>
        </div>
      </a>

      <!-- Desktop Navigation Menu -->
      <nav class="hidden lg:flex items-center gap-2 xl:gap-4">
        <a href="<?php echo base_url ?>?page=home" 
           class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors <?php echo $current_page === 'home' ? 'text-brand-600 bg-brand-50/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' ?>">
          Home
        </a>

        <!-- Consolidated Browse Repository Dropdown -->
        <div class="relative group">
          <a href="<?php echo base_url ?>?page=projects" 
             class="px-3.5 py-2 rounded-lg text-sm font-semibold flex items-center gap-1.5 transition-colors <?php echo in_array($current_page, ['projects', 'keyword_mapping', 'projects_per_department', 'projects_per_course']) ? 'text-brand-600 bg-brand-50/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' ?>">
            <span>Browse Repository</span>
            <i class="fa fa-chevron-down text-[10px] opacity-60 group-hover:rotate-180 transition-transform duration-200"></i>
          </a>
          <div class="absolute left-0 mt-1 w-64 rounded-xl bg-white shadow-xl ring-1 ring-slate-900/5 py-2 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-150 transform origin-top-left -translate-y-1 group-hover:translate-y-0 z-50">
            <a href="<?php echo base_url ?>?page=projects" 
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-brand-50 hover:text-brand-700 transition-colors">
              <i class="fa fa-book-bookmark text-brand-600 w-4 text-center"></i>
              <div>
                <span class="block">All Researches & Works</span>
                <span class="text-[10px] font-normal text-slate-400">Search complete institutional catalog</span>
              </div>
            </a>
            <a href="<?php echo base_url ?>?page=keyword_mapping" 
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700 transition-colors">
              <i class="fa fa-diagram-project text-brand-600 w-4 text-center"></i>
              <div>
                <span class="block font-semibold">Interactive Keyword Map</span>
                <span class="text-[10px] text-slate-400">Visual thesis & topic relationships</span>
              </div>
            </a>
            <div class="border-t border-slate-100 my-1"></div>
            <a href="<?php echo base_url ?>?page=projects_per_department" 
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700 transition-colors">
              <i class="fa fa-building-columns text-slate-400 w-4 text-center"></i>
              <div>
                <span class="block font-semibold">Academic Departments</span>
                <span class="text-[10px] text-slate-400">Browse by college division</span>
              </div>
            </a>
            <a href="<?php echo base_url ?>?page=projects_per_course" 
               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700 transition-colors">
              <i class="fa fa-graduation-cap text-slate-400 w-4 text-center"></i>
              <div>
                <span class="block font-semibold">Degree Programs</span>
                <span class="text-[10px] text-slate-400">Browse by degree course</span>
              </div>
            </a>
          </div>
        </div>

        <a href="<?php echo base_url ?>?page=awards" 
           class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors flex items-center gap-1.5 <?php echo $current_page === 'awards' ? 'text-amber-600 bg-amber-50/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' ?>">
          <i class="fa fa-trophy text-amber-500 text-xs"></i>
          <span>Awards</span>
        </a>

        <a href="<?php echo base_url ?>?page=about" 
           class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors <?php echo $current_page === 'about' ? 'text-brand-600 bg-brand-50/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' ?>">
          About
        </a>
      </nav>

      <!-- Right Action Area -->
      <div class="hidden sm:flex items-center gap-2.5">
        <?php if ($is_student): ?>
          <!-- Logged in Student Info -->
          <div class="flex items-center gap-3 pl-3 pr-1 py-1 rounded-full bg-slate-100/80 border border-slate-200/80">
            <div class="flex flex-col text-right">
              <span class="text-xs font-bold text-slate-800 leading-tight"><?php echo htmlspecialchars($student_name) ?></span>
              <span class="text-[10px] font-semibold text-brand-600 leading-tight"><?php echo htmlspecialchars($student_num) ?></span>
            </div>
            <div class="w-8 h-8 rounded-full bg-brand-600 text-white flex items-center justify-center font-bold text-xs uppercase shadow-sm">
              <?php echo substr($student_name, 0, 1) ?>
            </div>
            <a href="<?php echo base_url ?>logout.php" title="Sign Out" 
               class="w-7 h-7 rounded-full hover:bg-rose-100 text-slate-400 hover:text-rose-600 flex items-center justify-center transition-colors">
              <i class="fa fa-arrow-right-from-bracket text-xs"></i>
            </a>
          </div>
        <?php elseif ($is_staff): ?>
          <!-- Logged in Staff (Admin, Evaluator, Facilitator) Info -->
          <div class="flex items-center gap-3 pl-3 pr-1.5 py-1 rounded-full bg-slate-900 text-white border border-slate-800 shadow-sm">
            <div class="flex flex-col text-right">
              <span class="text-xs font-bold text-slate-100 leading-tight"><?php echo htmlspecialchars($staff_name) ?></span>
              <span class="text-[10px] font-semibold text-emerald-400 leading-tight"><?php echo htmlspecialchars($staff_role) ?></span>
            </div>
            <a href="<?php echo $staff_portal ?>" title="<?php echo htmlspecialchars($staff_role) ?> Dashboard" 
               class="w-8 h-8 rounded-full bg-brand-600 text-white flex items-center justify-center font-bold text-xs uppercase hover:bg-brand-500 transition-colors shadow-sm">
              <?php echo substr($staff_name, 0, 1) ?>
            </a>
            <a href="<?php echo $staff_logout ?>" title="Sign Out" 
               class="w-7 h-7 rounded-full hover:bg-rose-950/60 text-slate-400 hover:text-rose-400 flex items-center justify-center transition-colors">
              <i class="fa fa-arrow-right-from-bracket text-xs"></i>
            </a>
          </div>
        <?php else: ?>
          <!-- Public Institutional Sign In Button -->
          <a href="<?php echo base_url ?>login.php" 
             class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100/80 hover:bg-brand-600 hover:text-white border border-slate-200/80 transition-all shadow-sm">
            <i class="fa fa-right-to-bracket text-xs"></i> Institutional Sign In
          </a>
        <?php endif; ?>
      </div>

      <!-- Mobile Hamburger Button -->
      <div class="flex lg:hidden items-center">
        <button id="mobileMenuBtn" class="p-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors">
          <i class="fa fa-bars text-lg"></i>
        </button>
      </div>

    </div>
  </div>

  <!-- Mobile Drawer Menu -->
  <div id="mobileMenu" class="hidden lg:hidden border-t border-slate-200 bg-white/95 backdrop-blur-md px-4 pt-3 pb-5 space-y-2">
    <a href="<?php echo base_url ?>?page=home" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100">Home</a>
    <a href="<?php echo base_url ?>?page=projects" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100">Browse Repository</a>
    <a href="<?php echo base_url ?>?page=keyword_mapping" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100 flex items-center justify-between">
      <span>Keyword Mapping</span>
      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">Interactive</span>
    </a>
    <a href="<?php echo base_url ?>?page=projects_per_department" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 pl-6">↳ Academic Departments</a>
    <a href="<?php echo base_url ?>?page=projects_per_course" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 pl-6">↳ Degree Programs</a>
    <a href="<?php echo base_url ?>?page=awards" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100 flex items-center justify-between">
      <span class="flex items-center gap-2"><i class="fa fa-trophy text-amber-500 text-xs"></i> Awards & Honors</span>
      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Hall of Fame</span>
    </a>
    <a href="<?php echo base_url ?>?page=about" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100">About VVN</a>
    
    <div class="pt-3 border-t border-slate-200 flex flex-col gap-2">
      <?php if ($is_student): ?>
        <div class="px-3 py-2 text-xs font-semibold text-slate-500">Signed in as: <strong class="text-slate-800"><?php echo htmlspecialchars($student_name) ?></strong></div>
        <a href="<?php echo base_url ?>logout.php" class="w-full text-center px-4 py-2.5 rounded-xl text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100">Sign Out</a>
      <?php elseif ($is_staff): ?>
        <div class="px-3 py-2 text-xs font-semibold text-slate-700 bg-slate-100 rounded-lg flex items-center justify-between">
          <span>Signed in: <strong class="text-slate-900"><?php echo htmlspecialchars($staff_name) ?></strong></span>
          <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800"><?php echo htmlspecialchars($staff_role) ?></span>
        </div>
        <div class="flex items-center gap-2">
          <a href="<?php echo $staff_portal ?>" class="flex-1 text-center px-4 py-2 rounded-xl text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800">Go to <?php echo htmlspecialchars($staff_role) ?> Portal</a>
          <a href="<?php echo $staff_logout ?>" class="px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100" title="Sign Out"><i class="fa fa-arrow-right-from-bracket"></i></a>
        </div>
      <?php else: ?>
        <a href="<?php echo base_url ?>login.php" class="w-full text-center px-4 py-2.5 rounded-xl text-xs font-semibold text-white bg-brand-600 hover:bg-brand-700">Institutional Sign In</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<script>
  document.getElementById('mobileMenuBtn')?.addEventListener('click', function() {
    const menu = document.getElementById('mobileMenu');
    menu.classList.toggle('hidden');
  });
</script>
