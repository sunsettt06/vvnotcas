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

$dept_id = isset($_GET['id']) && is_numeric($_GET['id']) ? intval($_GET['id']) : 0;

if ($dept_id > 0) {
    // Show specific department projects
    $dept = $conn->query("SELECT * FROM department_list WHERE id = '{$dept_id}' AND status = 1")->fetch_assoc();
    if (!$dept) {
        echo "<div class='max-w-4xl mx-auto py-16 text-center text-slate-500'>Department not found.</div>";
        return;
    }

    $courses_qry = $conn->query("SELECT * FROM course_list WHERE department_id = '{$dept_id}' AND status = 1 ORDER BY name ASC");
    $projects_qry = $conn->query("SELECT a.*, c.name as course_name 
        FROM archive_list a 
        JOIN course_list c ON a.course_id = c.id 
        WHERE c.department_id = '{$dept_id}' AND a.status = 1 AND COALESCE(a.delete_flag, 0) = 0 
        ORDER BY a.year DESC, a.date_created DESC");
?>

<div class="bg-slate-100/70 border-b border-slate-200 py-8">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <nav class="flex items-center gap-2 text-xs text-slate-500 mb-2">
      <a href="<?php echo base_url ?>" class="hover:text-brand-600">Home</a>
      <i class="fa fa-chevron-right text-[8px] opacity-60"></i>
      <a href="<?php echo base_url ?>?page=projects_per_department" class="hover:text-brand-600">Departments</a>
      <i class="fa fa-chevron-right text-[8px] opacity-60"></i>
      <span class="text-slate-800 font-semibold"><?php echo htmlspecialchars($dept['name']) ?></span>
    </nav>
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight"><?php echo htmlspecialchars($dept['name']) ?></h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1"><?php echo htmlspecialchars($dept['description']) ?></p>
      </div>
      <a href="<?php echo base_url ?>?page=projects_per_department" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm transition-colors">
        <i class="fa fa-arrow-left text-[10px]"></i> All Departments
      </a>
    </div>
  </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
  <!-- Degree Programs in this Department -->
  <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Academic Programs Under This Division</h3>
    <div class="flex flex-wrap gap-2">
      <?php while ($c = $courses_qry->fetch_assoc()): ?>
        <a href="<?php echo base_url ?>?page=projects_per_course&id=<?php echo $c['id'] ?>" 
           class="px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-brand-50 border border-slate-200 text-xs font-semibold text-slate-700 hover:text-brand-700 transition-colors">
          <strong class="text-slate-900"><?php echo htmlspecialchars($c['name']) ?></strong> &mdash; <?php echo htmlspecialchars($c['description']) ?>
        </a>
      <?php endwhile; ?>
    </div>
  </div>

  <!-- Researches in this Department -->
  <div>
    <h2 class="text-xl font-bold text-slate-900 mb-6">Published Research Archives (<?php echo $projects_qry->num_rows ?>)</h2>
    <?php if ($projects_qry && $projects_qry->num_rows > 0): ?>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php while ($row = $projects_qry->fetch_assoc()): ?>
          <article class="flex flex-col bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-all overflow-hidden p-5 justify-between">
            <div>
              <div class="flex items-center justify-between mb-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                  <?php echo htmlspecialchars($row['archive_code']) ?>
                </span>
                <span class="text-xs font-semibold text-brand-600">
                  Class of <?php echo htmlspecialchars($row['year']) ?>
                </span>
              </div>
              <?php 
                $card_study_link = ($can_view_archive || $security_mode !== '3')
                  ? base_url . '?page=view_archive&id=' . $row['id']
                  : base_url . 'login.php?redirect=' . urlencode('index.php?page=view_archive&id=' . $row['id']);
              ?>
              <h3 class="text-sm font-bold text-slate-900 hover:text-brand-600 transition-colors line-clamp-2 leading-snug mb-2">
                <a href="<?php echo $card_study_link ?>">
                  <?php echo htmlspecialchars($row['title']) ?>
                </a>
              </h3>
              <p class="text-xs text-slate-500 line-clamp-3 mb-4 leading-relaxed">
                <?php echo strip_tags(html_entity_decode($row['abstract'])) ?>
              </p>
            </div>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
              <span class="font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded text-[10px]">
                <?php echo htmlspecialchars($row['course_name']) ?>
              </span>
              <?php if ($can_view_archive): ?>
                <a href="<?php echo $card_study_link ?>" class="font-bold text-brand-600 hover:underline">
                  Read Work &rarr;
                </a>
              <?php elseif ($security_mode === '1'): ?>
                <a href="<?php echo $card_study_link ?>" class="font-bold text-brand-600 hover:underline inline-flex items-center gap-1">
                  <span>View</span>
                  <i class="fa fa-arrow-right text-[9px]"></i>
                </a>
              <?php elseif ($security_mode === '2'): ?>
                <a href="<?php echo $card_study_link ?>" class="font-bold text-indigo-600 hover:underline inline-flex items-center gap-1">
                  <i class="fa fa-eye-slash text-[10px]"></i>
                  <span>Preview Study</span>
                </a>
              <?php else: ?>
                <a href="<?php echo $card_study_link ?>" 
                   title="Clarendon student sign-in required to read this study"
                   class="font-bold text-amber-800 hover:text-amber-950 inline-flex items-center gap-1">
                  <i class="fa fa-lock text-[10px] text-amber-600"></i>
                  <span>Log In to View</span>
                </a>
              <?php endif; ?>
            </div>
          </article>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="bg-white rounded-2xl p-12 text-center text-slate-500 border border-slate-200">
        No published research found under this academic department.
      </div>
    <?php endif; ?>
  </div>
</div>

<?php 
} else { 
    // Show directory of all departments
    $all_depts = $conn->query("SELECT d.*, 
        (SELECT COUNT(*) FROM course_list c WHERE c.department_id = d.id AND c.status = 1) as course_count,
        (SELECT COUNT(*) FROM archive_list a JOIN course_list c ON a.course_id = c.id WHERE c.department_id = d.id AND a.status = 1 AND COALESCE(a.delete_flag, 0) = 0) as project_count
        FROM department_list d 
        WHERE d.status = 1 
        ORDER BY d.name ASC");
?>

<div class="bg-slate-100/70 border-b border-slate-200 py-8">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Academic Departments</h1>
    <p class="text-xs sm:text-sm text-slate-500 mt-1">Browse research archives grouped by Clarendon College academic departments.</p>
  </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <?php while ($d = $all_depts->fetch_assoc()): ?>
      <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
        <div>
          <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-lg">
              <i class="fa fa-graduation-cap"></i>
            </div>
            <div>
              <h2 class="text-base font-bold text-slate-900"><?php echo htmlspecialchars($d['name']) ?></h2>
              <span class="text-xs text-slate-400"><?php echo $d['course_count'] ?> Degree Programs</span>
            </div>
          </div>
          <p class="text-xs text-slate-600 leading-relaxed mb-4"><?php echo htmlspecialchars($d['description']) ?></p>
        </div>
        <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
          <span class="font-bold text-slate-700"><?php echo number_format($d['project_count']) ?> Published Researches</span>
          <a href="<?php echo base_url ?>?page=projects_per_department&id=<?php echo $d['id'] ?>" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white hover:bg-brand-600 font-semibold transition-colors">
            Explore Department &rarr;
          </a>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</div>

<?php } ?>
