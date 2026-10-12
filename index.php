<?php
require_once(__DIR__ . '/config.php');

// Handle Exit Demo
if (isset($_GET['exit_demo'])) {
    unset($_SESSION['demo_security_mode']);
    $clean_page = isset($_GET['page']) ? trim($_GET['page']) : 'home';
    $clean_page = preg_replace('/[^a-zA-Z0-9_-]/', '', $clean_page);
    $dest = base_url . ($clean_page !== 'home' ? '?page=' . $clean_page : '');
    redirect($dest);
    exit;
}

// Handle Set Demo Mode via URL
if (isset($_GET['demo_mode']) && in_array($_GET['demo_mode'], ['1', '2', '3', '4', '5'])) {
    $_SESSION['demo_security_mode'] = $_GET['demo_mode'];
}

// Determine active security mode
$is_demo_active = isset($_SESSION['demo_security_mode']);
if ($is_demo_active) {
    $security_mode = $_SESSION['demo_security_mode'];
} else {
    $db_mode = $_settings->info('archive_security_mode');
    $security_mode = (!empty($db_mode) && in_array($db_mode, ['1', '2', '3', '4', '5'])) ? $db_mode : '1';
}

// Check user identity
$is_student = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$is_staff = (isset($_SESSION['userdata']['login_type']) && in_array($_SESSION['userdata']['login_type'], [1, 2])) 
         || (isset($_SESSION['userdata']['id']) && !empty($_SESSION['userdata']['id']));

$staff_role = 'Staff';
$staff_portal = base_url . 'admin/';
if ($is_staff) {
    if (isset($_SESSION['userdata']['login_type']) && $_SESSION['userdata']['login_type'] == 2) {
        $staff_role = 'Facilitator';
        $staff_portal = base_url . 'facilitator/';
    } elseif ((isset($_SESSION['userdata']['type']) && $_SESSION['userdata']['type'] == 2) || (isset($_SESSION['userdata']['role']) && $_SESSION['userdata']['role'] === 'evaluator')) {
        $staff_role = 'Evaluator';
        $staff_portal = base_url . 'admin/';
    } else {
        $staff_role = 'Administrator';
        $staff_portal = base_url . 'admin/';
    }

    // Auto-resolve any legacy dual-session collision (Staff takes precedence, clean orphaned student)
    if ($is_student) {
        $_settings->clear_student_session();
        $is_student = false;
    }
}

// In Demo Mode, simulate visitor/guest access so staff can test what visitors experience.
// In Option 5 (Open Access), visitors have full access without login!
// In other modes, verified students and all staff have FULL UNRESTRICTED access!
if ($is_demo_active) {
    $can_view_archive = ($security_mode === '5');
} else {
    $can_view_archive = ($security_mode === '5' || $is_student || $is_staff);
}

$page = isset($_GET['page']) ? trim($_GET['page']) : 'home';
$page = preg_replace('/[^a-zA-Z0-9_-]/', '', $page);
if (empty($page)) {
    $page = 'home';
}

// Mode 4: Complete Site Gatekeeper (Total Wall)
// Immediately bounce unauthenticated visitors to login
if ($security_mode === '4' && !$can_view_archive) {
    $curr_url = 'index.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    redirect('login.php?redirect=' . urlencode($curr_url));
    exit;
}

// Mode 3: Strict Direct Gatekeeper
// Immediately bounce unauthenticated visitors attempting to view any study details page
if ($security_mode === '3' && $page === 'view_archive' && !$can_view_archive) {
    $curr_url = 'index.php?' . $_SERVER['QUERY_STRING'];
    redirect('login.php?redirect=' . urlencode($curr_url));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 text-slate-800 antialiased">
<?php require_once(__DIR__ . '/inc/header.php'); ?>
<body class="min-h-full flex flex-col bg-slate-50 font-sans selection:bg-brand-500 selection:text-white">

  <!-- Staff Access Bar (visible when logged in as staff and not in demo mode) -->
  <?php if ($is_staff && !$is_demo_active): ?>
    <div class="bg-slate-900 text-white text-xs px-4 py-2 border-b border-slate-800 flex flex-wrap items-center justify-between gap-2 z-40">
      <div class="flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span class="font-bold text-slate-200"><?php echo htmlspecialchars($staff_role) ?> Session</span>
        <span class="text-slate-400">|</span>
        <span class="text-slate-300">Live Repository Security: <strong>Option <?php echo htmlspecialchars($security_mode) ?></strong></span>
        <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold border border-emerald-500/30 text-[10px]">Full Access Granted</span>
      </div>
      <div class="flex items-center gap-3">
        <a href="<?php echo $staff_portal ?>" class="text-slate-300 hover:text-white font-semibold text-[11px]">
          <i class="fa fa-gauge-high mr-1"></i><?php echo htmlspecialchars($staff_role) ?> Dashboard
        </a>
        <?php if ($staff_role === 'Administrator'): ?>
          <a href="<?php echo base_url ?>admin/?page=system_info" class="text-slate-300 hover:text-white font-semibold text-[11px]">
            <i class="fa fa-shield-halved mr-1"></i>Security Settings
          </a>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Top Navigation Bar -->
  <?php require_once(__DIR__ . '/inc/topBarNav.php'); ?>

  <!-- Main Content Body -->
  <main class="flex-grow">
    <?php
    $target_file = __DIR__ . '/' . $page . '.php';
    if (file_exists($target_file)) {
        include($target_file);
    } else {
    ?>
      <div class="max-w-4xl mx-auto px-4 py-24 text-center">
        <div class="w-20 h-20 mx-auto rounded-3xl bg-brand-50 flex items-center justify-center text-brand-600 text-3xl mb-6 shadow-sm">
          <i class="fa fa-folder-open"></i>
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mb-3">Page Not Found</h1>
        <p class="text-slate-500 text-base max-w-md mx-auto mb-8">
          The research archive or page you are looking for does not exist or may have been relocated.
        </p>
        <a href="<?php echo base_url ?>?page=home" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm transition-all shadow-sm">
          <i class="fa fa-arrow-left text-xs"></i> Return to Repository Home
        </a>
      </div>
    <?php
    }
    ?>
  </main>

  <!-- Institutional Footer -->
  <?php require_once(__DIR__ . '/inc/footer.php'); ?>

  <!-- Persistent Interactive Demo Floating Controller -->
  <?php if ($is_demo_active): ?>
    <?php
      $m_names = [
        '1' => 'Option 1: Hybrid Teaser', 
        '2' => 'Option 2: Blurred Preview', 
        '3' => 'Option 3: Strict Direct Gate', 
        '4' => 'Option 4: Complete Site Wall',
        '5' => 'Option 5: Full Open Access'
      ];
    ?>
    <div class="fixed bottom-4 left-1/2 -translate-x-1/2 sm:left-auto sm:right-6 sm:translate-x-0 z-50 flex flex-col sm:flex-row items-center gap-2 sm:gap-3 p-3 bg-slate-900/95 text-white rounded-2xl shadow-2xl border border-slate-700/80 text-xs backdrop-blur-md max-w-lg w-auto">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center font-bold text-sm shadow-sm flex-shrink-0">
          <i class="fa fa-flask"></i>
        </div>
        <div>
          <div class="font-extrabold flex items-center gap-1.5 text-slate-100">
            <span>Demo Mode:</span>
            <span class="text-amber-400 font-bold"><?php echo htmlspecialchars($m_names[$security_mode] ?? 'Option ' . $security_mode) ?></span>
          </div>
          <span class="text-[10px] text-slate-300 font-medium block">Simulating visitor experience</span>
        </div>
      </div>

      <div class="flex items-center gap-1 pt-2 sm:pt-0 border-t sm:border-t-0 sm:border-l border-slate-700 sm:pl-3">
        <a href="<?php echo base_url ?>?demo_mode=1" 
           title="Switch to Option 1: Hybrid Teaser"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '1' ? 'bg-brand-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 1
        </a>
        <a href="<?php echo base_url ?>?demo_mode=2" 
           title="Switch to Option 2: Blurred Content Preview"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '2' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 2
        </a>
        <a href="<?php echo base_url ?>?demo_mode=3" 
           title="Switch to Option 3: Strict Direct Gatekeeper"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '3' ? 'bg-amber-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 3
        </a>
        <a href="<?php echo base_url ?>?demo_mode=4" 
           title="Switch to Option 4: Complete Site Wall"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '4' ? 'bg-rose-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 4
        </a>
        <a href="<?php echo base_url ?>?demo_mode=5" 
           title="Switch to Option 5: Full Open Access"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '5' ? 'bg-emerald-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 5
        </a>
        <a href="<?php echo base_url ?>?exit_demo=1" 
           title="Exit Demo and return to real database settings"
           class="ml-1.5 px-2.5 py-1 bg-white/10 hover:bg-white/20 rounded-lg text-[10px] font-bold text-slate-200 transition-colors border border-white/10 whitespace-nowrap">
          <i class="fa fa-times text-[9px] mr-1"></i>Exit
        </a>
      </div>
    </div>
  <?php endif; ?>

</body>
</html>
