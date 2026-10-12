<?php
$is_student = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$is_staff = (isset($_SESSION['userdata']['login_type']) && in_array($_SESSION['userdata']['login_type'], [1, 2])) 
         || (isset($_SESSION['userdata']['id']) && !empty($_SESSION['userdata']['id']));

$is_demo_active = isset($_SESSION['demo_security_mode']);
if ($is_demo_active) {
    $security_mode = $_SESSION['demo_security_mode'];
    $can_view_archive = ($security_mode === '5');
} else {
    $db_mode = $_settings->info('archive_security_mode');
    $security_mode = (!empty($db_mode) && in_array($db_mode, ['1', '2', '3', '4', '5'])) ? $db_mode : '1';
    $can_view_archive = ($security_mode === '5' || $is_student || $is_staff);
}

// Filters and view preferences
$selected_year = isset($_GET['sy']) ? trim($_GET['sy']) : '';
$selected_dept = isset($_GET['dept']) ? intval($_GET['dept']) : 0;
$selected_course = isset($_GET['course']) ? intval($_GET['course']) : 0;
$view_mode = isset($_GET['view']) && $_GET['view'] === 'grid' ? 'grid' : 'timeline'; // Default timeline
$group_by = isset($_GET['group']) && in_array($_GET['group'], ['all', 'department', 'course', 'year']) ? $_GET['group'] : 'all';

// Gather all distinct school years present in award_list
$years_qry = $conn->query("SELECT DISTINCT school_year FROM award_list WHERE status = 1 ORDER BY school_year DESC");
$available_years = [];
while ($y = $years_qry->fetch_assoc()) {
    $available_years[] = $y['school_year'];
}

// Fetch all active departments for filters with award counts
$all_depts_qry = $conn->query("SELECT d.id, d.name, COUNT(aw.id) as award_count 
    FROM department_list d 
    LEFT JOIN course_list c ON c.department_id = d.id 
    LEFT JOIN award_list aw ON aw.course_id = c.id AND aw.status = 1 
    WHERE d.status = 1 
    GROUP BY d.id, d.name 
    ORDER BY d.name ASC");
$all_depts = [];
while ($d = $all_depts_qry->fetch_assoc()) {
    $all_depts[] = $d;
}

// Fetch all active courses for filters with award counts
$all_courses_qry = $conn->query("SELECT c.id, c.name, c.department_id, d.name as dept_name, COUNT(aw.id) as award_count 
    FROM course_list c 
    LEFT JOIN department_list d ON c.department_id = d.id 
    LEFT JOIN award_list aw ON aw.course_id = c.id AND aw.status = 1 
    WHERE c.status = 1 
    GROUP BY c.id, c.name, c.department_id, d.name 
    ORDER BY d.name ASC, c.name ASC");
$all_courses = [];
while ($c = $all_courses_qry->fetch_assoc()) {
    $all_courses[] = $c;
}

// Build query conditions (all awards are now per thesis or capstone)
$where = ["aw.status = 1"];
if (!empty($selected_year) && $selected_year !== 'all') {
    $esc_year = $conn->real_escape_string($selected_year);
    $where[] = "aw.school_year = '{$esc_year}'";
}
if ($selected_dept > 0) {
    $where[] = "c.department_id = '{$selected_dept}'";
}
if ($selected_course > 0) {
    $where[] = "aw.course_id = '{$selected_course}'";
}

$where_sql = implode(' AND ', $where);

// Fetch awards sorted by year and date
$awards_qry = $conn->query("SELECT aw.*, c.name as course_name, c.description as course_desc, c.department_id,
    d.name as department_name, 
    a.title as archive_title, a.archive_code, a.abstract as archive_abstract, a.banner_path as archive_banner
    FROM award_list aw
    LEFT JOIN course_list c ON aw.course_id = c.id
    LEFT JOIN department_list d ON c.department_id = d.id
    LEFT JOIN archive_list a ON aw.archive_id = a.id
    WHERE {$where_sql}
    ORDER BY aw.school_year DESC, aw.date_awarded DESC, aw.id DESC");

$awards = [];
$grouped_awards = [];

while ($row = $awards_qry->fetch_assoc()) {
    $awards[] = $row;
    
    // Grouping classification
    if ($group_by === 'department') {
        $grp_key = !empty($row['department_name']) ? $row['department_name'] : 'General Academic Division';
        $grp_icon = 'fa-building-columns';
        $grp_sub = 'Department Honors';
    } elseif ($group_by === 'course') {
        $grp_key = !empty($row['course_name']) ? $row['course_name'] : 'Degree Program';
        $grp_icon = 'fa-graduation-cap';
        $grp_sub = !empty($row['department_name']) ? $row['department_name'] : 'Academic Program';
    } elseif ($group_by === 'year') {
        $grp_key = 'Academic Year ' . $row['school_year'];
        $grp_icon = 'fa-calendar';
        $grp_sub = 'Class of ' . $row['school_year'];
    } else { // default 'all' (All Shown)
        $grp_key = 'All Awarded Studies';
        $grp_icon = 'fa-trophy';
        $grp_sub = 'Institutional Capstone & Thesis Honors';
    }

    if (!isset($grouped_awards[$grp_key])) {
        $grouped_awards[$grp_key] = [
            'key' => $grp_key,
            'sub' => $grp_sub,
            'icon' => $grp_icon,
            'items' => []
        ];
    }
    $grouped_awards[$grp_key]['items'][] = $row;
}

// Helper query string builder to preserve active filters
if (!function_exists('build_filter_url')) {
    function build_filter_url($overrides = []) {
        global $selected_year, $selected_dept, $selected_course, $view_mode, $group_by;
        $params = [
            'page' => 'awards',
            'view' => $overrides['view'] ?? $view_mode,
            'group' => $overrides['group'] ?? $group_by,
            'dept' => $overrides['dept'] ?? $selected_dept,
            'course' => $overrides['course'] ?? $selected_course
        ];
        
        if (isset($overrides['sy'])) {
            if ($overrides['sy'] !== 'all') $params['sy'] = $overrides['sy'];
            else $params['all'] = 1;
        } elseif (!empty($selected_year) && $selected_year !== 'all') {
            $params['sy'] = $selected_year;
        } elseif (isset($_GET['all'])) {
            $params['all'] = 1;
        }

        $clean = [];
        foreach ($params as $k => $v) {
            if (!empty($v) && $v !== 0 && $v !== '0') $clean[$k] = $v;
        }
        return base_url . '?' . http_build_query($clean);
    }
}

// Helper to parse individual awardees list (supports JSON or legacy string)
if (!function_exists('parse_individual_awardees')) {
    function parse_individual_awardees($raw) {
        if (empty($raw)) return [];
        $raw = trim($raw);
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
        if (preg_match('/^(.*?)\s*\((.*?)\)$/', $raw, $m)) {
            return [['name' => trim($m[1]), 'award' => trim($m[2])]];
        }
        return [['name' => $raw, 'award' => '']];
    }
}
?>

<div class="bg-slate-50 min-h-screen pb-24 text-slate-800">
  
  <!-- ======================================================== -->
  <!-- HERO HEADER -->
  <!-- ======================================================== -->
  <section class="border-b border-slate-200 bg-white pt-10 pb-12 shadow-2xs">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
      
      <!-- Institutional Brand Badge -->
      <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-brand-50 text-brand-900 text-xs font-semibold tracking-wide mb-4 border border-brand-200/80 shadow-2xs">
        <i class="fa fa-trophy text-amber-500 text-sm"></i>
        <span>Clarendon College &bull; Academic Honors & Research Excellence</span>
      </div>

      <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight mb-2">
        Awarded Theses & Capstones
        <span class="block text-brand-700 text-xl sm:text-2xl font-bold mt-1">
          Hall of Fame & Research Distinctions
        </span>
      </h1>

      <p class="text-slate-500 text-xs sm:text-sm max-w-2xl mx-auto leading-relaxed mb-6">
        An institutional directory celebrating recognized thesis and capstone studies, honoring outstanding research innovations and the individual student awardees who brought them to life.
      </p>

      <!-- View Format Switcher (Timeline View vs Grid View) -->
      <div class="inline-flex p-1.5 rounded-2xl bg-slate-100 border border-slate-300/80 shadow-xs mb-5">
        <a href="<?php echo build_filter_url(['view' => 'timeline']) ?>" 
           class="inline-flex items-center gap-2 px-5 sm:px-6 py-2 rounded-xl text-xs font-bold transition-all <?php echo $view_mode === 'timeline' ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
          <i class="fa fa-timeline text-xs <?php echo $view_mode === 'timeline' ? 'text-amber-300' : 'text-brand-600' ?>"></i>
          <span>Chronological Timeline</span>
        </a>
        <a href="<?php echo build_filter_url(['view' => 'grid']) ?>" 
           class="inline-flex items-center gap-2 px-5 sm:px-6 py-2 rounded-xl text-xs font-bold transition-all <?php echo $view_mode === 'grid' ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
          <i class="fa fa-grip-vertical text-xs <?php echo $view_mode === 'grid' ? 'text-amber-300' : 'opacity-70' ?>"></i>
          <span>Grid Showcase</span>
        </a>
      </div>

      <!-- Quick Academic Year Pills -->
      <?php if (!empty($available_years)): ?>
        <div class="flex flex-wrap items-center justify-center gap-1.5 max-w-3xl mx-auto text-xs pt-1">
          <span class="text-slate-500 font-semibold mr-1">Academic Year:</span>
          <a href="<?php echo build_filter_url(['sy' => 'all']) ?>" 
             class="px-3 py-1 rounded-lg font-semibold transition-all <?php echo ($selected_year === '' || isset($_GET['all'])) ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:border-brand-200 hover:bg-brand-50/50' ?>">
            All Years
          </a>
          <?php foreach ($available_years as $sy): ?>
            <a href="<?php echo build_filter_url(['sy' => $sy]) ?>" 
               class="px-3 py-1 rounded-lg font-semibold transition-all <?php echo ($selected_year === $sy && !isset($_GET['all'])) ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:border-brand-200 hover:bg-brand-50/50' ?>">
              S.Y. <?php echo htmlspecialchars($sy) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </section>

  <!-- ======================================================== -->
  <!-- TIMELINE ORGANIZATION & FILTER CONTROLS -->
  <!-- ======================================================== -->
  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
    
    <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-sm mb-8 space-y-4">
      
      <!-- Top Row: Organization Mode Switcher (All Shown, Per Department, Per Course) -->
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
        
        <div class="flex flex-wrap items-center gap-2.5">
          <span class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
            <i class="fa fa-layer-group text-brand-600"></i> Organize Studies:
          </span>
          <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200 text-xs">
            <a href="<?php echo build_filter_url(['group' => 'all']) ?>" 
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg font-bold transition-all <?php echo $group_by === 'all' ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
              <i class="fa fa-globe text-[11px] <?php echo $group_by === 'all' ? 'text-amber-300' : '' ?>"></i>
              <span>All Shown</span>
            </a>
            <a href="<?php echo build_filter_url(['group' => 'department']) ?>" 
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg font-bold transition-all <?php echo $group_by === 'department' ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
              <i class="fa fa-building-columns text-[11px] <?php echo $group_by === 'department' ? 'text-amber-300' : '' ?>"></i>
              <span>Per Department</span>
            </a>
            <a href="<?php echo build_filter_url(['group' => 'course']) ?>" 
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg font-bold transition-all <?php echo $group_by === 'course' ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
              <i class="fa fa-graduation-cap text-[11px] <?php echo $group_by === 'course' ? 'text-amber-300' : '' ?>"></i>
              <span>Per Course / Degree</span>
            </a>
            <a href="<?php echo build_filter_url(['group' => 'year']) ?>" 
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg font-bold transition-all <?php echo $group_by === 'year' ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
              <i class="fa fa-calendar-days text-[11px] <?php echo $group_by === 'year' ? 'text-amber-300' : '' ?>"></i>
              <span>Per Academic Year</span>
            </a>
          </div>
        </div>

        <!-- Live Instant Search Bar -->
        <div class="relative w-full lg:w-72">
          <i class="fa fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
          <input type="text" id="liveSearchInput" placeholder="Quick search study, author, or awardee..." 
                 oninput="filterAwardCards(this.value)"
                 class="w-full pl-9 pr-8 py-2 rounded-xl border border-slate-200 bg-slate-50/70 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 text-slate-800 font-medium">
          <button type="button" onclick="clearLiveSearch()" id="clearSearchBtn" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 hidden text-xs">
            <i class="fa fa-times-circle"></i>
          </button>
        </div>

      </div>

      <!-- Bottom Row: Department and Course Filters + Stats -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        
        <!-- Department Quick Dropdown / Filter -->
        <form method="GET" action="<?php echo base_url ?>" class="flex flex-wrap items-center gap-3">
          <input type="hidden" name="page" value="awards">
          <input type="hidden" name="view" value="<?php echo htmlspecialchars($view_mode) ?>">
          <input type="hidden" name="group" value="<?php echo htmlspecialchars($group_by) ?>">
          <?php if (!empty($selected_year)): ?><input type="hidden" name="sy" value="<?php echo htmlspecialchars($selected_year) ?>"><?php endif; ?>
          <?php if (isset($_GET['all'])): ?><input type="hidden" name="all" value="1"><?php endif; ?>

          <!-- Department Selector -->
          <div class="flex items-center gap-1.5">
            <label for="dept_filter" class="font-bold text-slate-600 whitespace-nowrap">Filter Dept:</label>
            <select id="dept_filter" name="dept" onchange="this.form.submit()"
                    class="text-xs rounded-xl border border-slate-200 bg-slate-50 py-1.5 px-3 focus:outline-none focus:bg-white text-slate-800 font-medium">
              <option value="0">All Departments</option>
              <?php foreach ($all_depts as $dept): ?>
                <option value="<?php echo $dept['id'] ?>" <?php echo $selected_dept == $dept['id'] ? 'selected' : '' ?>>
                  <?php echo htmlspecialchars($dept['name']) ?> (<?php echo $dept['award_count'] ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Course Selector -->
          <div class="flex items-center gap-1.5">
            <label for="course_filter" class="font-bold text-slate-600 whitespace-nowrap">Degree:</label>
            <select id="course_filter" name="course" onchange="this.form.submit()"
                    class="text-xs rounded-xl border border-slate-200 bg-slate-50 py-1.5 px-3 focus:outline-none focus:bg-white text-slate-800 font-medium">
              <option value="0">All Degree Programs</option>
              <?php foreach ($all_courses as $crs): ?>
                <option value="<?php echo $crs['id'] ?>" <?php echo $selected_course == $crs['id'] ? 'selected' : '' ?>>
                  <?php echo htmlspecialchars($crs['name']) ?> (<?php echo $crs['award_count'] ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <?php if ($selected_dept > 0 || $selected_course > 0 || (!empty($selected_year) && $selected_year !== 'all')): ?>
            <a href="<?php echo build_filter_url(['dept' => 0, 'course' => 0, 'sy' => 'all']) ?>" 
               class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] transition-colors flex items-center gap-1">
              <i class="fa fa-undo text-[10px]"></i> Reset
            </a>
          <?php endif; ?>
        </form>

        <div class="text-[11px] text-slate-500 font-medium flex items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-900 border border-amber-200 font-bold">
            <i class="fa fa-trophy text-amber-600 text-[10px]"></i>
            <span id="awardCountBadge"><?php echo count($awards) ?></span> Awarded <?php echo count($awards) === 1 ? 'Study' : 'Studies' ?>
          </span>
        </div>

      </div>

    </div>

    <!-- ======================================================== -->
    <!-- VIEW MODE 1: CHRONOLOGICAL UNIFORM TIMELINE -->
    <!-- ======================================================== -->
    <?php if ($view_mode === 'timeline'): ?>
      
      <?php if (!empty($grouped_awards)): ?>
        <div class="space-y-12" id="awardsContainer">
          
          <?php $global_idx = 0; ?>
          <?php foreach ($grouped_awards as $group_title => $group_data): ?>
            <div class="award-group-section" data-group-key="<?php echo htmlspecialchars($group_title) ?>">
              
              <!-- Sticky Group Header Banner -->
              <div class="sticky top-16 z-20 py-3.5 mb-8 bg-slate-50/95 backdrop-blur-md border-b border-slate-200/90">
                <div class="flex flex-wrap items-center justify-between gap-3">
                  
                  <div class="flex items-center gap-3">
                    <?php if ($group_by === 'department'): ?>
                      <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-brand-900 text-white shadow-sm border border-brand-800">
                        <i class="fa fa-building-columns text-amber-400 text-sm"></i>
                        <span class="text-sm sm:text-base font-extrabold text-white"><?php echo htmlspecialchars($group_title) ?></span>
                      </div>
                      <span class="text-xs font-semibold text-slate-500 hidden sm:inline">&bull; <?php echo htmlspecialchars($group_data['sub']) ?></span>
                    <?php elseif ($group_by === 'course'): ?>
                      <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-indigo-900 text-white shadow-sm border border-indigo-800">
                        <i class="fa fa-graduation-cap text-amber-400 text-sm"></i>
                        <span class="text-sm sm:text-base font-extrabold text-white"><?php echo htmlspecialchars($group_title) ?></span>
                      </div>
                      <span class="text-xs font-semibold text-slate-500 hidden sm:inline">&bull; <?php echo htmlspecialchars($group_data['sub']) ?></span>
                    <?php elseif ($group_by === 'year'): ?>
                      <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-slate-900 text-white shadow-sm border border-slate-800">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                        <span class="text-sm sm:text-base font-extrabold text-white"><?php echo htmlspecialchars($group_title) ?></span>
                      </div>
                    <?php else: // 'all' ?>
                      <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-brand-900 text-white shadow-sm border border-brand-800">
                        <i class="fa fa-trophy text-amber-400 text-sm"></i>
                        <span class="text-sm sm:text-base font-extrabold text-white">All Recognized Capstone & Thesis Studies</span>
                      </div>
                    <?php endif; ?>
                  </div>

                  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white text-slate-700 border border-slate-200 shadow-2xs">
                    <i class="fa fa-award text-amber-500 text-xs"></i>
                    <span><?php echo count($group_data['items']) ?> <?php echo count($group_data['items']) === 1 ? 'Awarded Study' : 'Awarded Studies' ?></span>
                  </span>

                </div>
              </div>

              <!-- Refined Timeline Spine with Uniform Cards -->
              <div class="relative border-l-2 border-slate-200 ml-4 sm:ml-7 pl-6 sm:pl-10 space-y-8">
                
                <?php foreach ($group_data['items'] as $item_idx => $aw): ?>
                  <?php 
                    $global_idx++;
                    $has_archive = !empty($aw['archive_id']) && !empty($aw['archive_title']);
                    $study_title = $has_archive ? $aw['archive_title'] : $aw['recipient_name'];
                    
                    // Photo detection
                    $photo_url = '';
                    if (!empty($aw['photo_path']) && is_file(base_app . explode('?', $aw['photo_path'])[0])) {
                        $photo_url = base_url . htmlspecialchars($aw['photo_path']);
                    } elseif (!empty($aw['archive_banner']) && is_file(base_app . explode('?', $aw['archive_banner'])[0])) {
                        $photo_url = base_url . htmlspecialchars($aw['archive_banner']);
                    }

                    // Study archive link with security mode check
                    $study_link = ($can_view_archive || $security_mode !== '3')
                      ? base_url . '?page=view_archive&id=' . ($aw['archive_id'] ?? 0)
                      : base_url . 'login.php?redirect=' . urlencode('index.php?page=view_archive&id=' . ($aw['archive_id'] ?? 0));
                  ?>

                  <!-- Timeline Card Wrapper -->
                  <div class="relative group award-card-item" 
                       data-search-text="<?php echo strtolower(htmlspecialchars($study_title . ' ' . $aw['recipient_name'] . ' ' . ($aw['individual_awardees'] ?? '') . ' ' . $aw['award_name'] . ' ' . ($aw['course_name'] ?? '') . ' ' . ($aw['department_name'] ?? ''))) ?>">
                    
                    <!-- Distinct Milestone Node on Spine -->
                    <div class="absolute -left-[37px] sm:-left-[53px] top-6 w-8 h-8 rounded-full bg-amber-500 text-slate-950 border-2 border-white ring-4 ring-amber-100 flex items-center justify-center text-xs font-black shadow-sm z-10 transition-transform group-hover:scale-110">
                      <i class="fa fa-trophy text-[11px]"></i>
                    </div>

                    <!-- Clean Institutional Card with Refined Border and Soft Hover -->
                    <div class="bg-white rounded-2xl border border-slate-200/90 hover:border-slate-300 p-5 sm:p-6 shadow-xs hover:shadow-md transition-all">
                      
                      <div class="flex flex-col md:flex-row gap-5 items-start">
                        
                        <!-- Left Cover Thumbnail -->
                        <div class="relative w-full md:w-44 h-36 md:h-40 rounded-xl overflow-hidden bg-slate-100 border border-slate-200 flex-shrink-0 group/img">
                          <?php if (!empty($photo_url)): ?>
                            <img src="<?php echo $photo_url ?>" alt="<?php echo htmlspecialchars($study_title) ?>" 
                                 class="w-full h-full object-cover transition-transform duration-300 group-hover/img:scale-105">
                            <button type="button" onclick="openAwardLightbox('<?php echo $photo_url ?>', '<?php echo addslashes($aw['award_name']) ?>', '<?php echo addslashes($study_title) ?>', '<?php echo addslashes($aw['school_year']) ?>')" 
                                    class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover/img:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-semibold backdrop-blur-2xs">
                              <i class="fa fa-magnifying-glass-plus mr-1.5"></i> View Photo
                            </button>
                          <?php else: ?>
                            <div class="w-full h-full bg-slate-900 p-4 flex flex-col justify-between text-white">
                              <div class="flex items-center justify-between">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-400 text-slate-950 uppercase tracking-wider">
                                  Awarded
                                </span>
                                <i class="fa fa-award text-amber-400 text-sm"></i>
                              </div>
                              <div>
                                <div class="text-[11px] font-semibold text-slate-300 line-clamp-2">
                                  <?php echo htmlspecialchars($aw['course_name'] ?: 'Undergraduate') ?>
                                </div>
                                <div class="text-[10px] text-slate-500 font-mono mt-0.5">
                                  #<?php echo htmlspecialchars($aw['archive_code'] ?? 'CC-OTCAS') ?>
                                </div>
                              </div>
                            </div>
                          <?php endif; ?>
                        </div>

                        <!-- Right Content Area -->
                        <div class="flex-grow min-w-0 space-y-2.5">
                          
                          <!-- Header Meta Row: Award distinction + Metadata -->
                          <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                              <!-- Award Badge -->
                              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                <i class="fa fa-trophy text-amber-600 text-xs"></i>
                                <span><?php echo htmlspecialchars($aw['award_name']) ?></span>
                              </span>

                              <!-- Academic Year -->
                              <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-medium border border-slate-200">
                                <span>S.Y. <?php echo htmlspecialchars($aw['school_year']) ?></span>
                              </span>
                            </div>

                            <!-- Course & Dept Pill -->
                            <div class="text-xs text-slate-500 flex items-center gap-1.5 font-medium">
                              <span class="text-slate-800 font-semibold"><?php echo htmlspecialchars($aw['course_name'] ?: 'Undergraduate') ?></span>
                              <?php if (!empty($aw['department_name'])): ?>
                                <span class="text-slate-300">&bull;</span>
                                <span class="text-slate-500"><?php echo htmlspecialchars($aw['department_name']) ?></span>
                              <?php endif; ?>
                              <?php if (!empty($aw['archive_code'])): ?>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-mono text-slate-400 text-[11px]">#<?php echo htmlspecialchars($aw['archive_code']) ?></span>
                              <?php endif; ?>
                            </div>
                          </div>

                          <!-- Primary Study / Thesis / Capstone Title -->
                          <div>
                            <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug group-hover:text-brand-700 transition-colors">
                              <?php if ($has_archive): ?>
                                <a href="<?php echo $study_link ?>" class="hover:underline">
                                  <?php echo htmlspecialchars($study_title) ?>
                                </a>
                              <?php else: ?>
                                <?php echo htmlspecialchars($study_title) ?>
                              <?php endif; ?>
                            </h3>
                          </div>

                          <!-- Honorees Distinction Row (Refined Elegant Aesthetic) -->
                          <?php 
                            $indiv_list = parse_individual_awardees($aw['individual_awardees'] ?? '');
                          ?>
                          <?php if (!empty($indiv_list)): ?>
                            <div class="flex items-center gap-2 flex-wrap pt-1">
                              <span class="text-[11px] font-semibold text-slate-400 flex items-center gap-1">
                                <i class="fa fa-medal text-amber-500 text-xs"></i> Honoree(s):
                              </span>
                              <div class="flex flex-wrap items-center gap-1.5">
                                <?php foreach ($indiv_list as $indiv): ?>
                                  <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-50 text-slate-800 border border-slate-200 text-xs">
                                    <span class="font-semibold text-slate-900"><?php echo htmlspecialchars($indiv['name']) ?></span>
                                    <?php if (!empty($indiv['award'])): ?>
                                      <span class="text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded text-[11px] font-medium border border-amber-200">
                                        <?php echo htmlspecialchars($indiv['award']) ?>
                                      </span>
                                    <?php endif; ?>
                                  </div>
                                <?php endforeach; ?>
                              </div>
                            </div>
                          <?php endif; ?>

                          <!-- Award Citation / Commendation -->
                          <?php if (!empty($aw['citation'])): ?>
                            <div class="bg-slate-50 border-l-2 border-amber-500 py-2 px-3 rounded-r-lg my-1.5">
                              <p class="text-xs text-slate-600 italic">
                                "<?php echo htmlspecialchars($aw['citation']) ?>"
                              </p>
                            </div>
                          <?php endif; ?>

                          <!-- Action Button -->
                          <?php if ($has_archive): ?>
                            <div class="pt-2 flex items-center gap-2">
                              <?php if ($can_view_archive): ?>
                                <a href="<?php echo $study_link ?>" 
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-700 hover:bg-brand-800 text-white text-xs font-semibold transition-all shadow-2xs">
                                  <span>View Complete Research Study</span>
                                  <i class="fa fa-arrow-right text-[10px]"></i>
                                </a>
                              <?php elseif ($security_mode === '1'): ?>
                                <a href="<?php echo $study_link ?>" 
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-100 hover:bg-brand-700 text-slate-700 hover:text-white border border-slate-200 text-xs font-semibold transition-all">
                                  <span>View</span>
                                  <i class="fa fa-arrow-right text-[10px]"></i>
                                </a>
                              <?php elseif ($security_mode === '2'): ?>
                                <a href="<?php echo $study_link ?>" 
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-xs font-semibold transition-all">
                                  <i class="fa fa-eye-slash text-[10px]"></i>
                                  <span>Preview Research Paper</span>
                                </a>
                              <?php else: ?>
                                <a href="<?php echo $study_link ?>" 
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold transition-all">
                                  <i class="fa fa-lock text-[10px] text-amber-600"></i>
                                  <span>Log In to View Research Paper</span>
                                </a>
                              <?php endif; ?>
                            </div>
                          <?php endif; ?>

                        </div>

                      </div>

                    </div>

                  </div>
                <?php endforeach; ?>

              </div>

            </div>
          <?php endforeach; ?>

        </div>
      <?php else: ?>
        <!-- Timeline Empty State -->
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center max-w-md mx-auto shadow-sm">
          <i class="fa fa-trophy text-3xl text-slate-300 mb-3 block opacity-50"></i>
          <h3 class="text-base font-bold text-slate-800 mb-1">No Awarded Studies Found</h3>
          <p class="text-xs text-slate-500 mb-4">No thesis or capstone awards match your active criteria.</p>
          <a href="<?php echo build_filter_url(['sy' => 'all', 'dept' => 0, 'course' => 0]) ?>" 
             class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-700 hover:bg-brand-800 text-white text-xs font-bold shadow-sm">
            Reset Filters
          </a>
        </div>
      <?php endif; ?>

    <!-- ======================================================== -->
    <!-- VIEW MODE 2: UNIFORM GRID SHOWCASE CARDS -->
    <!-- ======================================================== -->
    <?php else: ?>

      <?php if (!empty($grouped_awards)): ?>
        <div class="space-y-12" id="awardsContainer">
          
          <?php foreach ($grouped_awards as $group_title => $group_data): ?>
            <div class="award-group-section" data-group-key="<?php echo htmlspecialchars($group_title) ?>">
              
              <!-- Section Header -->
              <div class="flex items-center justify-between pb-3.5 mb-6 border-b border-slate-200">
                <div class="flex items-center gap-3">
                  <?php if ($group_by === 'department'): ?>
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-brand-900 text-white shadow-xs">
                      <i class="fa fa-building-columns text-amber-300 text-xs"></i>
                      <span class="text-sm font-bold text-white"><?php echo htmlspecialchars($group_title) ?></span>
                    </div>
                    <span class="text-xs text-slate-500 font-medium hidden sm:inline">&bull; <?php echo htmlspecialchars($group_data['sub']) ?></span>
                  <?php elseif ($group_by === 'course'): ?>
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-indigo-900 text-white shadow-xs">
                      <i class="fa fa-graduation-cap text-amber-300 text-xs"></i>
                      <span class="text-sm font-bold text-white"><?php echo htmlspecialchars($group_title) ?></span>
                    </div>
                    <span class="text-xs text-slate-500 font-medium hidden sm:inline">&bull; <?php echo htmlspecialchars($group_data['sub']) ?></span>
                  <?php elseif ($group_by === 'year'): ?>
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-slate-900 text-white shadow-xs">
                      <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                      <span class="text-sm font-bold text-white"><?php echo htmlspecialchars($group_title) ?></span>
                    </div>
                  <?php else: // 'all' ?>
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-brand-900 text-white shadow-xs">
                      <i class="fa fa-trophy text-amber-300 text-xs"></i>
                      <span class="text-sm font-bold text-white">All Awarded Studies</span>
                    </div>
                  <?php endif; ?>
                </div>

                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-white text-slate-700 border border-slate-200 shadow-2xs">
                  <?php echo count($group_data['items']) ?> <?php echo count($group_data['items']) === 1 ? 'Study' : 'Studies' ?>
                </span>
              </div>

              <!-- Grid Cards with Uniform Proportions -->
              <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($group_data['items'] as $aw): ?>
                  <?php 
                    $has_archive = !empty($aw['archive_id']) && !empty($aw['archive_title']);
                    $study_title = $has_archive ? $aw['archive_title'] : $aw['recipient_name'];

                    // Photo detection
                    $photo_url = '';
                    if (!empty($aw['photo_path']) && is_file(base_app . explode('?', $aw['photo_path'])[0])) {
                        $photo_url = base_url . htmlspecialchars($aw['photo_path']);
                    } elseif (!empty($aw['archive_banner']) && is_file(base_app . explode('?', $aw['archive_banner'])[0])) {
                        $photo_url = base_url . htmlspecialchars($aw['archive_banner']);
                    }

                    $grid_study_link = ($can_view_archive || $security_mode !== '3')
                      ? base_url . '?page=view_archive&id=' . ($aw['archive_id'] ?? 0)
                      : base_url . 'login.php?redirect=' . urlencode('index.php?page=view_archive&id=' . ($aw['archive_id'] ?? 0));
                  ?>
                  
                  <div class="group bg-white rounded-2xl border border-slate-200/90 hover:border-slate-300 hover:shadow-md transition-all flex flex-col justify-between overflow-hidden award-card-item"
                       data-search-text="<?php echo strtolower(htmlspecialchars($study_title . ' ' . $aw['recipient_name'] . ' ' . ($aw['individual_awardees'] ?? '') . ' ' . $aw['award_name'] . ' ' . ($aw['course_name'] ?? '') . ' ' . ($aw['department_name'] ?? ''))) ?>">
                    
                    <div>
                      <!-- Standardized Photo Banner -->
                      <div class="relative h-44 bg-slate-900 overflow-hidden group/img">
                        <?php if (!empty($photo_url)): ?>
                          <img src="<?php echo $photo_url ?>" alt="<?php echo htmlspecialchars($study_title) ?>" 
                               class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                          
                          <!-- Zoom Trigger -->
                          <button type="button" onclick="openAwardLightbox('<?php echo $photo_url ?>', '<?php echo addslashes($aw['award_name']) ?>', '<?php echo addslashes($study_title) ?>', '<?php echo addslashes($aw['school_year']) ?>')" 
                                  class="absolute bottom-2.5 right-2.5 w-7 h-7 rounded-lg bg-black/60 hover:bg-black/80 text-white flex items-center justify-center text-xs backdrop-blur-xs transition-colors">
                            <i class="fa fa-expand"></i>
                          </button>
                        <?php else: ?>
                          <div class="w-full h-full bg-slate-900 p-4 flex flex-col justify-between text-white">
                            <div class="flex items-center justify-between">
                              <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-400 text-slate-950 uppercase tracking-wider">
                                Awarded Study
                              </span>
                              <i class="fa fa-award text-amber-400 text-sm"></i>
                            </div>
                            <div class="text-xs font-semibold text-slate-200 line-clamp-2">
                              <?php echo htmlspecialchars($aw['course_name'] ?: 'Undergraduate') ?>
                            </div>
                            <div class="text-[10px] text-slate-400 font-mono">
                              #<?php echo htmlspecialchars($aw['archive_code'] ?? 'CC-OTCAS') ?>
                            </div>
                          </div>
                        <?php endif; ?>
                      </div>

                      <div class="p-5 space-y-3">
                        <!-- Badges -->
                        <div class="flex items-center justify-between gap-2">
                          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                            <i class="fa fa-trophy text-amber-600 text-[10px]"></i>
                            <span><?php echo htmlspecialchars($aw['award_name']) ?></span>
                          </span>

                          <span class="text-[11px] font-medium text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                            S.Y. <?php echo htmlspecialchars($aw['school_year']) ?>
                          </span>
                        </div>

                        <!-- Thesis / Capstone Title -->
                        <div>
                          <h4 class="text-sm font-bold text-slate-900 group-hover:text-brand-700 transition-colors line-clamp-2 leading-snug">
                            <?php if ($has_archive): ?>
                              <a href="<?php echo $grid_study_link ?>">
                                <?php echo htmlspecialchars($study_title) ?>
                              </a>
                            <?php else: ?>
                              <?php echo htmlspecialchars($study_title) ?>
                            <?php endif; ?>
                          </h4>
                        </div>

                        <!-- Program & Department Tag -->
                        <div class="text-[11px] text-slate-500 font-medium flex items-center gap-1">
                          <i class="fa fa-graduation-cap text-[10px] text-slate-400"></i>
                          <span><?php echo htmlspecialchars($aw['course_name'] ?: 'Undergraduate') ?></span>
                        </div>

                        <!-- Honorees Distinction Row (Clean, subtle styling) -->
                        <?php 
                          $g_indiv_list = parse_individual_awardees($aw['individual_awardees'] ?? '');
                        ?>
                        <?php if (!empty($g_indiv_list)): ?>
                          <div class="pt-1 space-y-1">
                            <span class="text-[10px] font-semibold text-slate-400 flex items-center gap-1">
                              <i class="fa fa-medal text-amber-500 text-[10px]"></i> Honoree(s):
                            </span>
                            <div class="flex flex-wrap items-center gap-1">
                              <?php foreach ($g_indiv_list as $g_indiv): ?>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-50 text-slate-800 border border-slate-200 text-[11px]">
                                  <strong class="font-semibold text-slate-900"><?php echo htmlspecialchars($g_indiv['name']) ?></strong>
                                  <?php if (!empty($g_indiv['award'])): ?>
                                    <span class="text-amber-800 bg-amber-50 px-1 py-0.2 rounded text-[10px] font-medium border border-amber-200">
                                      <?php echo htmlspecialchars($g_indiv['award']) ?>
                                    </span>
                                  <?php endif; ?>
                                </span>
                              <?php endforeach; ?>
                            </div>
                          </div>
                        <?php endif; ?>

                        <!-- Citation -->
                        <?php if (!empty($aw['citation'])): ?>
                          <div class="bg-slate-50 border-l-2 border-amber-500 py-1.5 px-2.5 rounded-r-lg my-1">
                            <p class="text-xs text-slate-600 italic line-clamp-2">
                              "<?php echo htmlspecialchars($aw['citation']) ?>"
                            </p>
                          </div>
                        <?php endif; ?>
                      </div>
                    </div>

                    <!-- Footer Action Link -->
                    <div class="px-5 pb-5 pt-2 border-t border-slate-100">
                      <?php if ($has_archive): ?>
                        <?php if ($can_view_archive): ?>
                          <a href="<?php echo $grid_study_link ?>" 
                             class="w-full text-center inline-flex items-center justify-center gap-1.5 py-2.5 rounded-xl bg-brand-700 hover:bg-brand-800 text-white text-xs font-semibold transition-colors shadow-2xs">
                            <span>View Research Study</span>
                            <i class="fa fa-arrow-right text-[10px] opacity-80"></i>
                          </a>
                        <?php elseif ($security_mode === '1'): ?>
                          <a href="<?php echo $grid_study_link ?>" 
                             class="w-full text-center inline-flex items-center justify-center gap-1.5 py-2.5 rounded-xl bg-slate-100 hover:bg-brand-700 text-slate-700 hover:text-white border border-slate-200 text-xs font-semibold transition-colors">
                            <span>View</span>
                            <i class="fa fa-arrow-right text-[10px]"></i>
                          </a>
                        <?php elseif ($security_mode === '2'): ?>
                          <a href="<?php echo $grid_study_link ?>" 
                             class="w-full text-center inline-flex items-center justify-center gap-1.5 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-xs font-semibold transition-colors">
                            <i class="fa fa-eye-slash text-[10px]"></i>
                            <span>Preview Paper</span>
                          </a>
                        <?php else: ?>
                          <a href="<?php echo $grid_study_link ?>" 
                             class="w-full text-center inline-flex items-center justify-center gap-1.5 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold transition-colors">
                            <i class="fa fa-lock text-[10px] text-amber-600"></i>
                            <span>Log In to View Paper</span>
                          </a>
                        <?php endif; ?>
                      <?php endif; ?>
                    </div>

                  </div>
                <?php endforeach; ?>
              </div>

            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <!-- Grid Empty State -->
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center max-w-md mx-auto shadow-sm">
          <i class="fa fa-trophy text-3xl text-slate-300 mb-3 block opacity-50"></i>
          <h3 class="text-base font-bold text-slate-800 mb-1">No Awarded Studies Found</h3>
          <p class="text-xs text-slate-500 mb-4">No awards match your active criteria.</p>
          <a href="<?php echo build_filter_url(['sy' => 'all', 'dept' => 0, 'course' => 0]) ?>" 
             class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-700 hover:bg-brand-800 text-white text-xs font-bold shadow-sm">
            Reset Filters
          </a>
        </div>
      <?php endif; ?>

    <?php endif; ?>

  </div>

</div>

<!-- ======================================================== -->
<!-- PHOTO LIGHTBOX MODAL -->
<!-- ======================================================== -->
<div id="awardLightbox" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200" onclick="closeAwardLightbox()">
  <div class="relative bg-white rounded-3xl overflow-hidden max-w-2xl w-full shadow-2xl transform scale-95 transition-transform duration-200" onclick="event.stopPropagation()">
    
    <!-- Close button -->
    <button onclick="closeAwardLightbox()" class="absolute top-3 right-3 z-20 w-8 h-8 rounded-full bg-slate-900/60 text-white hover:bg-slate-900 flex items-center justify-center transition-colors">
      <i class="fa fa-times text-xs"></i>
    </button>

    <!-- Image Display -->
    <div class="relative max-h-[65vh] flex items-center justify-center bg-slate-100 overflow-hidden">
      <img id="lightboxImg" src="" alt="Award Photo" class="max-h-[65vh] w-auto max-w-full object-contain">
    </div>

    <!-- Details Caption -->
    <div class="p-5 bg-white border-t border-slate-200 flex items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 mb-1">
          <span id="lightboxAwardBadge" class="text-xs font-extrabold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-lg border border-amber-200"></span>
          <span id="lightboxYearBadge" class="text-xs text-slate-400 font-semibold"></span>
        </div>
        <p id="lightboxRecipient" class="text-xs text-slate-800 font-bold leading-snug"></p>
      </div>
      <button onclick="closeAwardLightbox()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition-colors">
        Close
      </button>
    </div>

  </div>
</div>

<script>
function openAwardLightbox(src, awardName, recipient, year) {
  document.getElementById('lightboxImg').src = src;
  document.getElementById('lightboxAwardBadge').textContent = awardName;
  document.getElementById('lightboxYearBadge').textContent = 'S.Y. ' + year;
  document.getElementById('lightboxRecipient').textContent = recipient;

  const m = document.getElementById('awardLightbox');
  m.classList.remove('hidden');
  setTimeout(() => {
    m.classList.remove('opacity-0');
    m.querySelector('div').classList.remove('scale-95');
  }, 10);
}

function closeAwardLightbox() {
  const m = document.getElementById('awardLightbox');
  m.classList.add('opacity-0');
  m.querySelector('div').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeAwardLightbox();
});

// Live Instant Client-Side Search for High-Performance filtering when many studies are uploaded
function filterAwardCards(query) {
  const q = query.trim().toLowerCase();
  const clearBtn = document.getElementById('clearSearchBtn');
  if (clearBtn) {
    if (q.length > 0) clearBtn.classList.remove('hidden');
    else clearBtn.classList.add('hidden');
  }

  const cards = document.querySelectorAll('.award-card-item');
  let visibleCount = 0;

  cards.forEach(card => {
    const text = card.getAttribute('data-search-text') || '';
    if (!q || text.includes(q)) {
      card.style.display = '';
      visibleCount++;
    } else {
      card.style.display = 'none';
    }
  });

  // Hide empty section headers if all items inside are hidden
  document.querySelectorAll('.award-group-section').forEach(sec => {
    const secCards = sec.querySelectorAll('.award-card-item');
    let hasVisible = false;
    secCards.forEach(c => {
      if (c.style.display !== 'none') hasVisible = true;
    });
    sec.style.display = hasVisible ? '' : 'none';
  });

  const countBadge = document.getElementById('awardCountBadge');
  if (countBadge) countBadge.textContent = visibleCount;
}

function clearLiveSearch() {
  const input = document.getElementById('liveSearchInput');
  if (input) {
    input.value = '';
    filterAwardCards('');
    input.focus();
  }
}
</script>
