<?php
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || $_GET['id'] <= 0) {
    echo "<div class='max-w-4xl mx-auto py-16 text-center text-slate-500'>Invalid archive requested.</div>";
    return;
}

$id = intval($_GET['id']);

// Increment consultation view counter on page load
$conn->query("UPDATE `archive_list` SET `click_counter` = COALESCE(`click_counter`, 0) + 1 WHERE id = '{$id}'");

// Fetch detailed archive data
$stmt = $conn->prepare("SELECT a.*, 
    c.name AS course_name, 
    c.description AS course_desc,
    d.id AS department_id,
    d.name AS department_name,
    CONCAT(f.firstname, ' ', COALESCE(f.middlename,''), ' ', f.lastname) AS facilitator_name,
    f.email AS facilitator_email
    FROM `archive_list` a 
    LEFT JOIN `course_list` c ON a.course_id = c.id 
    LEFT JOIN `department_list` d ON c.department_id = d.id 
    LEFT JOIN `facilitator_list` f ON a.facilitator_id = f.id 
    WHERE a.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows <= 0) {
    echo "<div class='max-w-4xl mx-auto py-16 text-center text-slate-500'>Archive record not found or has been removed.</div>";
    return;
}

$archive = $res->fetch_assoc();
$stmt->close();

// Prepare parsed members and keywords
$authors_raw = html_entity_decode($archive['members'] ?? '');
$authors_list = array_filter(array_map('trim', explode(',', $authors_raw)));

$keywords_raw = html_entity_decode($archive['keywords'] ?? '');
$keywords_list = array_filter(array_map('trim', explode(',', $keywords_raw)));

$pdf_path = !empty($archive['document_path']) ? explode('?', $archive['document_path'])[0] : '';
$has_pdf = !empty($pdf_path) && is_file(base_app . $pdf_path);

$banner_path = !empty($archive['banner_path']) ? explode('?', $archive['banner_path'])[0] : '';
$has_banner = !empty($banner_path) && is_file(base_app . $banner_path);

$is_admin = isset($_SESSION['userdata']['login_type']) && $_SESSION['userdata']['login_type'] == 1;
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

// Mode 3: Strict Direct Gatekeeper - immediately bounce unauthenticated visitors to login
if ($security_mode === '3' && !$can_view_archive) {
    redirect('login.php?redirect=' . urlencode('index.php?page=view_archive&id=' . $id));
    exit;
}

if (!empty($archive['delete_flag']) && $archive['delete_flag'] == 1) {
    if (!$is_admin) {
        echo "<div class='max-w-4xl mx-auto py-16 text-center text-slate-500'>This research study is currently in the Trash Bin and not publicly accessible.</div>";
        return;
    }
}

$is_facilitator_owner = isset($_SESSION['userdata']['login_type']) && 
                        $_SESSION['userdata']['login_type'] == 2 && 
                        isset($_SESSION['userdata']['id']) && 
                        $_SESSION['userdata']['id'] == $archive['facilitator_id'];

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

// Query awards for this archive
$awards_linked = $conn->query("SELECT * FROM award_list WHERE archive_id = '{$id}' AND status = 1");
$awards_list = [];
$all_individual_honorees = [];
if ($awards_linked && $awards_linked->num_rows > 0) {
    while ($aw = $awards_linked->fetch_assoc()) {
        $awards_list[] = $aw;
        
        // Extract individual honorees from individual_awardees column
        if (!empty($aw['individual_awardees'])) {
            $parsed_indivs = parse_individual_awardees($aw['individual_awardees']);
            foreach ($parsed_indivs as $p_ind) {
                if (!empty($p_ind['name'])) {
                    $all_individual_honorees[] = [
                        'name' => trim($p_ind['name']),
                        'award' => !empty($p_ind['award']) ? trim($p_ind['award']) : $aw['award_name'],
                        'sy' => $aw['school_year'] ?? ''
                    ];
                }
            }
        } elseif ($aw['award_category'] === 'individual' && !empty($aw['recipient_name'])) {
            $all_individual_honorees[] = [
                'name' => trim($aw['recipient_name']),
                'award' => $aw['award_name'],
                'sy' => $aw['school_year'] ?? ''
            ];
        }
    }
}

// Calculate reading time & word count
$word_count = str_word_count(strip_tags($archive['abstract']));
$reading_time = max(1, ceil($word_count / 180));

// Parse authors into structured array
$parsed_authors = [];
foreach ($authors_list as $auth_item) {
    $clean_name = trim(preg_replace('/\s*\(.*?\)/', '', $auth_item));
    $role = 'Researcher';
    if (preg_match('/\((.*?)\)/', $auth_item, $rm)) {
        $role = trim($rm[1]);
    }
    $parts = explode(' ', $clean_name);
    $initials = strtoupper(substr($parts[0] ?? 'A', 0, 1) . substr(end($parts) ?? '', 0, 1));
    
    // Map individual awards matching this author name
    $pa_clean = strtolower(preg_replace('/[^a-z0-9]/', '', $clean_name));
    $pa_awards = [];
    foreach ($all_individual_honorees as $hon) {
        $hon_clean = strtolower(preg_replace('/[^a-z0-9]/', '', $hon['name']));
        if (!empty($hon_clean) && (strpos($pa_clean, $hon_clean) !== false || strpos($hon_clean, $pa_clean) !== false)) {
            $pa_awards[] = $hon['award'];
        }
    }

    $parsed_authors[] = [
        'raw' => $auth_item,
        'name' => $clean_name,
        'role' => $role,
        'initials' => $initials,
        'individual_awards' => array_unique($pa_awards)
    ];
}
?>

<?php if (!empty($archive['delete_flag']) && $archive['delete_flag'] == 1): ?>
  <div class="bg-rose-50 border-b border-rose-200 py-3 px-4 sm:px-6">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
      <div class="flex items-center gap-2.5 text-rose-950 font-semibold">
        <i class="fa fa-triangle-exclamation text-rose-600 text-sm"></i>
        <span>This study is currently in the <strong>Trash Bin</strong> (Deleted on <?php echo !empty($archive['date_deleted']) ? date("M d, Y h:i A", strtotime($archive['date_deleted'])) : 'Recently' ?>).</span>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <button type="button" onclick="retrieveFromPreview(<?php echo $id ?>, '<?php echo htmlspecialchars(addslashes($archive['archive_code'])) ?>')"
                class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
          <i class="fa fa-rotate-left"></i> Retrieve Study
        </button>
        <button type="button" onclick="purgeFromPreview(<?php echo $id ?>, '<?php echo htmlspecialchars(addslashes($archive['archive_code'])) ?>')"
                class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
          <i class="fa fa-trash-can"></i> Permanently Delete
        </button>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if (($is_admin || (isset($_SESSION['userdata']['role']) && $_SESSION['userdata']['role'] === 'evaluator') || (isset($_SESSION['userdata']['type']) && $_SESSION['userdata']['type'] == 2)) && $archive['status'] == 0 && empty($archive['delete_flag'])): ?>
  <div class="bg-amber-50 border-b border-amber-200 py-3 px-4 sm:px-6">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
      <div class="flex items-center gap-2.5 text-amber-950 font-semibold">
        <i class="fa fa-shield-halved text-amber-600 text-sm"></i>
        <span><strong>Evaluator Review:</strong> This research study is <strong>Pending Release</strong><?php echo (isset($archive['resubmit_status']) && $archive['resubmit_status'] == 2) ? ' (Returned for Revision)' : '' ?>.</span>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <button type="button" onclick="quickReleaseArchive(<?php echo $id ?>)"
                class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
          <i class="fa fa-circle-check"></i> Release Study
        </button>
        <button type="button" onclick="openReturnArchiveModalFromView()"
                class="px-3.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
          <i class="fa fa-rotate-left"></i> Return for Revision
        </button>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if (!$can_view_archive): ?>
  <div class="bg-gradient-to-r from-amber-500/15 via-amber-500/5 to-slate-50 border-b border-amber-200/80 py-3 px-4 sm:px-6">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
      <div class="flex items-center gap-2.5 text-amber-950 font-semibold">
        <div class="w-6 h-6 rounded-lg bg-amber-500 text-slate-950 flex items-center justify-center text-xs flex-shrink-0">
          <i class="fa fa-shield-halved"></i>
        </div>
        <span><strong>Institutional Preview Mode:</strong> This repository is dedicated to Clarendon students and faculty. Sign in to unlock full manuscripts and research documents.</span>
      </div>
      <a href="<?php echo base_url ?>login.php?redirect=<?php echo urlencode('index.php?page=view_archive&id=' . $id) ?>" 
         class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold shadow-2xs transition-colors self-start sm:self-auto whitespace-nowrap">
        <i class="fa fa-user-graduate text-xs"></i>
        <span>Sign In to Unlock</span>
        <i class="fa fa-arrow-right text-[10px]"></i>
      </a>
    </div>
  </div>
<?php endif; ?>

<!-- Top Navigation & Breadcrumbs Bar -->
<div class="bg-white/90 backdrop-blur-md border-b border-slate-200/80 py-3 sticky top-0 z-30 shadow-xs">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <nav class="flex items-center gap-2 text-xs text-slate-500 overflow-x-auto whitespace-nowrap py-0.5">
      <a href="<?php echo base_url ?>" class="hover:text-brand-600 transition-colors flex items-center gap-1 font-medium">
        <i class="fa fa-house text-[11px] text-brand-600"></i>
        <span>Home</span>
      </a>
      <i class="fa fa-chevron-right text-[8px] opacity-40"></i>
      <a href="<?php echo base_url ?>?page=projects" class="hover:text-brand-600 transition-colors font-medium">
        Academic Repository
      </a>
      <?php if (!empty($archive['course_name'])): ?>
        <i class="fa fa-chevron-right text-[8px] opacity-40"></i>
        <a href="<?php echo base_url ?>?page=projects_per_course&course_id=<?php echo $archive['course_id'] ?>" class="hover:text-brand-600 transition-colors font-semibold text-slate-700">
          <?php echo htmlspecialchars($archive['course_name']) ?>
        </a>
      <?php endif; ?>
    </nav>

    <div class="flex items-center gap-2 flex-shrink-0">
      <button type="button" onclick="navigator.clipboard.writeText(window.location.href); alert_toast('Direct study link copied to clipboard!', 'success');"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
        <i class="fa fa-share-nodes text-[11px] text-brand-600"></i>
        <span>Share</span>
      </button>
      <a href="<?php echo base_url ?>?page=projects" 
         class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors">
        <i class="fa fa-arrow-left text-[11px]"></i>
        <span>Catalog</span>
      </a>
    </div>
  </div>
</div>

<!-- Main Page Wrapper -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-7">

  <!-- Scholarly Header Hero -->
  <header class="bg-gradient-to-br from-white via-slate-50/50 to-brand-50/20 rounded-2xl p-6 sm:p-9 border border-slate-200/90 shadow-sm relative overflow-hidden before:absolute before:top-0 before:left-0 before:right-0 before:h-1.5 before:bg-gradient-to-r before:from-brand-700 before:via-brand-500 before:to-brand-800">
    
    <!-- Background Ambient Glow -->
    <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-brand-500/5 blur-3xl pointer-events-none"></div>

    <div class="relative z-10 space-y-6">
      
      <!-- Academic Hierarchy & Status Line -->
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
          
          <!-- Program & Department Pill -->
          <a href="<?php echo base_url ?>?page=projects_per_course&course_id=<?php echo $archive['course_id'] ?>" 
             class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-50 hover:bg-brand-100/80 text-brand-800 border border-brand-200/80 text-xs font-bold shadow-2xs transition-colors">
            <i class="fa fa-graduation-cap text-brand-600 text-xs"></i>
            <span><?php echo htmlspecialchars($archive['course_name']) ?></span>
            <?php if (!empty($archive['department_name'])): ?>
              <span class="opacity-40">&bull;</span>
              <span class="font-normal text-brand-700"><?php echo htmlspecialchars($archive['department_name']) ?></span>
            <?php endif; ?>
          </a>

          <!-- Class Year Badge -->
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-slate-700 border border-slate-200 text-xs font-semibold shadow-2xs">
            <i class="fa fa-calendar-days text-slate-400 text-xs"></i>
            <span>Class of <?php echo htmlspecialchars($archive['year']) ?></span>
          </span>
        </div>

        <!-- Badges Cluster: Peer-Reviewed & Ref Code -->
        <div class="flex items-center gap-2 flex-wrap">
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">
            <i class="fa fa-circle-check text-emerald-600 text-xs"></i>
            <span>Peer-Reviewed</span>
          </span>

          <button type="button" 
                  onclick="navigator.clipboard.writeText('<?php echo htmlspecialchars(addslashes($archive['archive_code'])) ?>'); alert_toast('Archive code copied!', 'success');"
                  title="Click to copy archive code" 
                  class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-mono font-bold bg-white hover:bg-slate-50 text-slate-800 border border-slate-200 shadow-2xs transition-colors cursor-pointer group">
            <i class="fa fa-barcode text-brand-600"></i>
            <span><?php echo htmlspecialchars($archive['archive_code']) ?></span>
            <i class="fa fa-copy text-[10px] text-slate-400 group-hover:text-slate-700 ml-0.5"></i>
          </button>
        </div>
      </div>

      <!-- Main Research Title -->
      <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight leading-snug">
        <?php echo htmlspecialchars($archive['title']) ?>
      </h1>

      <!-- Elegant Bibliographic Byline & Authors Showcase -->
      <div class="pt-5 border-t border-slate-200/80 space-y-4">

            <!-- Honors & Accolades Banner (Project & Individual Honorees) -->
      <?php if (!empty($awards_list)): ?>
        <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-amber-500/15 via-yellow-500/10 to-amber-500/5 border border-amber-300/80 shadow-xs space-y-3.5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center text-lg font-black shadow-xs flex-shrink-0">
                <i class="fa fa-trophy"></i>
              </div>
              <div>
                <span class="text-[10px] font-black uppercase tracking-wider text-amber-900 block">
                  Institutional Accolades &bull; S.Y. <?php echo htmlspecialchars($awards_list[0]['school_year'] ?? '2024-2025') ?>
                </span>
                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                  <?php foreach ($awards_list as $aw): ?>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-slate-900 border border-amber-300 text-xs font-bold shadow-2xs">
                      <span>🏆 <?php echo htmlspecialchars($aw['award_name']) ?></span>
                      <?php if ($aw['award_category'] === 'individual' && !empty($aw['recipient_name'])): ?>
                        <span class="text-[10px] text-amber-800 font-semibold">(<?php echo htmlspecialchars($aw['recipient_name']) ?>)</span>
                      <?php endif; ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <a href="<?php echo base_url ?>?page=awards&sy=<?php echo urlencode($awards_list[0]['school_year'] ?? '') ?>" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-black shadow-xs transition-all whitespace-nowrap self-start sm:self-auto">
              <span>Hall of Fame</span>
              <i class="fa fa-arrow-right text-[10px]"></i>
            </a>
          </div>
        </div>
      <?php endif; ?>
        
        <!-- Authors List -->
        <?php if (!empty($parsed_authors)): ?>
          <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-400 flex-shrink-0">
              <div class="w-6 h-6 rounded-lg bg-brand-100 text-brand-700 flex items-center justify-center text-xs shadow-2xs">
                <i class="fa fa-users"></i>
              </div>
              <span>Researchers:</span>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
              <?php foreach ($parsed_authors as $pa): ?>
                <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs hover:border-brand-300 hover:bg-brand-50/20 transition-all flex flex-col justify-center">
                  <span class="font-bold text-slate-900 text-xs sm:text-sm leading-snug"><?php echo htmlspecialchars($pa['name']) ?></span>
                  <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wide leading-tight mt-0.5"><?php echo htmlspecialchars($pa['role']) ?></span>
                  <?php if (!empty($pa['individual_awards'])): ?>
                    <div class="mt-1.5 flex flex-wrap gap-1">
                      <?php foreach ($pa['individual_awards'] as $iaw): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-900 border border-amber-200/80 text-[10px] font-bold shadow-2xs">
                          <i class="fa fa-medal text-amber-500 text-[9px]"></i>
                          <span><?php echo htmlspecialchars($iaw) ?></span>
                        </span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Supervision & Ingestion Metadata -->
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-500 pt-1">
          <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <i class="fa fa-chalkboard-user text-brand-600"></i>
            <span class="text-slate-400 font-medium">Research Adviser:</span>
            <strong class="text-slate-800 font-bold"><?php echo htmlspecialchars($archive['facilitator_name'] ?: 'Institutional Faculty') ?></strong>
          </div>

          <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
            <i class="fa fa-calendar-check text-slate-400"></i>
            <span class="text-slate-400 font-medium">Archived on:</span>
            <span class="text-slate-700 font-semibold"><?php echo date("F d, Y", strtotime($archive['date_created'])) ?></span>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Two-Column Academic Layout -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
    
    <!-- Left Primary Scholarly Column (Col 8) -->
    <main class="lg:col-span-8 space-y-7">
      
      <!-- Visual Cover / Banner (If Attached) -->
      <?php if ($has_banner): ?>
        <div class="bg-white rounded-2xl p-2.5 border border-slate-200 shadow-sm overflow-hidden">
          <div class="rounded-xl overflow-hidden bg-slate-950 max-h-72 relative group">
            <img src="<?php echo base_url . htmlspecialchars($archive['banner_path']) ?>" 
                 alt="Capstone Cover Artifact" 
                 class="w-full h-72 object-cover object-center group-hover:scale-101 transition-transform duration-500">
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-transparent to-transparent flex items-end p-4">
              <span class="text-xs text-white/90 font-semibold flex items-center gap-2">
                <i class="fa fa-image text-brand-400"></i>
                <span>Visual Capstone Documentation Artifact</span>
              </span>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Executive Abstract Section (With Integrated Keywords) -->
      <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm space-y-6 relative overflow-hidden">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-600 to-brand-800 text-white flex items-center justify-center text-base font-bold shadow-xs">
              <i class="fa fa-file-lines"></i>
            </div>
            <div>
              <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Executive Abstract</h2>
              <span class="text-[11px] text-slate-400">Peer-reviewed scholarly synopsis</span>
            </div>
          </div>
          <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-800 bg-brand-50 border border-brand-200/80 px-3 py-1 rounded-full shadow-2xs">
            <i class="fa fa-clock text-[10px] text-brand-600"></i> ~<?php echo $reading_time ?> min read (<?php echo number_format($word_count) ?> words)
          </span>
        </div>

        <?php if ($can_view_archive): ?>
          <div class="text-sm sm:text-base text-slate-700 leading-relaxed text-justify space-y-4 font-normal">
            <?php echo html_entity_decode($archive['abstract']) ?>
          </div>
        <?php elseif ($security_mode === '2'): ?>
          <!-- Mode 2: Full Blurred Abstract with floating frosted unlock card -->
          <div class="relative overflow-hidden rounded-xl min-h-[220px]">
            <div class="text-sm sm:text-base text-slate-700 leading-relaxed text-justify space-y-4 font-normal select-none filter blur-[5px] pointer-events-none opacity-40">
              <?php echo html_entity_decode($archive['abstract']) ?>
            </div>
            <!-- Floating Frosted Overlay Card -->
            <div class="absolute inset-0 flex items-center justify-center p-4 bg-gradient-to-b from-white/20 via-white/70 to-white/95">
              <div class="max-w-md w-full mx-auto text-center space-y-3 p-6 sm:p-7 rounded-2xl bg-white/95 border border-slate-200/90 shadow-xl backdrop-blur-md">
                <div class="w-12 h-12 rounded-2xl bg-brand-50 text-brand-700 border border-brand-200 flex items-center justify-center text-lg mx-auto shadow-2xs">
                  <i class="fa fa-eye-slash"></i>
                </div>
                <div>
                  <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Blurred Content Preview</h3>
                  <p class="text-xs text-slate-500 leading-relaxed mt-1">
                    To safeguard institutional research, full abstracts and analysis are blurred for guest visitors. Sign in with your student account to unblur.
                  </p>
                </div>
                <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                  <a href="<?php echo base_url ?>login.php?redirect=<?php echo urlencode('index.php?page=view_archive&id=' . $id) ?>" 
                     class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition-all">
                    <i class="fa fa-user-graduate text-xs"></i>
                    <span>Sign In to Unblur</span>
                  </a>
                  <a href="<?php echo base_url ?>student_register.php" 
                     class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs border border-slate-200 transition-all">
                    <i class="fa fa-id-card text-xs text-slate-400"></i>
                    <span>Activate Account</span>
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php else: ?>
          <!-- Mode 1: Hybrid Teaser & Locked Overlay -->
          <?php 
            $clean_abstract = strip_tags(html_entity_decode($archive['abstract']));
            $preview_len = 280;
            $preview_abstract = mb_substr($clean_abstract, 0, $preview_len);
            if (mb_strlen($clean_abstract) > $preview_len) {
                $preview_abstract = rtrim($preview_abstract) . '...';
            }
          ?>
          <div class="space-y-4">
            <p class="text-sm sm:text-base text-slate-700 leading-relaxed text-justify font-normal select-none">
              <?php echo nl2br(htmlspecialchars($preview_abstract)) ?>
            </p>

            <!-- Blurred bottom + Institutional lock overlay -->
            <div class="relative p-6 sm:p-7 rounded-xl bg-gradient-to-b from-slate-50/90 via-slate-100 to-slate-100 border border-slate-200 text-center shadow-inner overflow-hidden">
              <div class="max-w-md mx-auto space-y-3">
                <div class="w-12 h-12 rounded-xl bg-amber-500/20 text-amber-700 border border-amber-300 flex items-center justify-center text-lg mx-auto shadow-2xs">
                  <i class="fa fa-lock"></i>
                </div>
                <div>
                  <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Full Abstract Restricted</h3>
                  <p class="text-xs text-slate-500 leading-relaxed mt-1">
                    To read the complete executive abstract, research methodology, and findings, please sign in with your Clarendon College student account.
                  </p>
                </div>
                <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                  <a href="<?php echo base_url ?>login.php?redirect=<?php echo urlencode('index.php?page=view_archive&id=' . $id) ?>" 
                     class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition-all">
                    <i class="fa fa-user-graduate text-xs"></i>
                    <span>Sign In to Read More</span>
                  </a>
                  <a href="<?php echo base_url ?>student_register.php" 
                     class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs border border-slate-200 transition-all">
                    <i class="fa fa-id-card text-xs text-slate-400"></i>
                    <span>Activate Account</span>
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Integrated Keywords Section -->
        <?php if (!empty($keywords_list)): ?>
          <div class="pt-5 border-t border-slate-100 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-2">
                <i class="fa fa-tags text-brand-600"></i>
                <span>Keywords &amp; Classifications</span>
              </span>
              <a href="<?php echo base_url ?>?page=keyword_mapping&kw=<?php echo urlencode($keywords_list[0] ?? '') ?>" 
                 class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-700 hover:text-brand-900 bg-brand-50 hover:bg-brand-100 px-3 py-1 rounded-lg border border-brand-200 transition-colors self-start sm:self-auto">
                <i class="fa fa-diagram-project text-[11px]"></i>
                <span>Launch Keyword Graph &rarr;</span>
              </a>
            </div>

            <div class="flex flex-wrap gap-2 pt-0.5">
              <?php foreach ($keywords_list as $kw): ?>
                <a href="<?php echo base_url ?>?page=keyword_mapping&kw=<?php echo urlencode($kw) ?>" 
                   title="Map connected research for '<?php echo htmlspecialchars($kw) ?>'"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-white hover:bg-brand-50 text-slate-700 hover:text-brand-800 border border-slate-200 hover:border-brand-300 shadow-2xs transition-all group">
                  <span class="text-brand-500 font-bold group-hover:scale-110 transition-transform">#</span>
                  <span><?php echo htmlspecialchars($kw) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </section>

      <!-- Academic Manuscript Viewer (PDF) -->
      <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-3">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-rose-700 text-white flex items-center justify-center text-base font-bold shadow-xs">
              <i class="fa fa-file-pdf"></i>
            </div>
            <div>
              <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Digital Manuscript (PDF)</h3>
              <span class="text-[11px] text-slate-400">Institutional consultation manuscript copy</span>
            </div>
          </div>
          <?php if ($can_view_archive): ?>
            <?php if ($has_pdf): ?>
              <div class="flex items-center gap-2 self-start sm:self-auto">
                <!--<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 text-amber-900 border border-amber-200/80 text-xs font-semibold shadow-2xs">
                  <i class="fa fa-shield-halved text-amber-600"></i>
                  <span>Protected Read-Only Mode</span>
                </span>-->
                <button type="button" id="togglePdfFullscreenBtn"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-all shadow-2xs cursor-pointer">
                  <i class="fa fa-expand text-[11px] text-slate-500" id="togglePdfFullscreenIcon"></i>
                  <span id="togglePdfFullscreenText">Fullscreen</span>
                </button>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold self-start sm:self-auto shadow-2xs">
              <i class="fa fa-lock text-[11px] text-amber-600"></i>
              <span>Restricted Access</span>
            </span>
          <?php endif; ?>
        </div>

        <?php if ($can_view_archive): ?>
          <?php if ($has_pdf): ?>
            <!-- Secure Protected PDF Canvas Viewer (Copy & Download Restricted) -->
            <div id="protectedPdfViewerWrapper" class="rounded-2xl overflow-hidden border border-slate-300 bg-slate-900 flex flex-col relative shadow-md select-none transition-all" style="-webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; user-select: none;">
              
              <!-- Reader Control Toolbar -->
              <div class="bg-slate-950/90 backdrop-blur-md border-b border-slate-800 px-3 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-white text-xs z-10">
                
                <!-- Page Navigation -->
                <div class="flex items-center gap-2">
                  <button type="button" id="pdfPrevPageBtn" title="Previous Page"
                          class="p-2 w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed text-white flex items-center justify-center transition-colors">
                    <i class="fa fa-chevron-left text-xs"></i>
                  </button>
                  <div class="flex items-center gap-1.5 font-medium text-slate-300 px-1">
                    <span>Page</span>
                    <input type="number" id="pdfPageInput" min="1" value="1"
                           class="w-12 px-1.5 py-0.5 text-center rounded bg-slate-800 border border-slate-700 text-white font-bold text-xs focus:ring-1 focus:ring-brand-500 focus:outline-none">
                    <span>of <span id="pdfTotalPages" class="font-bold text-white">--</span></span>
                  </div>
                  <button type="button" id="pdfNextPageBtn" title="Next Page"
                          class="p-2 w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed text-white flex items-center justify-center transition-colors">
                    <i class="fa fa-chevron-right text-xs"></i>
                  </button>
                </div>

                <!-- Zoom & Scale Controls -->
                <div class="flex items-center gap-1.5 sm:gap-2">
                  <button type="button" id="pdfZoomOutBtn" title="Zoom Out"
                          class="p-2 w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 disabled:opacity-40 text-white flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fa fa-minus text-xs"></i>
                  </button>
                  <span id="pdfZoomLevel" class="text-[11px] font-mono text-slate-300 w-12 text-center select-none font-semibold">100%</span>
                  <button type="button" id="pdfZoomInBtn" title="Zoom In"
                          class="p-2 w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 disabled:opacity-40 text-white flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fa fa-plus text-xs"></i>
                  </button>
                  <button type="button" id="pdfFitPageBtn" title="Fit Entire Page to Screen"
                          class="px-2.5 py-1 rounded-lg bg-brand-700 hover:bg-brand-600 text-white text-[11px] font-semibold transition-colors cursor-pointer">
                    Fit Page
                  </button>
                  <button type="button" id="pdfFitWidthBtn" title="Fit to Container Width"
                          class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-semibold transition-colors cursor-pointer">
                    Fit Width
                  </button>
                  <button type="button" id="pdfResetZoomBtn" title="Original 100% Scale"
                          class="px-2 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-semibold transition-colors hidden sm:inline-block cursor-pointer">
                    100%
                  </button>
                </div>

                <!-- Reader Fullscreen & Expand Button -->
                <div class="flex items-center gap-2">
                  <button type="button" id="pdfToolbarFullscreenBtn" title="Toggle Fullscreen"
                          class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-[11px] font-semibold transition-colors flex items-center gap-1.5 cursor-pointer">
                    <i class="fa fa-expand text-xs" id="pdfToolbarFsIcon"></i>
                    <span id="pdfToolbarFsText" class="hidden sm:inline">Fullscreen</span>
                  </button>
                </div>

              </div>

              <!-- Main Canvas Display Surface (Responsive Viewport) -->
              <div id="pdfViewportArea" class="relative overflow-auto bg-slate-900/95 flex-1 w-full min-h-[480px] h-[72vh] max-h-[850px] flex items-center justify-center p-3 sm:p-6" style="touch-action: pan-x pan-y;">
                
                <!-- Loading Indicator -->
                <div id="pdfLoadingState" class="flex flex-col items-center justify-center py-20 text-slate-400 space-y-3">
                  <div class="w-12 h-12 rounded-xl bg-brand-900/40 text-brand-400 border border-brand-800 flex items-center justify-center text-xl animate-spin">
                    <i class="fa fa-circle-notch"></i>
                  </div>
                  <div class="text-center">
                    <h5 class="text-xs font-bold text-slate-200">Rendering Protected Manuscript</h5>
                    <p class="text-[11px] text-slate-400 mt-0.5">Please wait while the study loads...</p>
                  </div>
                </div>

                <!-- Error State (Hidden by default) -->
                <div id="pdfErrorState" class="hidden flex-col items-center justify-center py-20 text-rose-400 space-y-2 text-center max-w-sm">
                  <i class="fa fa-triangle-exclamation text-3xl"></i>
                  <h5 class="text-xs font-bold text-rose-300">Unable to Render Manuscript</h5>
                  <p class="text-[11px] text-slate-400">The document could not be loaded securely. Please refresh or contact library administration.</p>
                </div>

                <!-- Canvas & Transparent Protective Shield Wrapper -->
                <div id="pdfCanvasWrapper" class="hidden relative shadow-2xl rounded-sm overflow-hidden bg-white">
                  <!-- The Pure HTML5 Canvas (No DOM text layer) -->
                  <canvas id="pdfCanvas" class="block mx-auto" style="pointer-events: none;"></canvas>
                  
                  <!-- Subtle Institutional Watermark Layer -->
                  <div id="pdfWatermarkOverlay" class="absolute inset-0 pointer-events-none select-none overflow-hidden opacity-[0.05] flex flex-col justify-around rotate-[-25deg] scale-100">
                    <div class="whitespace-nowrap text-slate-950 font-black text-xl tracking-[0.25em] text-center">CLARENDON COLLEGE INC. VVN OTCAS</div>
                    <div class="whitespace-nowrap text-slate-950 font-black text-xl tracking-[0.25em] text-center">CLARENDON COLLEGE INC. VVN OTCAS</div>
                    <div class="whitespace-nowrap text-slate-950 font-black text-xl tracking-[0.25em] text-center">CLARENDON COLLEGE INC. VVN OTCAS</div>
                    <div class="whitespace-nowrap text-slate-950 font-black text-xl tracking-[0.25em] text-center">CLARENDON COLLEGE INC. VVN OTCAS</div>
                  </div>

                  <!-- Protective Invisible Shield against Right-Click / Drag -->
                  <div id="pdfProtectionShield" class="absolute inset-0 cursor-default" title="Protected Institutional Manuscript"></div>
                </div>

              </div>

              <!-- Footer Security Bar -->
              <div class="bg-slate-950 border-t border-slate-800 px-4 py-2 flex flex-col sm:flex-row items-center justify-between text-[11px] text-slate-400 gap-2">
                <div class="flex items-center gap-2">
                  <i class="fa fa-shield-halved text-brand-400 text-xs"></i>
                  <span>Digital Rights Protection: Text selection, copying, and file downloads are restricted.</span>
                </div>
                <div class="text-[10px] text-slate-500 font-mono">
                  Read-Only Consultation Mode
                </div>
              </div>

            </div>
          <?php else: ?>
            <div class="p-10 rounded-xl bg-slate-50 border border-slate-200 text-center space-y-3">
              <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl mx-auto shadow-inner">
                <i class="fa fa-file-circle-check"></i>
              </div>
              <div>
                <h4 class="text-sm font-bold text-slate-800">Physical Manuscript Archived in Library</h4>
                <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                  The print-format copy of this academic study is cataloged within the Clarendon College Research &amp; Library Division.
                </p>
              </div>
            </div>
          <?php endif; ?>
        <?php elseif ($security_mode === '2'): ?>
          <!-- Mode 2: Blurred Manuscript Preview Container -->
          <div class="relative rounded-xl overflow-hidden border border-slate-200 bg-slate-100 min-h-[440px] flex items-center justify-center p-6">
            <div class="absolute inset-0 p-8 space-y-4 filter blur-[6px] select-none pointer-events-none opacity-30 bg-white">
              <div class="h-6 bg-slate-400 rounded w-3/4 mx-auto mb-6"></div>
              <div class="space-y-2">
                <div class="h-3 bg-slate-300 rounded w-full"></div>
                <div class="h-3 bg-slate-300 rounded w-11/12"></div>
                <div class="h-3 bg-slate-300 rounded w-4/5"></div>
              </div>
              <div class="h-32 bg-slate-200 rounded-xl my-4"></div>
              <div class="space-y-2">
                <div class="h-3 bg-slate-300 rounded w-full"></div>
                <div class="h-3 bg-slate-300 rounded w-5/6"></div>
              </div>
            </div>
            <!-- Floating Unlock Card -->
            <div class="relative z-10 max-w-md w-full bg-white/95 rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xl backdrop-blur-md text-center space-y-4">
              <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 border border-brand-200 flex items-center justify-center text-lg mx-auto shadow-2xs">
                <i class="fa fa-eye-slash"></i>
              </div>
              <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-brand-50 text-brand-700 border border-brand-200 text-[10px] font-bold uppercase tracking-wider mb-2">
                  <i class="fa fa-file-pdf"></i> Manuscript Blurred Preview
                </span>
                <h4 class="text-base font-bold text-slate-900 tracking-tight">Full Thesis Document Restricted</h4>
                <p class="text-xs text-slate-500 leading-relaxed mt-1.5">
                  Chapters 1 through 5, system diagrams, and defense records are blurred for visitors. Sign in with your Clarendon Student ID to unblur.
                </p>
              </div>
              <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                <a href="<?php echo base_url ?>login.php?redirect=<?php echo urlencode('index.php?page=view_archive&id=' . $id) ?>" 
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition-all">
                    <i class="fa fa-user-graduate"></i>
                    <span>Sign In to Unblur PDF</span>
                </a>
                <a href="<?php echo base_url ?>student_register.php" 
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold text-xs transition-all">
                  <i class="fa fa-id-card text-xs text-slate-400"></i>
                  <span>Activate Account</span>
                </a>
              </div>
            </div>
          </div>
        <?php else: ?>
          <!-- Mode 1: Locked Manuscript Card -->
          <div class="relative rounded-xl overflow-hidden border border-slate-200 bg-gradient-to-br from-slate-900 via-slate-900 to-brand-950 p-8 sm:p-10 text-center text-white shadow-sm">
            <div class="relative z-10 max-w-lg mx-auto space-y-4">
              <div class="w-14 h-14 rounded-2xl bg-white/10 text-amber-400 border border-white/15 flex items-center justify-center text-xl mx-auto shadow-inner backdrop-blur-md">
                <i class="fa fa-shield-halved"></i>
              </div>
              <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-amber-300 border border-white/15 text-[11px] font-bold uppercase tracking-wider mb-2">
                  <i class="fa fa-building-columns"></i> Clarendon College Repository
                </span>
                <h4 class="text-lg sm:text-xl font-bold text-white tracking-tight">Digital Manuscript Locked</h4>
                <p class="text-xs text-slate-300 leading-relaxed mt-2">
                  In compliance with institutional intellectual property policy, complete thesis manuscripts are restricted to enrolled Clarendon College students and faculty.
                </p>
              </div>
              <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                <a href="<?php echo base_url ?>login.php?redirect=<?php echo urlencode('index.php?page=view_archive&id=' . $id) ?>" 
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md">
                  <i class="fa fa-user-graduate"></i>
                  <span>Sign In as Student</span>
                </a>
                <a href="<?php echo base_url ?>student_register.php" 
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 border border-white/15 font-semibold text-xs transition-all">
                  <i class="fa fa-id-card"></i>
                  <span>Student Activation</span>
                </a>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </section>

    </main>

    <!-- Right Sticky Archival & Action Sidebar (Col 4) -->
    <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-16 self-start">
      
      <!-- Primary Action Card: Consultation & Citation Hub -->
      <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4 relative overflow-hidden before:absolute before:top-0 before:left-0 before:right-0 before:h-1 before:bg-gradient-to-r before:from-brand-600 before:to-brand-800">
        <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
          <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center text-base font-bold shadow-2xs">
            <i class="fa fa-compass-drafting"></i>
          </div>
          <div>
            <h4 class="font-extrabold text-sm text-slate-900">Academic Tools</h4>
            <span class="text-xs text-slate-400">Consultation &amp; citation generator</span>
          </div>
        </div>

        <div class="space-y-2.5">
          <?php if ($can_view_archive && $has_pdf): ?>
            <!--<button type="button" onclick="document.getElementById('protectedPdfViewerWrapper')?.scrollIntoView({behavior: 'smooth'});"
               class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-700 hover:to-brand-800 text-white font-bold text-xs uppercase tracking-wider shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer">
              <i class="fa fa-book-open-reader text-xs"></i>
              <span>Consult Manuscript</span>
            </button>
            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-center gap-2 text-slate-500 text-[11px] font-medium text-center">
              <i class="fa fa-shield-halved text-amber-600"></i>
              <span>Download &amp; Copy Restricted</span>
            </div>-->
          <?php elseif (!$can_view_archive): ?>
            <a href="<?php echo base_url ?>login.php?redirect=<?php echo urlencode('index.php?page=view_archive&id=' . $id) ?>" 
               class="w-full py-3 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-sm transition-all flex items-center justify-center gap-2">
              <i class="fa fa-lock text-xs"></i>
              <span>Sign In to Unlock PDF</span>
            </a>
          <?php endif; ?>

          <button id="openCiteModalBtn" 
                  class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-700 hover:to-brand-800 text-white font-bold text-xs uppercase tracking-wider shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa fa-quote-left text-xs text-white"></i>
            <span>Generate Citation</span>
          </button>

          <button type="button" 
                  onclick="navigator.clipboard.writeText(window.location.href); alert_toast('Direct study link copied!', 'success');"
                  class="w-full py-2 px-3 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-600 hover:text-slate-900 text-xs font-semibold border border-slate-200/70 transition-colors flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa fa-share-nodes text-[11px] text-brand-600"></i>
            <span>Share Research Link</span>
          </button>
        </div>
      </div>

      <!-- Quick Metrics & Archival Record Card -->
      <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
        
        <!-- Metrics Bar -->
        <div>
          <div class="flex items-center justify-between mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Impact &amp; Readership</h4>
            <i class="fa fa-chart-line text-slate-300 text-xs"></i>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div class="p-4 rounded-xl bg-gradient-to-br from-slate-50 to-slate-100/60 border border-slate-200/80 text-center">
              <div class="text-2xl font-black text-slate-900"><?php echo number_format($archive['click_counter'] ?? 0) ?></div>
              <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mt-1">Consultations</div>
            </div>
            <div class="p-4 rounded-xl bg-gradient-to-br from-brand-50/60 to-brand-100/40 border border-brand-200/70 text-center">
              <div class="text-2xl font-black text-brand-700" id="liveCopyCounter"><?php echo number_format($archive['copy_click_counter'] ?? 0) ?></div>
              <div class="text-[10px] font-bold text-brand-800 uppercase tracking-wider mt-1">Citations Copied</div>
            </div>
          </div>
        </div>

        <!-- Archival Specifications -->
        <div class="pt-4 border-t border-slate-100 space-y-3.5 text-xs">
          <div class="flex items-center justify-between">
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Archival Specifications</h4>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">Cataloged</span>
          </div>

          <?php if (!empty($awards_list)): ?>
            <div class="flex items-start gap-2.5">
              <i class="fa fa-trophy text-amber-500 mt-1 text-xs flex-shrink-0"></i>
              <div>
                <span class="text-slate-400 block text-[10px] uppercase font-bold">Institutional Recognition</span>
                <span class="text-slate-900 font-bold block mt-0.5">
                  <?php echo htmlspecialchars($awards_list[0]['award_name']) ?> (S.Y. <?php echo htmlspecialchars($awards_list[0]['school_year'] ?? '') ?>)
                </span>
              </div>
            </div>
          <?php endif; ?>

          <!-- Reference Code -->
          <div class="flex items-start gap-2.5">
            <i class="fa fa-barcode text-slate-400 mt-1 text-xs flex-shrink-0"></i>
            <div class="flex-grow">
              <span class="text-slate-400 block text-[10px] uppercase font-bold">Reference Identifier</span>
              <div class="flex items-center gap-2 mt-0.5">
                <span class="font-mono text-slate-800 bg-slate-100 px-2.5 py-1 rounded-md text-xs font-bold border border-slate-200">
                  <?php echo htmlspecialchars($archive['archive_code']) ?>
                </span>
                <button type="button" 
                        onclick="navigator.clipboard.writeText('<?php echo htmlspecialchars(addslashes($archive['archive_code'])) ?>'); alert_toast('Archive code copied!', 'success');"
                        title="Copy Code" 
                        class="p-1 rounded text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                  <i class="fa fa-copy text-xs"></i>
                </button>
              </div>
            </div>
          </div>

          <!-- Curriculum Program Context -->
          <?php if (!empty($archive['course_desc'])): ?>
            <div class="flex items-start gap-2.5">
              <i class="fa fa-book-bookmark text-slate-400 mt-1 text-xs flex-shrink-0"></i>
              <div>
                <span class="text-slate-400 block text-[10px] uppercase font-bold">Curriculum Context</span>
                <span class="text-slate-700 text-xs leading-relaxed block mt-0.5"><?php echo htmlspecialchars($archive['course_desc']) ?></span>
              </div>
            </div>
          <?php endif; ?>

          <!-- Access Policy -->
          <div class="flex items-start gap-2.5">
            <i class="fa fa-shield-halved text-slate-400 mt-1 text-xs flex-shrink-0"></i>
            <div>
              <span class="text-slate-400 block text-[10px] uppercase font-bold">Access Classification</span>
              <span class="text-slate-700 font-semibold block mt-0.5">
                <?php echo $can_view_archive ? 'Full Institutional Consultation' : 'Restricted Public Preview' ?>
              </span>
            </div>
          </div>

          <!-- Repository Timestamp -->
          <div class="flex items-start gap-2.5">
            <i class="fa fa-clock-rotate-left text-slate-400 mt-1 text-xs flex-shrink-0"></i>
            <div>
              <span class="text-slate-400 block text-[10px] uppercase font-bold">Repository Ingestion</span>
              <span class="text-slate-700 font-medium block mt-0.5">
                <?php echo date("M d, Y h:i A", strtotime($archive['date_created'])) ?>
              </span>
            </div>
          </div>

        </div>

        <?php if ($is_facilitator_owner): ?>
          <div class="pt-4 border-t border-slate-100">
            <a href="<?php echo base_url ?>facilitator/?page=my_archives" 
               class="w-full text-center py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors block">
              Manage Submission &rarr;
            </a>
          </div>
        <?php endif; ?>
      </div>

    </aside>

  </div>
</div>

<!-- Modern Minimalist Citation Modal -->
<div id="citationModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="citationModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-base font-bold shadow-2xs">
          <i class="fa fa-quote-left"></i>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-900">Academic Citation</h3>
          <p class="text-xs text-slate-500">Select standard academic format</p>
        </div>
      </div>
      <button id="closeCiteModalBtn" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer">
        <i class="fa fa-times text-sm"></i>
      </button>
    </div>

    <!-- Style Selector Tabs -->
    <div class="mb-4">
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Style Format</label>
      <div class="grid grid-cols-4 gap-1.5 p-1 bg-slate-100 rounded-xl">
        <button type="button" class="cite-style-btn active py-1.5 rounded-lg text-xs font-bold transition-all bg-white text-brand-700 shadow-xs cursor-pointer" data-style="APA">APA 7th</button>
        <button type="button" class="cite-style-btn py-1.5 rounded-lg text-xs font-semibold text-slate-600 transition-all hover:text-slate-900 cursor-pointer" data-style="MLA">MLA 9th</button>
        <button type="button" class="cite-style-btn py-1.5 rounded-lg text-xs font-semibold text-slate-600 transition-all hover:text-slate-900 cursor-pointer" data-style="Chicago">Chicago</button>
        <button type="button" class="cite-style-btn py-1.5 rounded-lg text-xs font-semibold text-slate-600 transition-all hover:text-slate-900 cursor-pointer" data-style="IEEE">IEEE</button>
      </div>
    </div>

    <!-- Generated Citation Preview -->
    <div class="mb-5">
      <div class="relative">
        <textarea id="citationText" readonly rows="5" 
                  class="w-full text-xs font-mono text-slate-800 bg-slate-50 rounded-xl p-3.5 border border-slate-200 focus:outline-none resize-none leading-relaxed"></textarea>
      </div>
    </div>

    <!-- Action Buttons -->
    <div class="flex items-center justify-end gap-2.5">
      <button id="cancelCiteModalBtn" type="button" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition-colors cursor-pointer">
        Close
      </button>
      <button id="copyCiteBtn" type="button" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-xs transition-all flex items-center gap-2 cursor-pointer">
        <i class="fa fa-copy"></i>
        <span>Copy Citation</span>
      </button>
    </div>

  </div>
</div>

<!-- Evaluator Return for Revision Modal on View Page -->
<div id="viewReturnArchiveModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200" id="viewReturnArchiveModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-sm">
          <i class="fa fa-rotate-left"></i>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-900">Return for Revision</h3>
          <span class="text-xs font-mono text-slate-500"><?php echo htmlspecialchars($archive['archive_code']) ?></span>
        </div>
      </div>
      <button type="button" onclick="closeReturnModalFromView()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="viewReturnForm" class="space-y-4">
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
        <div class="font-bold text-slate-900 line-clamp-2"><?php echo htmlspecialchars($archive['title']) ?></div>
        <div class="text-slate-500">Adviser: <?php echo htmlspecialchars($archive['facilitator_name'] ?: 'Facilitator') ?></div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
          Revision Instructions / Remarks <span class="text-rose-500">*</span>
        </label>
        <textarea name="remarks" id="viewReturnRemarks" required rows="4" 
                  placeholder="Specify the required revisions for the facilitator (e.g. Chapter 3 citations, abstract formatting, manuscript updates)..." 
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all"></textarea>
      </div>

      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
        <i class="fa fa-circle-info mr-1"></i> Returning this study will grant an active <strong>24-hour editing grace window</strong> to the facilitator and display your remarks directly in their workspace.
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button type="button" onclick="closeReturnModalFromView()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold">
          Cancel
        </button>
        <button type="submit" id="viewReturnSubmitBtn" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shadow-md transition-all flex items-center gap-1.5">
          <i class="fa fa-paper-plane text-xs"></i> Send to Facilitator
        </button>
      </div>
    </form>

  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const modal = document.getElementById('citationModal');
  const modalBox = document.getElementById('citationModalBox');
  const openBtn = document.getElementById('openCiteModalBtn');
  const closeBtn = document.getElementById('closeCiteModalBtn');
  const cancelBtn = document.getElementById('cancelCiteModalBtn');
  const copyBtn = document.getElementById('copyCiteBtn');
  const styleBtns = document.querySelectorAll('.cite-style-btn');
  const citationText = document.getElementById('citationText');
  const liveCopyCounter = document.getElementById('liveCopyCounter');

  let currentStyle = 'APA';
  const archiveId = <?php echo json_encode($archive['id']) ?>;
  const title = <?php echo json_encode($archive['title']) ?>;
  const year = <?php echo json_encode($archive['year']) ?>;
  const course = <?php echo json_encode($archive['course_name']) ?>;
  const authorsRaw = <?php echo json_encode($authors_raw) ?>;
  const pageUrl = window.location.href;

  function formatCitation(style) {
    let authors = authorsRaw.split(',').map(s => s.replace(/\(.*?\)/g, '').trim()).filter(s => s.length > 0);
    
    // Format authors into Lastname, Initial.
    let formattedAuthors = authors.map(name => {
      let parts = name.split(' ').filter(p => p.length > 0);
      if (parts.length > 1) {
        let last = parts[parts.length - 1];
        let initials = parts.slice(0, parts.length - 1).map(p => p.charAt(0) + '.').join(' ');
        return `${last}, ${initials}`;
      }
      return name;
    });

    let authorString = formattedAuthors.join(', ');
    if (formattedAuthors.length > 1) {
      let lastAuthor = formattedAuthors.pop();
      authorString = formattedAuthors.join(', ') + ' & ' + lastAuthor;
    }

    let cite = '';
    switch(style) {
      case 'APA':
        cite = `${authorString} (${year}). ${title} [Capstone project / Undergraduate thesis, Clarendon College]. Virtual Vault Nexus OTCAS. ${pageUrl}`;
        break;
      case 'MLA':
        cite = `${authorString}. "${title}." Clarendon College Institutional Repository, ${year}, ${pageUrl}.`;
        break;
      case 'Chicago':
        cite = `${authorString}. "${title}." Capstone project, Clarendon College, ${year}. ${pageUrl}.`;
        break;
      case 'IEEE':
        let ieeeAuthors = authors.map(name => {
          let parts = name.split(' ').filter(p => p.length > 0);
          if (parts.length > 1) {
            let last = parts[parts.length - 1];
            let first = parts[0].charAt(0) + '.';
            return `${first} ${last}`;
          }
          return name;
        }).join(', ');
        cite = `[1] ${ieeeAuthors}, "${title}," Dept. of ${course}, Clarendon College, Roxas, Philippines, ${year}. Available: ${pageUrl}`;
        break;
    }
    citationText.value = cite;
  }

  function showModal() {
    modal.classList.remove('hidden');
    setTimeout(() => {
      modal.classList.remove('opacity-0');
      modalBox.classList.remove('scale-95');
    }, 10);
    formatCitation(currentStyle);
  }

  function hideModal() {
    modal.classList.add('opacity-0');
    modalBox.classList.add('scale-95');
    setTimeout(() => {
      modal.classList.add('hidden');
    }, 200);
  }

  openBtn?.addEventListener('click', showModal);
  closeBtn?.addEventListener('click', hideModal);
  cancelBtn?.addEventListener('click', hideModal);

  styleBtns.forEach(btn => {
    btn.addEventListener('click', function() {
      styleBtns.forEach(b => {
        b.classList.remove('bg-white', 'text-brand-700', 'shadow-xs', 'font-bold');
        b.classList.add('text-slate-600', 'font-semibold');
      });
      this.classList.add('bg-white', 'text-brand-700', 'shadow-xs', 'font-bold');
      this.classList.remove('text-slate-600', 'font-semibold');
      currentStyle = this.getAttribute('data-style');
      formatCitation(currentStyle);
    });
  });

  copyBtn?.addEventListener('click', function() {
    navigator.clipboard.writeText(citationText.value).then(() => {
      alert_toast('Citation copied to clipboard!', 'success');
      
      // Send AJAX increment request
      fetch(_base_url_ + 'copy_increment_counter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(archiveId)}&increment=1`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success' && data.copy_count !== undefined) {
          if (liveCopyCounter) liveCopyCounter.textContent = data.copy_count;
        }
      })
      .catch(err => console.error(err));

    }).catch(err => {
      alert_toast('Failed to copy automatically. Please select text manually.', 'error');
    });
  });
});

function retrieveFromPreview(id, code) {
  confirm_modal({
    title: 'Retrieve Archive',
    message: `Retrieve study <strong>[${code}]</strong> and restore it back to the active archives directory?`,
    subtext: 'The archive will be made accessible again in the active repository catalog.',
    type: 'restore',
    confirmText: 'Retrieve Archive',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=restore_archive', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Archive retrieved successfully!', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Retrieval failed', 'error');
        }
      })
      .catch(err => {
        alert_toast('Network error during retrieval', 'error');
      });
    }
  });
}

function purgeFromPreview(id, code) {
  confirm_modal({
    title: 'Permanent Purge Warning',
    message: `Are you sure you want to permanently delete archive <strong>[${code}]</strong>?`,
    subtext: 'This will permanently delete this record AND erase all uploaded files (PDF & banner) from the server disk.<br><strong class="text-rose-700">THIS ACTION CANNOT BE UNDONE.</strong>',
    type: 'danger',
    confirmText: 'Permanently Purge',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=delete_archive_permanently', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast(data.msg || 'Archive permanently purged.', 'success');
          setTimeout(() => {
            window.location.href = _base_url_ + 'admin/?page=trash';
          }, 600);
        } else {
          alert_toast(data.error || 'Purge failed', 'error');
        }
      })
      .catch(err => {
        alert_toast('Network error during purge', 'error');
      });
    }
  });
}

function quickReleaseArchive(id) {
  confirm_modal({
    title: 'Release Research Archive',
    message: 'Approve and release this research study into the public catalog?',
    type: 'success',
    confirmText: 'Yes, Release Study',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=update_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}&status=1`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Study released successfully!', 'success');
          setTimeout(() => location.reload(), 700);
        } else {
          alert_toast(data.msg || 'Error releasing study', 'error');
        }
      })
      .catch(err => alert_toast('Network error', 'error'));
    }
  });
}

// Return Modal logic for View Archive
window.openReturnArchiveModalFromView = function() {
  const modal = document.getElementById('viewReturnArchiveModal');
  const box = document.getElementById('viewReturnArchiveModalBox');
  const remarks = document.getElementById('viewReturnRemarks');
  if (remarks) remarks.value = '';
  if (modal && box) {
    modal.classList.remove('hidden');
    setTimeout(() => {
      modal.classList.remove('opacity-0');
      box.classList.remove('scale-95');
      if (remarks) remarks.focus();
    }, 10);
  }
};

window.closeReturnModalFromView = function() {
  const modal = document.getElementById('viewReturnArchiveModal');
  const box = document.getElementById('viewReturnArchiveModalBox');
  if (modal && box) {
    modal.classList.add('opacity-0');
    box.classList.add('scale-95');
    setTimeout(() => modal.classList.add('hidden'), 200);
  }
};

document.addEventListener('submit', function(e) {
  if (e.target && e.target.id === 'viewReturnForm') {
    e.preventDefault();
    const remarksEl = document.getElementById('viewReturnRemarks');
    const remarks = remarksEl ? remarksEl.value.trim() : '';
    const btn = document.getElementById('viewReturnSubmitBtn');
    if (!remarks) {
      alert_toast('Please specify revision remarks for the facilitator.', 'warning');
      return;
    }
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin text-xs"></i> Returning...';
    }
    fetch(_base_url_ + 'classes/Master.php?f=evaluator_return_archive', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `archive_id=${encodeURIComponent(<?php echo $id ?>)}&remarks=${encodeURIComponent(remarks)}`
    })
    .then(res => res.json())
    .then(data => {
      if (data.status === 'success') {
        alert_toast(data.msg || 'Research returned to facilitator for revision.', 'success');
        window.closeReturnModalFromView();
        setTimeout(() => location.reload(), 700);
      } else {
        alert_toast(data.msg || 'Error returning archive', 'error');
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fa fa-paper-plane text-xs"></i> Send to Facilitator';
        }
      }
    })
    .catch(err => {
      console.error(err);
      alert_toast('Network or server error', 'error');
    });
  }
});
</script>

<?php if ($can_view_archive && $has_pdf): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
(function() {
  const pdfUrl = '<?php echo base_url ?>secure_pdf_stream.php?id=<?php echo $id ?>';
  const container = document.getElementById('protectedPdfViewerWrapper');
  const viewportArea = document.getElementById('pdfViewportArea');
  const canvas = document.getElementById('pdfCanvas');
  if (!canvas || !container || !viewportArea) return;

  const ctx = canvas.getContext('2d');
  const canvasWrapper = document.getElementById('pdfCanvasWrapper');
  const loadingState = document.getElementById('pdfLoadingState');
  const errorState = document.getElementById('pdfErrorState');
  const pageInput = document.getElementById('pdfPageInput');
  const totalPagesEl = document.getElementById('pdfTotalPages');
  const prevBtn = document.getElementById('pdfPrevPageBtn');
  const nextBtn = document.getElementById('pdfNextPageBtn');
  const zoomInBtn = document.getElementById('pdfZoomInBtn');
  const zoomOutBtn = document.getElementById('pdfZoomOutBtn');
  const fitPageBtn = document.getElementById('pdfFitPageBtn');
  const fitWidthBtn = document.getElementById('pdfFitWidthBtn');
  const resetZoomBtn = document.getElementById('pdfResetZoomBtn');
  const zoomLevelEl = document.getElementById('pdfZoomLevel');
  const headerFsBtn = document.getElementById('togglePdfFullscreenBtn');
  const toolbarFsBtn = document.getElementById('pdfToolbarFullscreenBtn');

  let pdfDoc = null;
  let currentPage = 1;
  let currentScale = 1.0;
  let fitMode = 'page'; // 'page' | 'width' | 'custom'
  let isPageRendering = false;
  let pageNumPending = null;

  if (typeof pdfjsLib !== 'undefined') {
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  }

  function updateZoomLabel() {
    if (zoomLevelEl) {
      zoomLevelEl.textContent = Math.round(currentScale * 100) + '%';
    }
  }

  function highlightActiveFitBtn() {
    if (fitPageBtn) {
      if (fitMode === 'page') {
        fitPageBtn.className = 'px-2.5 py-1 rounded-lg bg-brand-700 hover:bg-brand-600 text-white text-[11px] font-semibold transition-colors cursor-pointer';
      } else {
        fitPageBtn.className = 'px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-semibold transition-colors cursor-pointer';
      }
    }
    if (fitWidthBtn) {
      if (fitMode === 'width') {
        fitWidthBtn.className = 'px-2.5 py-1 rounded-lg bg-brand-700 hover:bg-brand-600 text-white text-[11px] font-semibold transition-colors cursor-pointer';
      } else {
        fitWidthBtn.className = 'px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-semibold transition-colors cursor-pointer';
      }
    }
  }

  function renderPage(num) {
    if (!pdfDoc) return;
    isPageRendering = true;

    pdfDoc.getPage(num).then(function(page) {
      const pixelRatio = window.devicePixelRatio || 1;
      const viewport = page.getViewport({ scale: currentScale });

      canvas.width = Math.floor(viewport.width * pixelRatio);
      canvas.height = Math.floor(viewport.height * pixelRatio);
      canvas.style.width = Math.floor(viewport.width) + 'px';
      canvas.style.height = Math.floor(viewport.height) + 'px';

      const renderContext = {
        canvasContext: ctx,
        transform: [pixelRatio, 0, 0, pixelRatio, 0, 0],
        viewport: viewport
      };

      const renderTask = page.render(renderContext);

      renderTask.promise.then(function() {
        isPageRendering = false;
        if (loadingState) loadingState.classList.add('hidden');
        if (canvasWrapper) canvasWrapper.classList.remove('hidden');

        if (pageNumPending !== null) {
          renderPage(pageNumPending);
          pageNumPending = null;
        }
      });

      if (pageInput) pageInput.value = num;
      if (prevBtn) prevBtn.disabled = (num <= 1);
      if (nextBtn) nextBtn.disabled = (num >= pdfDoc.numPages);
      updateZoomLabel();
      highlightActiveFitBtn();
    }).catch(function(err) {
      console.error('Error rendering page:', err);
      isPageRendering = false;
    });
  }

  function queueRenderPage(num) {
    if (isPageRendering) {
      pageNumPending = num;
    } else {
      renderPage(num);
    }
  }

  function onPrevPage() {
    if (currentPage <= 1) return;
    currentPage--;
    queueRenderPage(currentPage);
  }

  function onNextPage() {
    if (!pdfDoc || currentPage >= pdfDoc.numPages) return;
    currentPage++;
    queueRenderPage(currentPage);
  }

  function fitToPage() {
    if (!pdfDoc) return;
    pdfDoc.getPage(currentPage).then(function(page) {
      const availW = Math.max(280, (viewportArea.clientWidth || 800) - 36);
      const availH = Math.max(280, (viewportArea.clientHeight || 600) - 36);
      const unscaledViewport = page.getViewport({ scale: 1.0 });
      if (availW > 0 && availH > 0 && unscaledViewport.width > 0 && unscaledViewport.height > 0) {
        const scaleW = availW / unscaledViewport.width;
        const scaleH = availH / unscaledViewport.height;
        currentScale = Math.max(0.3, Math.min(3.0, Math.min(scaleW, scaleH)));
        fitMode = 'page';
        highlightActiveFitBtn();
        queueRenderPage(currentPage);
      }
    });
  }

  function fitToWidth() {
    if (!pdfDoc) return;
    pdfDoc.getPage(currentPage).then(function(page) {
      const availW = Math.max(280, (viewportArea.clientWidth || 800) - 44);
      const unscaledViewport = page.getViewport({ scale: 1.0 });
      if (availW > 0 && unscaledViewport.width > 0) {
        currentScale = Math.max(0.3, Math.min(3.0, availW / unscaledViewport.width));
        fitMode = 'width';
        highlightActiveFitBtn();
        queueRenderPage(currentPage);
      }
    });
  }

  // Load Document
  if (typeof pdfjsLib !== 'undefined') {
    const loadingTask = pdfjsLib.getDocument({
      url: pdfUrl,
      withCredentials: true
    });

    loadingTask.promise.then(function(loadedPdf) {
      pdfDoc = loadedPdf;
      if (totalPagesEl) totalPagesEl.textContent = pdfDoc.numPages;
      if (pageInput) pageInput.max = pdfDoc.numPages;
      
      // Auto fit page initially
      fitToPage();
    }).catch(function(error) {
      console.error('Protected PDF Load Error:', error);
      if (loadingState) loadingState.classList.add('hidden');
      if (errorState) errorState.classList.remove('hidden');
    });
  }

  // Navigation listeners
  if (prevBtn) prevBtn.addEventListener('click', onPrevPage);
  if (nextBtn) nextBtn.addEventListener('click', onNextPage);

  if (pageInput) {
    pageInput.addEventListener('change', function() {
      let val = parseInt(this.value);
      if (isNaN(val) || val < 1) val = 1;
      if (pdfDoc && val > pdfDoc.numPages) val = pdfDoc.numPages;
      currentPage = val;
      queueRenderPage(currentPage);
    });
  }

  // Zoom listeners
  if (zoomInBtn) {
    zoomInBtn.addEventListener('click', function() {
      if (currentScale < 3.0) {
        currentScale = Math.min(3.0, currentScale + 0.15);
        fitMode = 'custom';
        highlightActiveFitBtn();
        queueRenderPage(currentPage);
      }
    });
  }

  if (zoomOutBtn) {
    zoomOutBtn.addEventListener('click', function() {
      if (currentScale > 0.3) {
        currentScale = Math.max(0.3, currentScale - 0.15);
        fitMode = 'custom';
        highlightActiveFitBtn();
        queueRenderPage(currentPage);
      }
    });
  }

  if (fitPageBtn) fitPageBtn.addEventListener('click', fitToPage);
  if (fitWidthBtn) fitWidthBtn.addEventListener('click', fitToWidth);

  if (resetZoomBtn) {
    resetZoomBtn.addEventListener('click', function() {
      currentScale = 1.0;
      fitMode = 'custom';
      highlightActiveFitBtn();
      queueRenderPage(currentPage);
    });
  }

  // Fullscreen Handler
  function toggleFullscreen() {
    const isFs = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement);
    if (!isFs) {
      if (container.requestFullscreen) {
        container.requestFullscreen();
      } else if (container.webkitRequestFullscreen) {
        container.webkitRequestFullscreen();
      } else if (container.mozRequestFullScreen) {
        container.mozRequestFullScreen();
      }
    } else {
      if (document.exitFullscreen) {
        document.exitFullscreen();
      } else if (document.webkitExitFullscreen) {
        document.webkitExitFullscreen();
      } else if (document.mozCancelFullScreen) {
        document.mozCancelFullScreen();
      }
    }
  }

  if (headerFsBtn) headerFsBtn.addEventListener('click', toggleFullscreen);
  if (toolbarFsBtn) toolbarFsBtn.addEventListener('click', toggleFullscreen);

  function updateFullscreenUI() {
    const isFs = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement);
    
    const icons = [document.getElementById('pdfToolbarFsIcon'), document.getElementById('togglePdfFullscreenIcon')];
    const texts = [document.getElementById('pdfToolbarFsText'), document.getElementById('togglePdfFullscreenText')];
    
    icons.forEach(icon => {
      if (icon) icon.className = isFs ? 'fa fa-compress text-xs' : 'fa fa-expand text-xs';
    });
    texts.forEach(text => {
      if (text) text.textContent = isFs ? 'Exit Fullscreen' : 'Fullscreen';
    });

    // Wait for screen reflow then recalculate scale to fill screen perfectly
    setTimeout(() => {
      if (isFs) {
        fitToPage();
      } else {
        if (fitMode === 'width') {
          fitToWidth();
        } else {
          fitToPage();
        }
      }
    }, 120);
  }

  document.addEventListener('fullscreenchange', updateFullscreenUI);
  document.addEventListener('webkitfullscreenchange', updateFullscreenUI);
  document.addEventListener('mozfullscreenchange', updateFullscreenUI);

  // Resize / Chrome Browser Zoom Listener (Responsive adaptation)
  let resizeTimer = null;
  window.addEventListener('resize', function() {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
      if (fitMode === 'page') {
        fitToPage();
      } else if (fitMode === 'width') {
        fitToWidth();
      } else {
        queueRenderPage(currentPage);
      }
    }, 120);
  });

  // Protection against text copying, context-menu saving, and browser shortcuts
  function blockAction(e, reason) {
    e.preventDefault();
    e.stopPropagation();
    if (typeof alert_toast === 'function') {
      alert_toast(reason || 'Content protection active: Copying and downloading are restricted.', 'warning');
    }
    return false;
  }

  if (container) {
    container.addEventListener('contextmenu', function(e) {
      blockAction(e, 'Right-click is disabled on protected manuscripts.');
    });

    container.addEventListener('dragstart', function(e) {
      e.preventDefault();
    });

    container.addEventListener('copy', function(e) {
      blockAction(e, 'Text copy is restricted for institutional manuscripts.');
    });

    container.addEventListener('cut', function(e) {
      blockAction(e, 'Action restricted.');
    });

    window.addEventListener('keydown', function(e) {
      const isModifier = (e.ctrlKey || e.metaKey);
      if (isModifier) {
        const key = e.key.toLowerCase();
        if (key === 'c' || key === 'p' || key === 's' || key === 'u') {
          const rect = container.getBoundingClientRect();
          const inView = (rect.top < window.innerHeight && rect.bottom > 0);
          if (inView || document.fullscreenElement === container) {
            blockAction(e, 'Copy, Save, and Print shortcuts are disabled.');
          }
        }
      }

      if (e.key === 'F12' && document.fullscreenElement === container) {
        blockAction(e, 'Developer tools shortcut disabled.');
      }

      if (container.matches(':hover') || document.fullscreenElement === container) {
        if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
          e.preventDefault();
          onPrevPage();
        } else if (e.key === 'ArrowRight' || e.key === 'PageDown') {
          e.preventDefault();
          onNextPage();
        }
      }
    });
  }
})();
</script>

<style>
/* Responsive Fullscreen Mode for Protected Reader */
#protectedPdfViewerWrapper:fullscreen,
#protectedPdfViewerWrapper:-webkit-full-screen,
#protectedPdfViewerWrapper:-moz-full-screen {
  width: 100vw !important;
  height: 100vh !important;
  max-width: 100vw !important;
  max-height: 100vh !important;
  border-radius: 0 !important;
  border: none !important;
  margin: 0 !important;
  padding: 0 !important;
  display: flex !important;
  flex-direction: column !important;
  background: #020617 !important;
  z-index: 999999 !important;
}

#protectedPdfViewerWrapper:fullscreen #pdfViewportArea,
#protectedPdfViewerWrapper:-webkit-full-screen #pdfViewportArea,
#protectedPdfViewerWrapper:-moz-full-screen #pdfViewportArea {
  flex: 1 1 0% !important;
  height: 100% !important;
  max-height: none !important;
  min-height: 0 !important;
  width: 100% !important;
  padding: 1rem !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
}

#protectedPdfViewerWrapper:fullscreen #pdfCanvasWrapper,
#protectedPdfViewerWrapper:-webkit-full-screen #pdfCanvasWrapper,
#protectedPdfViewerWrapper:-moz-full-screen #pdfCanvasWrapper {
  margin: auto !important;
}

/* Anti-print protection for protected viewer */
@media print {
  #protectedPdfViewerWrapper,
  #pdfCanvasWrapper,
  #pdfCanvas {
    display: none !important;
    visibility: hidden !important;
  }
}
</style>
<?php endif; ?>

