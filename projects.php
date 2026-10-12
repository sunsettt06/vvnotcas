<?php
$limit = 9;
$page_num = isset($_GET['p']) && is_numeric($_GET['p']) && $_GET['p'] > 0 ? intval($_GET['p']) : 1;
$offset = ($page_num - 1) * $limit;

$filter_sql = "";
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$course_filter = isset($_GET['course_id']) && is_numeric($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$dept_filter = isset($_GET['department_id']) && is_numeric($_GET['department_id']) ? intval($_GET['department_id']) : 0;
$year_filter = isset($_GET['year']) && is_numeric($_GET['year']) ? intval($_GET['year']) : 0;
$keyword_filter = isset($_GET['kw']) ? trim($_GET['kw']) : '';

if (!empty($course_filter)) {
    $filter_sql .= " AND a.course_id = '{$course_filter}'";
}
if (!empty($dept_filter)) {
    $filter_sql .= " AND c.department_id = '{$dept_filter}'";
}
if (!empty($year_filter)) {
    $filter_sql .= " AND a.year = '{$year_filter}'";
}
if (!empty($keyword_filter)) {
    $clean_kw = $conn->real_escape_string($keyword_filter);
    $filter_sql .= " AND a.keywords LIKE '%{$clean_kw}%'";
}
if (!empty($search_query)) {
    $s = $conn->real_escape_string($search_query);
    $filter_sql .= " AND (
        a.archive_code LIKE '%{$s}%' OR 
        a.year LIKE '%{$s}%' OR 
        a.title LIKE '%{$s}%' OR 
        a.abstract LIKE '%{$s}%' OR 
        a.members LIKE '%{$s}%' OR 
        a.keywords LIKE '%{$s}%' OR 
        c.name LIKE '%{$s}%' OR
        c.description LIKE '%{$s}%'
    )";
}

// Order by
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$order_by = "a.year DESC, a.date_created DESC";
if ($sort === 'oldest') {
    $order_by = "a.year ASC, a.date_created ASC";
} elseif ($sort === 'title') {
    $order_by = "a.title ASC";
} elseif ($sort === 'views') {
    $order_by = "a.click_counter DESC, a.year DESC";
}

// Get total count
$total_count_qry = $conn->query("SELECT COUNT(*) as total 
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    WHERE a.status = 1 AND COALESCE(a.delete_flag, 0) = 0 {$filter_sql}");
$total_rows = $total_count_qry->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total_rows / $limit);

// Fetch data
$projects = $conn->query("SELECT a.*, c.name AS course_name, c.department_id, d.name AS department_name,
    (SELECT award_name FROM award_list aw WHERE aw.archive_id = a.id AND aw.status = 1 LIMIT 1) AS award_name,
    (SELECT school_year FROM award_list aw WHERE aw.archive_id = a.id AND aw.status = 1 LIMIT 1) AS award_sy
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    LEFT JOIN department_list d ON c.department_id = d.id 
    WHERE a.status = 1 AND COALESCE(a.delete_flag, 0) = 0 {$filter_sql} 
    ORDER BY {$order_by} 
    LIMIT {$limit} OFFSET {$offset}");

// Fetch all courses and departments for sidebar filters
$all_courses = $conn->query("SELECT * FROM course_list WHERE status = 1 ORDER BY name ASC");
$all_depts = $conn->query("SELECT * FROM department_list WHERE status = 1 ORDER BY name ASC");
$all_years = $conn->query("SELECT DISTINCT year FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0 ORDER BY year DESC");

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
?>

<div class="bg-slate-100/60 border-b border-slate-200 py-8">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1">
          <a href="<?php echo base_url ?>" class="hover:text-brand-600">Home</a>
          <i class="fa fa-chevron-right text-[9px] opacity-60"></i>
          <span class="text-slate-800 font-semibold">Academic Repository</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Browse Academic Works</h1>
      </div>
      
      <!-- Quick Status Counter & Keyword Mapping Action -->
      <div class="flex items-center gap-2">
        <a href="<?php echo base_url ?>?page=keyword_mapping<?php echo !empty($keyword_filter) ? '&kw='.urlencode($keyword_filter) : (!empty($search_query) ? '&kw='.urlencode($search_query) : '') ?>" 
           class="text-xs font-semibold text-brand-700 bg-brand-50 hover:bg-brand-100 px-3.5 py-2 rounded-xl border border-brand-200/80 shadow-2xs flex items-center gap-1.5 transition-colors">
          <i class="fa fa-diagram-project text-brand-600"></i>
          <span>Keyword Map View</span>
        </a>
        <div class="text-xs text-slate-500 bg-white px-4 py-2 rounded-xl border border-slate-200 shadow-sm flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
          <span>Showing <strong><?php echo number_format($total_rows) ?></strong> peer-reviewed works</span>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
  <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
    
    <!-- Left Sidebar: Filters -->
    <aside class="lg:col-span-1 space-y-6">
      <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm sticky top-28">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
            <i class="fa fa-sliders text-brand-600"></i> Filters
          </h2>
          <?php if (!empty($search_query) || !empty($course_filter) || !empty($dept_filter) || !empty($year_filter) || !empty($keyword_filter)): ?>
            <a href="<?php echo base_url ?>?page=projects" class="text-xs font-semibold text-rose-600 hover:underline">
              Reset All
            </a>
          <?php endif; ?>
        </div>

        <form method="GET" action="" class="space-y-5">
          <input type="hidden" name="page" value="projects">

          <!-- Search Keyword -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Search Term</label>
            <div class="relative">
              <input type="text" name="q" value="<?php echo htmlspecialchars($search_query) ?>" 
                     placeholder="Title, abstract, author..." 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500 focus:outline-none transition-all">
              <?php if (!empty($search_query)): ?>
                <a href="<?php echo base_url ?>?page=projects" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs">
                  <i class="fa fa-times"></i>
                </a>
              <?php endif; ?>
            </div>
          </div>

          <!-- Department Filter -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Department</label>
            <select name="department_id" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
              <option value="">All Departments</option>
              <?php while ($d = $all_depts->fetch_assoc()): ?>
                <option value="<?php echo $d['id'] ?>" <?php echo $dept_filter == $d['id'] ? 'selected' : '' ?>>
                  <?php echo htmlspecialchars($d['name']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <!-- Course / Program Filter -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Degree Program</label>
            <select name="course_id" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
              <option value="">All Programs</option>
              <?php while ($c = $all_courses->fetch_assoc()): ?>
                <option value="<?php echo $c['id'] ?>" <?php echo $course_filter == $c['id'] ? 'selected' : '' ?>>
                  <?php echo htmlspecialchars($c['name']) ?> - <?php echo htmlspecialchars($c['description']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <!-- Publication Year -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Publication Year</label>
            <select name="year" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
              <option value="">All Years</option>
              <?php while ($y = $all_years->fetch_assoc()): ?>
                <option value="<?php echo $y['year'] ?>" <?php echo $year_filter == $y['year'] ? 'selected' : '' ?>>
                  Class of <?php echo $y['year'] ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <!-- Keyword Filter if set -->
          <?php if (!empty($keyword_filter)): ?>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Keyword Tag</label>
              <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-brand-50 border border-brand-200 text-brand-700 text-xs">
                <span>Tag: <strong><?php echo htmlspecialchars($keyword_filter) ?></strong></span>
                <input type="hidden" name="kw" value="<?php echo htmlspecialchars($keyword_filter) ?>">
                <a href="<?php echo base_url ?>?page=projects" class="text-brand-500 hover:text-brand-800"><i class="fa fa-times"></i></a>
              </div>
            </div>
          <?php endif; ?>

          <!-- Apply Filter Button -->
          <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition-colors shadow-sm">
            Apply Filters
          </button>
        </form>
      </div>
    </aside>

    <!-- Right Content Area: Results -->
    <main class="lg:col-span-3 space-y-6">
      
      <?php if (!$can_view_archive): ?>
        <div class="p-4 rounded-2xl bg-amber-50/90 border border-amber-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs shadow-2xs">
          <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center font-bold flex-shrink-0">
              <i class="fa fa-shield-halved"></i>
            </div>
            <div>
              <span class="font-bold text-amber-950 block">Institutional Access Restricted</span>
              <span class="text-amber-800/90 font-normal">Full research studies and digital manuscripts are restricted to verified Clarendon College students and faculty.</span>
            </div>
          </div>
          <a href="<?php echo base_url ?>login.php" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold whitespace-nowrap self-start sm:self-auto transition-colors shadow-2xs flex items-center gap-1.5">
            <i class="fa fa-user-graduate text-xs"></i>
            <span>Sign In to Unlock</span>
          </a>
        </div>
      <?php endif; ?>

      <!-- Top Bar: Sort and Active Pills -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 rounded-2xl border border-slate-200">
        <div class="text-xs text-slate-600">
          Showing <strong><?php echo min($total_rows, $offset + 1) ?>-<?php echo min($total_rows, $offset + $limit) ?></strong> of <strong><?php echo $total_rows ?></strong> researches
        </div>

        <!-- Sort Selector -->
        <div class="flex items-center gap-2">
          <span class="text-xs text-slate-500 font-medium">Sort by:</span>
          <form method="GET" action="" id="sortForm" class="w-40 sm:w-44">
            <input type="hidden" name="page" value="projects">
            <?php if (!empty($search_query)): ?><input type="hidden" name="q" value="<?php echo htmlspecialchars($search_query) ?>"><?php endif; ?>
            <?php if (!empty($course_filter)): ?><input type="hidden" name="course_id" value="<?php echo $course_filter ?>"><?php endif; ?>
            <?php if (!empty($dept_filter)): ?><input type="hidden" name="department_id" value="<?php echo $dept_filter ?>"><?php endif; ?>
            <?php if (!empty($year_filter)): ?><input type="hidden" name="year" value="<?php echo $year_filter ?>"><?php endif; ?>
            <select name="sort" onchange="document.getElementById('sortForm').submit()" class="select2-sm text-xs font-semibold rounded-xl border border-slate-200 bg-slate-50 py-1.5 px-3 focus:outline-none w-full">
              <option value="newest" <?php echo $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
              <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
              <option value="title" <?php echo $sort === 'title' ? 'selected' : '' ?>>Title (A-Z)</option>
              <option value="views" <?php echo $sort === 'views' ? 'selected' : '' ?>>Most Consulted</option>
            </select>
          </form>
        </div>
      </div>

      <!-- Researches Grid -->
      <?php if ($projects && $projects->num_rows > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <?php while ($row = $projects->fetch_assoc()): ?>
            <article class="flex flex-col bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-200 group">
              
              <!-- Card Header Banner -->
              <div class="relative h-40 bg-slate-900 overflow-hidden">
                <?php if (!empty($row['banner_path']) && is_file(base_app . explode('?', $row['banner_path'])[0])): ?>
                  <img src="<?php echo base_url . htmlspecialchars($row['banner_path']) ?>" alt="Cover" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                <?php else: ?>
                  <div class="w-full h-full bg-gradient-to-tr from-slate-900 via-brand-950 to-indigo-900 flex items-center justify-center p-6 text-center">
                    <i class="fa fa-scroll text-brand-400/40 text-4xl"></i>
                  </div>
                <?php endif; ?>
                <div class="absolute inset-0 bg-gradient-to-t from-slate-900/90 via-slate-900/40 to-transparent"></div>

                <!-- Badges -->
                <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-1.5">
                  <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-900 shadow-sm">
                      <?php echo htmlspecialchars($row['archive_code']) ?>
                    </span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-brand-500 text-white shadow-sm">
                      <?php echo htmlspecialchars($row['year']) ?>
                    </span>
                  </div>
                  <?php if (!empty($row['award_name'])): ?>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-400 text-slate-950 shadow-sm flex items-center gap-1">
                      <i class="fa fa-trophy text-[9px]"></i> <?php echo htmlspecialchars($row['award_name']) ?>
                    </span>
                  <?php endif; ?>
                </div>

                <div class="absolute bottom-2.5 left-3 right-3">
                  <span class="text-[11px] font-bold text-brand-200 uppercase tracking-wider">
                    <?php echo htmlspecialchars($row['course_name'] ?: 'Undergraduate') ?>
                  </span>
                </div>
              </div>

              <!-- Card Body -->
              <div class="p-5 flex-grow flex flex-col justify-between">
                <div>
                  <?php 
                    $card_study_link = ($can_view_archive || $security_mode !== '3')
                      ? base_url . '?page=view_archive&id=' . $row['id']
                      : base_url . 'login.php?redirect=' . urlencode('index.php?page=view_archive&id=' . $row['id']);
                  ?>
                  <h3 class="text-sm font-bold text-slate-900 group-hover:text-brand-600 transition-colors line-clamp-2 leading-snug mb-2">
                    <a href="<?php echo $card_study_link ?>">
                      <?php echo htmlspecialchars($row['title']) ?>
                    </a>
                  </h3>

                  <!-- Authors -->
                  <div class="flex items-center gap-2 text-xs text-slate-500 mb-3">
                    <i class="fa fa-users text-slate-400 text-[11px]"></i>
                    <span class="truncate font-medium">
                      <?php echo htmlspecialchars(html_entity_decode($row['members'])) ?: 'Student Researchers' ?>
                    </span>
                  </div>

                  <!-- Abstract Preview -->
                  <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed mb-3">
                    <?php echo strip_tags(html_entity_decode($row['abstract'])) ?>
                  </p>

                  <!-- Keywords Pill Tags -->
                  <?php if (!empty($row['keywords'])): ?>
                    <div class="flex flex-wrap gap-1 mb-3">
                      <?php 
                      $kw_items = explode(',', html_entity_decode($row['keywords']));
                      foreach (array_slice($kw_items, 0, 3) as $k):
                        $k_clean = trim($k);
                        if (!empty($k_clean)):
                      ?>
                        <a href="<?php echo base_url ?>?page=projects&kw=<?php echo urlencode($k_clean) ?>" 
                           class="inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-600 hover:bg-brand-50 hover:text-brand-700 transition-colors">
                          #<?php echo htmlspecialchars($k_clean) ?>
                        </a>
                      <?php 
                        endif;
                      endforeach; 
                      ?>
                    </div>
                  <?php endif; ?>
                </div>

                <!-- Footer Meta -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                  <div class="flex items-center gap-3 text-slate-400 text-[11px]">
                    <span title="Consultation views"><i class="fa fa-eye text-slate-300 mr-1"></i><?php echo number_format($row['click_counter'] ?? 0) ?></span>
                    <span title="Citations copied"><i class="fa fa-quote-right text-slate-300 mr-1"></i><?php echo number_format($row['copy_click_counter'] ?? 0) ?></span>
                  </div>
                  <?php if ($can_view_archive): ?>
                    <a href="<?php echo $card_study_link ?>" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 text-white hover:bg-brand-600 font-semibold text-xs transition-colors shadow-2xs">
                      <span>View</span>
                      <i class="fa fa-arrow-right text-[9px]"></i>
                    </a>
                  <?php elseif ($security_mode === '1'): ?>
                    <a href="<?php echo $card_study_link ?>" 
                       title="Open study details"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-50 text-brand-700 hover:bg-brand-600 hover:text-white font-bold text-xs transition-colors border border-brand-200/80 shadow-2xs">
                      <span>View</span>
                      <i class="fa fa-arrow-right text-[9px]"></i>
                    </a>
                  <?php elseif ($security_mode === '2'): ?>
                    <a href="<?php echo $card_study_link ?>" 
                       title="Preview blurred study and manuscript"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white font-bold text-xs transition-colors border border-indigo-200/80 shadow-2xs">
                      <i class="fa fa-eye-slash text-[10px]"></i>
                      <span>Preview Study</span>
                    </a>
                  <?php else: ?>
                    <a href="<?php echo $card_study_link ?>" 
                       title="Clarendon student sign-in required to view this study"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 text-amber-900 border border-amber-200/90 hover:bg-amber-100 font-bold text-xs transition-colors shadow-2xs">
                      <i class="fa fa-lock text-[10px] text-amber-600"></i>
                      <span>Log In to View</span>
                    </a>
                  <?php endif; ?>
                </div>

              </div>
            </article>
          <?php endwhile; ?>
        </div>

        <!-- Pagination Controls -->
        <?php if ($total_pages > 1): ?>
          <nav class="flex items-center justify-center gap-2 pt-8">
            <?php if ($page_num > 1): ?>
              <a href="<?php echo base_url ?>?page=projects&p=<?php echo $page_num - 1 ?>&q=<?php echo urlencode($search_query) ?>&course_id=<?php echo $course_filter ?>&department_id=<?php echo $dept_filter ?>&year=<?php echo $year_filter ?>&sort=<?php echo $sort ?>" 
                 class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold shadow-sm transition-colors">
                &larr; Previous
              </a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
              <?php if ($i == 1 || $i == $total_pages || ($i >= $page_num - 2 && $i <= $page_num + 2)): ?>
                <a href="<?php echo base_url ?>?page=projects&p=<?php echo $i ?>&q=<?php echo urlencode($search_query) ?>&course_id=<?php echo $course_filter ?>&department_id=<?php echo $dept_filter ?>&year=<?php echo $year_filter ?>&sort=<?php echo $sort ?>" 
                   class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition-colors <?php echo $i == $page_num ? 'bg-brand-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' ?>">
                  <?php echo $i ?>
                </a>
              <?php elseif ($i == $page_num - 3 || $i == $page_num + 3): ?>
                <span class="px-2 text-slate-400 text-xs font-bold">...</span>
              <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page_num < $total_pages): ?>
              <a href="<?php echo base_url ?>?page=projects&p=<?php echo $page_num + 1 ?>&q=<?php echo urlencode($search_query) ?>&course_id=<?php echo $course_filter ?>&department_id=<?php echo $dept_filter ?>&year=<?php echo $year_filter ?>&sort=<?php echo $sort ?>" 
                 class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold shadow-sm transition-colors">
                Next &rarr;
              </a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>

      <?php else: ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
          <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 text-2xl mx-auto mb-4">
            <i class="fa fa-folder-open"></i>
          </div>
          <h3 class="text-lg font-bold text-slate-900 mb-1">No Academic Works Found</h3>
          <p class="text-xs text-slate-500 max-w-sm mx-auto mb-6">
            We couldn't find any published research papers matching your current search parameters.
          </p>
          <a href="<?php echo base_url ?>?page=projects" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition-colors">
            Clear Filters & Search
          </a>
        </div>
      <?php endif; ?>

    </main>
  </div>
</div>
