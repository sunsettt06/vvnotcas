<?php
// Gather live system stats
$stat_archives = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$stat_depts = $conn->query("SELECT COUNT(*) as c FROM department_list WHERE status = 1")->fetch_assoc()['c'] ?? 0;
$stat_courses = $conn->query("SELECT COUNT(*) as c FROM course_list WHERE status = 1")->fetch_assoc()['c'] ?? 0;
$stat_reads = $conn->query("SELECT SUM(click_counter) as c FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;

// Fetch latest 6 published archives
$recent_qry = $conn->query("SELECT a.*, c.name as course_name 
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    WHERE a.status = 1 AND COALESCE(a.delete_flag, 0) = 0 
    ORDER BY a.year DESC, a.date_created DESC 
    LIMIT 6");

// Fetch active departments with course counts
$depts = $conn->query("SELECT d.*, 
    (SELECT COUNT(*) FROM course_list c WHERE c.department_id = d.id AND c.status = 1) as course_count,
    (SELECT COUNT(*) FROM archive_list a JOIN course_list c ON a.course_id = c.id WHERE c.department_id = d.id AND a.status = 1 AND COALESCE(a.delete_flag, 0) = 0) as project_count
    FROM department_list d 
    WHERE d.status = 1 
    ORDER BY d.name ASC");

// Fetch recent awards for homepage spotlight
$featured_awards = $conn->query("SELECT aw.*, c.name as course_name, a.title as archive_title, a.id as archive_id, a.banner_path as archive_banner
    FROM award_list aw
    LEFT JOIN course_list c ON aw.course_id = c.id
    LEFT JOIN archive_list a ON aw.archive_id = a.id AND COALESCE(a.delete_flag, 0) = 0
    WHERE aw.status = 1
    ORDER BY aw.school_year DESC, aw.date_created DESC
    LIMIT 3");

// Helper to parse individual awardees list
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

<!-- Hero Section -->
<section class="relative overflow-hidden bg-gradient-to-b from-white via-slate-50 to-slate-100/70 border-b border-slate-200/80 pt-16 pb-20 lg:pt-24 lg:pb-28">
  <div class="absolute inset-0 -z-10 bg-[radial-gradient(45rem_50rem_at_top,theme(colors.brand.100),theme(colors.slate.50))] opacity-50"></div>
  
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-3xl mx-auto">
      
      <!--Institutional Identity / Co-Branded Logos -->
      <!--<div class="flex flex-col items-center justify-center mb-6">
        <?php if (is_file(base_app . 'uploads/vvn.png')): ?>
          <div class="inline-flex items-center justify-center px-5 py-2 rounded-2xl bg-white/90 backdrop-blur-sm border border-slate-200/80 shadow-sm hover:shadow-md transition-shadow mb-3">
            <img src="<?php echo base_url ?>uploads/vvn.png" alt="Virtual Vault Nexus & Clarendon College" class="h-11 sm:h-12 md:h-14 w-auto object-contain">
          </div>
        <?php endif; ?>-->

        <!-- Institutional Pill Badge -->
        <!--<div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-brand-50 border border-brand-200/80 text-brand-700 text-xs font-semibold uppercase tracking-wider shadow-sm">
          <i class="fa fa-building-columns text-[11px]"></i>
          <span>Clarendon College &bull; Roxas, Oriental Mindoro</span>
        </div>
      </div>-->

      <!-- Main Headline -->
      <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 tracking-tight leading-[1.15] mb-6">
        Virtual Vault Nexus
        <span class="block text-transparent bg-clip-text bg-gradient-to-r from-brand-600 via-indigo-600 to-brand-800 text-3xl sm:text-4xl lg:text-5xl mt-2 font-black leading-tight sm:leading-snug pt-0.5 pb-3">
          Online Thesis &amp; Capstone Archiving System
        </span>
      </h1>

      <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto mb-10">
        A centralized, institutional digital repository preserving undergraduate theses, capstone projects, and scholarly research. Discover peer works, explore methodologies, and generate standardized academic citations.
      </p>

      <!-- Prominent Global Search Form -->
      <form action="<?php echo base_url ?>" method="GET" class="max-w-2xl mx-auto mb-8">
        <input type="hidden" name="page" value="projects">
        <div class="relative flex items-center shadow-lg rounded-2xl bg-white border border-slate-200 p-2 focus-within:ring-2 focus-within:ring-brand-500 focus-within:border-brand-500 transition-all">
          <div class="pl-3.5 pr-2 text-slate-400">
            <i class="fa fa-search text-base"></i>
          </div>
          <input type="text" name="q" placeholder="Search by research title, keywords, authors, or course..." 
                 class="w-full bg-transparent text-sm sm:text-base text-slate-800 placeholder-slate-400 focus:outline-none py-2 px-1">
          <button type="submit" 
                  class="px-5 sm:px-7 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs sm:text-sm shadow-md transition-all flex items-center gap-2 whitespace-nowrap">
            <span>Search</span>
            <i class="fa fa-arrow-right text-xs"></i>
          </button>
        </div>
      </form>

      <!-- Fast Action Quick Links -->
      <div class="flex flex-wrap items-center justify-center gap-3 text-xs">
        <a href="<?php echo base_url ?>?page=projects" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white text-slate-700 font-semibold border border-slate-200 hover:border-brand-300 hover:text-brand-600 transition-colors shadow-sm">
          <i class="fa fa-list-check text-slate-400"></i> Browse Catalog
        </a>
        <a href="<?php echo base_url ?>?page=keyword_mapping" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white text-slate-700 font-semibold border border-slate-200 hover:border-brand-300 hover:text-brand-600 transition-colors shadow-sm">
          <i class="fa fa-diagram-project text-brand-600"></i> Keyword Mapping
        </a>
        <?php if (empty($is_student)): ?>
          <a href="<?php echo base_url ?>student_register.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white text-slate-700 font-semibold border border-slate-200 hover:border-brand-300 hover:text-brand-600 transition-colors shadow-sm">
            <i class="fa fa-user-plus text-slate-400"></i> Student Activation
          </a>
        <?php endif; ?>
      </div>

    </div>
  </div>
</section>

<!-- System Statistics Metrics Bar -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 bg-white rounded-2xl p-6 shadow-md border border-slate-200/90 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
    
    <div class="flex items-center gap-4 px-3 py-2">
      <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-xl flex-shrink-0">
        <i class="fa fa-book-open"></i>
      </div>
      <div>
        <div class="text-2xl font-black text-slate-900"><?php echo number_format($stat_archives) ?></div>
        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Archived Works</div>
      </div>
    </div>

    <div class="flex items-center gap-4 px-3 py-2">
      <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl flex-shrink-0">
        <i class="fa fa-building-columns"></i>
      </div>
      <div>
        <div class="text-2xl font-black text-slate-900"><?php echo number_format($stat_depts) ?></div>
        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Academic Divisions</div>
      </div>
    </div>

    <div class="flex items-center gap-4 px-3 py-2">
      <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl flex-shrink-0">
        <i class="fa fa-graduation-cap"></i>
      </div>
      <div>
        <div class="text-2xl font-black text-slate-900"><?php echo number_format($stat_courses) ?></div>
        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Degree Programs</div>
      </div>
    </div>

    <div class="flex items-center gap-4 px-3 py-2">
      <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl flex-shrink-0">
        <i class="fa fa-chart-line"></i>
      </div>
      <div>
        <div class="text-2xl font-black text-slate-900"><?php echo number_format($stat_reads) ?></div>
        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Reader Consultations</div>
      </div>
    </div>

  </div>
</section>

<?php if ($featured_awards && $featured_awards->num_rows > 0): ?>
<!-- Hall of Fame Spotlight Section -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-16">
  <div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-2xs">

    <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8 gap-4 pb-4 border-b border-slate-100">
      <div>
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-bold uppercase tracking-wider mb-2">
          <i class="fa fa-award text-amber-500"></i>
          <span>Academic Distinctions</span>
        </div>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Hall of Fame: Recent Honorees</h2>
        <p class="text-slate-500 text-xs sm:text-sm mt-1 max-w-xl">
          Highlighting standout capstone systems, theses, and individual research achievements.
        </p>
      </div>
      <a href="<?php echo base_url ?>?page=awards" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition-colors whitespace-nowrap">
        <span>View Full Hall of Fame</span>
        <i class="fa fa-arrow-right text-[10px] opacity-70"></i>
      </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <?php while ($f_aw = $featured_awards->fetch_assoc()): ?>
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs hover:border-slate-300 hover:shadow-md transition-all flex flex-col justify-between group">
          <div>
            <div class="flex items-center justify-between gap-2 mb-3">
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                <i class="fa fa-trophy text-amber-600 text-[10px]"></i>
                <span><?php echo htmlspecialchars($f_aw['award_name']) ?></span>
              </span>
              <span class="text-[11px] font-medium text-slate-500 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                S.Y. <?php echo htmlspecialchars($f_aw['school_year']) ?>
              </span>
            </div>

            <?php 
              $f_photo = '';
              if (!empty($f_aw['photo_path']) && is_file(base_app . explode('?', $f_aw['photo_path'])[0])) {
                $f_photo = base_url . htmlspecialchars($f_aw['photo_path']);
              } elseif (!empty($f_aw['archive_banner']) && is_file(base_app . explode('?', $f_aw['archive_banner'])[0])) {
                $f_photo = base_url . htmlspecialchars($f_aw['archive_banner']);
              }
            ?>
            <?php if (!empty($f_photo)): ?>
              <div class="h-32 rounded-xl overflow-hidden mb-3 bg-slate-900 border border-slate-100">
                <img src="<?php echo $f_photo ?>" alt="Honoree" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
              </div>
            <?php endif; ?>

            <h3 class="text-sm font-bold text-slate-900 group-hover:text-brand-700 transition-colors line-clamp-2 leading-snug mb-1.5">
              <?php if (!empty($f_aw['archive_title'])): ?>
                <?php echo htmlspecialchars($f_aw['archive_title']) ?>
              <?php else: ?>
                <?php echo htmlspecialchars($f_aw['recipient_name']) ?>
              <?php endif; ?>
            </h3>

            <div class="text-[11px] font-medium text-slate-500 mb-3 flex items-center gap-1">
              <i class="fa fa-graduation-cap text-[10px] text-slate-400"></i>
              <span><?php echo htmlspecialchars($f_aw['course_name'] ?: 'Undergraduate') ?></span>
            </div>

            <?php 
              $f_indiv_list = parse_individual_awardees($f_aw['individual_awardees'] ?? '');
            ?>
            <?php if (!empty($f_indiv_list)): ?>
              <div class="mb-3 space-y-1">
                <span class="text-[10px] font-semibold text-slate-400 flex items-center gap-1">
                  <i class="fa fa-medal text-amber-500 text-[10px]"></i> Honoree(s):
                </span>
                <div class="flex flex-wrap items-center gap-1">
                  <?php foreach ($f_indiv_list as $f_indiv): ?>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-50 text-slate-800 border border-slate-200 text-[11px]">
                      <strong class="font-semibold text-slate-900"><?php echo htmlspecialchars($f_indiv['name']) ?></strong>
                      <?php if (!empty($f_indiv['award'])): ?>
                        <span class="text-amber-800 bg-amber-50 px-1 py-0.2 rounded text-[10px] font-medium border border-amber-200">
                          <?php echo htmlspecialchars($f_indiv['award']) ?>
                        </span>
                      <?php endif; ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

          </div>

          <?php if (!empty($f_aw['archive_id'])): ?>
            <?php 
              $aw_study_link = ($can_view_archive || $security_mode !== '3') 
                ? base_url . '?page=view_archive&id=' . $f_aw['archive_id'] 
                : base_url . 'login.php?redirect=' . urlencode('index.php?page=view_archive&id=' . $f_aw['archive_id']);
            ?>
            <a href="<?php echo $aw_study_link ?>" 
               class="mt-2 text-center text-xs font-semibold py-2 rounded-xl transition-colors flex items-center justify-center gap-1.5 <?php echo ($security_mode === '3' && !$can_view_archive) ? 'text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 font-bold' : 'text-slate-700 hover:text-slate-900 bg-slate-50 hover:bg-slate-100 border border-slate-200/80' ?>">
              <?php if ($security_mode === '3' && !$can_view_archive): ?>
                <i class="fa fa-lock text-[10px] text-amber-600"></i>
                <span>Log In to View Paper</span>
              <?php elseif ($security_mode === '2' && !$can_view_archive): ?>
                <span>Preview Paper &rarr;</span>
              <?php elseif ($security_mode === '1' && !$can_view_archive): ?>
                <span>View Paper &rarr;</span>
              <?php else: ?>
                <span>View Research Paper</span>
                <i class="fa fa-arrow-right text-[9px] opacity-60"></i>
              <?php endif; ?>
            </a>
          <?php else: ?>
            <a href="<?php echo base_url ?>?page=awards&sy=<?php echo urlencode($f_aw['school_year']) ?>" 
               class="mt-2 text-center text-xs font-semibold text-slate-700 hover:text-slate-900 bg-slate-50 hover:bg-slate-100 border border-slate-200/80 py-2 rounded-xl transition-colors flex items-center justify-center gap-1.5">
              <span>View Distinction Details</span>
              <i class="fa fa-arrow-right text-[9px] opacity-60"></i>
            </a>
          <?php endif; ?>
        </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Featured / Recent Submissions Section -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
  <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10 gap-4">
    <div>
      <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Curated Repository</span>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Recently Published Researches</h2>
      <p class="text-slate-500 text-sm mt-1">Browse approved capstone projects and research manuscripts across programs.</p>
    </div>
    <a href="<?php echo base_url ?>?page=projects" class="inline-flex items-center gap-2 text-xs font-bold text-brand-600 hover:text-brand-800 transition-colors">
      <span>View Complete Catalog</span>
      <i class="fa fa-arrow-right text-[10px]"></i>
    </a>
  </div>

  <?php if ($recent_qry && $recent_qry->num_rows > 0): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php while ($row = $recent_qry->fetch_assoc()): ?>
        <article class="flex flex-col bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-200 group">
          
          <!-- Banner Image or Stylized Academic Header -->
          <div class="relative h-44 bg-slate-900 overflow-hidden">
            <?php if (!empty($row['banner_path']) && is_file(base_app . explode('?', $row['banner_path'])[0])): ?>
              <img src="<?php echo base_url . htmlspecialchars($row['banner_path']) ?>" alt="Cover" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            <?php else: ?>
              <div class="w-full h-full bg-gradient-to-tr from-slate-900 via-brand-950 to-indigo-900 flex items-center justify-center p-6 text-center">
                <i class="fa fa-scroll text-brand-400/40 text-5xl"></i>
              </div>
            <?php endif; ?>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/90 via-slate-900/30 to-transparent"></div>
            
            <!-- Code Badge & Year -->
            <div class="absolute top-3 left-3 flex items-center gap-2">
              <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-white/95 text-slate-900 shadow-sm backdrop-blur-sm">
                <?php echo htmlspecialchars($row['archive_code']) ?>
              </span>
              <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-brand-500 text-white shadow-sm">
                <?php echo htmlspecialchars($row['year']) ?>
              </span>
            </div>

            <!-- Program Tag -->
            <div class="absolute bottom-3 left-3 right-3">
              <span class="text-[11px] font-bold text-brand-200 uppercase tracking-wider drop-shadow-sm">
                <?php echo htmlspecialchars($row['course_name'] ?: 'Undergraduate') ?>
              </span>
            </div>
          </div>

          <!-- Card Content -->
          <div class="flex-grow p-5 flex flex-col justify-between">
            <div>
              <?php 
                $card_study_link = ($can_view_archive || $security_mode !== '3')
                  ? base_url . '?page=view_archive&id=' . $row['id']
                  : base_url . 'login.php?redirect=' . urlencode('index.php?page=view_archive&id=' . $row['id']);
              ?>
              <h3 class="text-base font-bold text-slate-900 group-hover:text-brand-600 transition-colors line-clamp-2 leading-snug mb-2.5">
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

              <!-- Abstract Snippet -->
              <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed mb-4">
                <?php echo strip_tags(html_entity_decode($row['abstract'])) ?>
              </p>
            </div>

            <!-- Card Footer: Keywords & Action Button -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3 text-xs">
              <div class="flex items-center gap-1.5 text-slate-400 text-[11px]">
                <i class="fa fa-eye"></i>
                <span><?php echo number_format($row['click_counter'] ?? 0) ?> views</span>
              </div>
              <?php if ($can_view_archive): ?>
                <a href="<?php echo $card_study_link ?>" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-brand-600 hover:text-white font-semibold transition-all">
                  <span>View Work</span>
                  <i class="fa fa-chevron-right text-[9px]"></i>
                </a>
              <?php elseif ($security_mode === '1'): ?>
                <a href="<?php echo $card_study_link ?>" 
                   title="Open study details"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-50 text-brand-700 hover:bg-brand-600 hover:text-white font-bold transition-all border border-brand-200/80 shadow-2xs">
                  <span>View</span>
                  <i class="fa fa-arrow-right text-[9px]"></i>
                </a>
              <?php elseif ($security_mode === '2'): ?>
                <a href="<?php echo $card_study_link ?>" 
                   title="Preview blurred study and manuscript"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white font-bold transition-all border border-indigo-200/80 shadow-2xs">
                  <i class="fa fa-eye-slash text-[10px]"></i>
                  <span>Preview Study</span>
                </a>
              <?php else: ?>
                <a href="<?php echo $card_study_link ?>" 
                   title="Clarendon student sign-in required to view this research study"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200/80 hover:bg-amber-100 font-bold transition-all shadow-2xs">
                  <i class="fa fa-lock text-[10px] text-amber-600"></i>
                  <span>Log In to View</span>
                </a>
              <?php endif; ?>
            </div>

          </div>
        </article>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-500">
      <i class="fa fa-folder-open text-3xl mb-3 text-slate-300"></i>
      <p class="text-sm">No research projects published yet. Check back soon!</p>
    </div>
  <?php endif; ?>
</section>

<!-- Browse by Academic Department -->
<section class="bg-white border-y border-slate-200/80 py-16 sm:py-20">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-2xl mx-auto mb-12">
      <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Institutional Disciplines</span>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Browse by Academic Department</h2>
      <p class="text-slate-500 text-sm mt-2">Explore multidisciplinary capstones, empirical theses, and projects categorized by college department.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <?php if ($depts && $depts->num_rows > 0): ?>
        <?php while ($d = $depts->fetch_assoc()): ?>
          <a href="<?php echo base_url ?>?page=projects_per_department&id=<?php echo $d['id'] ?>" 
             class="p-6 rounded-2xl border border-slate-200/90 bg-slate-50/50 hover:bg-white hover:border-brand-300 hover:shadow-lg transition-all duration-200 group flex flex-col justify-between">
            <div>
              <div class="w-12 h-12 rounded-xl bg-brand-100 text-brand-700 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                <i class="fa fa-graduation-cap"></i>
              </div>
              <h3 class="font-bold text-slate-900 group-hover:text-brand-600 transition-colors text-base mb-2">
                <?php echo htmlspecialchars($d['name']) ?>
              </h3>
              <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed mb-4">
                <?php echo htmlspecialchars($d['description']) ?>
              </p>
            </div>
            <div class="pt-4 border-t border-slate-200/60 flex items-center justify-between text-xs font-semibold text-slate-600">
              <span><?php echo number_format($d['project_count']) ?> Published Works</span>
              <i class="fa fa-arrow-right text-brand-600 group-hover:translate-x-1 transition-transform"></i>
            </div>
          </a>
        <?php endwhile; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Institutional Standards & Features -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
    
    <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm flex flex-col justify-between">
      <div>
        <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg mb-4">
          <i class="fa fa-diagram-project"></i>
        </div>
        <h3 class="text-base font-bold text-slate-900 mb-2">Keyword Concept Mapping</h3>
        <p class="text-xs text-slate-600 leading-relaxed mb-4">
          Interactive knowledge network mapping research keywords, methodologies, degree programs, and interconnected student capstones.
        </p>
      </div>
      <a href="<?php echo base_url ?>?page=keyword_mapping" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-800">
        <span>Open Knowledge Map</span>
        <i class="fa fa-arrow-right text-[10px]"></i>
      </a>
    </div>

    <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
      <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-lg mb-4">
        <i class="fa fa-quote-left"></i>
      </div>
      <h3 class="text-base font-bold text-slate-900 mb-2">Standardized Citations</h3>
      <p class="text-xs text-slate-600 leading-relaxed">
        Generate and copy academic citations instantly in APA 7th, MLA 9th, Chicago, and IEEE formats with automated author parsing and live consultation counters.
      </p>
    </div>

    <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
      <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg mb-4">
        <i class="fa fa-clock-rotate-left"></i>
      </div>
      <h3 class="text-base font-bold text-slate-900 mb-2">5-Year Archival Life Cycle</h3>
      <p class="text-xs text-slate-600 leading-relaxed">
        Automated database lifecycle management transitions research works active past five years into Clarendon College's historical archives repository.
      </p>
    </div>

    <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
      <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg mb-4">
        <i class="fa fa-user-shield"></i>
      </div>
      <h3 class="text-base font-bold text-slate-900 mb-2">Strict Institutional RBAC</h3>
      <p class="text-xs text-slate-600 leading-relaxed">
        Administrator-provisioned adviser accounts, 5-point student registrar verification, and 24-hour review grace periods ensure highest integrity.
      </p>
    </div>

  </div>
</section>
