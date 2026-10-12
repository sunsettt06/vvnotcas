<?php
// Initial search parameters
$initial_kw = isset($_GET['kw']) ? trim($_GET['kw']) : 'Technology';
if ($initial_kw === '') {
    $initial_kw = 'Technology';
}

$initial_course = isset($_GET['course_id']) && is_numeric($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$initial_dept = isset($_GET['dept_id']) && is_numeric($_GET['dept_id']) ? intval($_GET['dept_id']) : 0;
$initial_year = isset($_GET['year']) && is_numeric($_GET['year']) ? intval($_GET['year']) : 0;

// Fetch departments, courses, and years for dropdown filters
$depts_res = $conn->query("SELECT id, name FROM department_list WHERE status = 1 ORDER BY name ASC");
$courses_res = $conn->query("SELECT id, name, description FROM course_list WHERE status = 1 ORDER BY name ASC");
$years_res = $conn->query("SELECT DISTINCT year FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0 ORDER BY year DESC");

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
$can_open_study = ($can_view_archive || $security_mode !== '3');
?>

<!-- Vis.js Network Library (Local + CDN fallback) -->
<script src="<?php echo base_url ?>inc/vis-network.min.js"></script>
<script>
  if (typeof vis === 'undefined') {
    document.write('<script src="https://unpkg.com/vis-network@10.1.2/standalone/umd/vis-network.min.js"><\/script>');
  }
</script>

<div class="bg-slate-100/60 border-b border-slate-200 py-6 sm:py-8">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    
    <!-- Breadcrumbs -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 mb-3">
      <a href="<?php echo base_url ?>" class="hover:text-brand-600 transition-colors">Home</a>
      <i class="fa fa-chevron-right text-[8px] opacity-60"></i>
      <a href="<?php echo base_url ?>?page=projects" class="hover:text-brand-600 transition-colors">Repository</a>
      <i class="fa fa-chevron-right text-[8px] opacity-60"></i>
      <span class="text-slate-800 font-semibold">Keyword Mapping</span>
    </nav>

    <!-- Header Content -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-800 border border-brand-200/80 mb-2.5 shadow-sm">
          <i class="fa fa-diagram-project text-brand-600"></i>
          <span>Interactive Knowledge Network</span>
        </div>
        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight">
          Research Keyword Mapping & Connected Studies
        </h1>
        <p class="text-sm sm:text-base text-slate-600 max-w-3xl mt-1.5 leading-relaxed">
          Explore conceptual relationships, research themes, and interconnected undergraduate studies visually. Search any topic to reveal how methodologies, degree programs, and academic studies connect.
        </p>
      </div>

      <div class="flex items-center gap-2 self-start md:self-auto">
        <button id="btnExportImage" title="Download map as high-resolution PNG image" 
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:border-brand-300 hover:text-brand-700 hover:bg-brand-50 transition-all shadow-sm">
          <i class="fa fa-camera text-slate-500"></i>
          <span>Export Map</span>
        </button>
        <button id="btnShareMap" title="Copy link to this keyword map" 
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:border-brand-300 hover:text-brand-700 hover:bg-brand-50 transition-all shadow-sm">
          <i class="fa fa-share-nodes text-slate-500"></i>
          <span>Share</span>
        </button>
      </div>
    </div>

  </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

  <!-- Search & Filter Control Bar -->
  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 relative">
    <form id="kwSearchForm" class="space-y-4" onsubmit="event.preventDefault(); triggerSearch();">
      
      <!-- Primary Keyword Input with Live Autosuggest Dropdown -->
      <div class="relative flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
        <div class="relative flex-grow">
          <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
            <i class="fa fa-search text-sm"></i>
          </div>
          <input type="text" id="kwInput" value="<?php echo htmlspecialchars($initial_kw) ?>" 
                 placeholder="Search research topic, methodology, or study title (e.g. Technology, SDLC, Pharmacare, Health...)"
                 autocomplete="off"
                 class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all font-medium">
          <button type="button" id="kwClearBtn" class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
            <i class="fa fa-times-circle text-sm"></i>
          </button>

          <!-- Live Search Suggestions & Possible Results Dropdown -->
          <div id="searchSuggestionsDropdown" class="hidden absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl border border-slate-200/90 shadow-2xl z-50 overflow-hidden divide-y divide-slate-100 max-h-[460px] overflow-y-auto">
            <!-- Dynamically populated via JS -->
          </div>
        </div>

        <button type="submit" 
                class="px-6 py-2.5 rounded-xl bg-brand-700 hover:bg-brand-800 active:bg-brand-900 text-white font-semibold text-xs sm:text-sm shadow-sm transition-all flex items-center justify-center gap-2 whitespace-nowrap">
          <i class="fa fa-diagram-project text-xs"></i>
          <span>Map Connections</span>
        </button>
      </div>

      <!-- Quick Filter Selectors & Layout Mode -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1 border-t border-slate-100">
        <div>
          <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Academic Department</label>
          <select id="filterDept" onchange="triggerSearch();" 
                  class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs text-slate-700 focus:ring-brand-500 focus:border-brand-500 bg-white">
            <option value="0">All Departments</option>
            <?php while ($d = $depts_res->fetch_assoc()): ?>
              <option value="<?php echo $d['id'] ?>" <?php echo $initial_dept == $d['id'] ? 'selected' : '' ?>>
                <?php echo htmlspecialchars($d['name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Degree Program</label>
          <select id="filterCourse" onchange="triggerSearch();" 
                  class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs text-slate-700 focus:ring-brand-500 focus:border-brand-500 bg-white">
            <option value="0">All Degree Programs</option>
            <?php while ($c = $courses_res->fetch_assoc()): ?>
              <option value="<?php echo $c['id'] ?>" <?php echo $initial_course == $c['id'] ? 'selected' : '' ?>>
                <?php echo htmlspecialchars($c['name']) ?> - <?php echo htmlspecialchars($c['description']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Publication Year</label>
          <select id="filterYear" onchange="triggerSearch();" 
                  class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs text-slate-700 focus:ring-brand-500 focus:border-brand-500 bg-white">
            <option value="0">All Years</option>
            <?php while ($y = $years_res->fetch_assoc()): ?>
              <option value="<?php echo $y['year'] ?>" <?php echo $initial_year == $y['year'] ? 'selected' : '' ?>>
                Class of <?php echo htmlspecialchars($y['year']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Layout Presentation</label>
          <select id="filterLayout" onchange="switchLayout(this.value);" 
                  class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs text-slate-700 focus:ring-brand-500 focus:border-brand-500 bg-white font-medium">
            <option value="force">Curved Concept Network</option>
            <option value="hierarchical_ud">Hierarchical Mind Map (Top &darr; Down)</option>
            <option value="hierarchical_lr">Hierarchical Flow (Left &rarr; Right)</option>
          </select>
        </div>
      </div>

      <!-- Suggested & Popular Keyword Pills -->
      <div class="pt-2 flex flex-wrap items-center gap-1.5 text-xs">
        <span class="text-slate-400 font-medium mr-1 flex items-center gap-1 text-[11px]">
          <i class="fa fa-tags text-[10px]"></i> Popular Concepts:
        </span>
        <div id="popularPillsContainer" class="flex flex-wrap items-center gap-1.5">
          <!-- Populated dynamically via JS -->
        </div>
      </div>

    </form>
  </div>

  <!-- Interactive Network Map Canvas Area -->
  <div class="relative bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    
    <!-- Canvas Top Header Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 sm:px-6 py-3.5 border-b border-slate-200/80 bg-slate-50/70">
      
      <div class="flex items-center gap-3">
        <div class="flex items-center gap-2">
          <span class="relative flex h-2.5 w-2.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-brand-600"></span>
          </span>
          <span class="text-xs font-bold text-slate-800">
            Current Focus: <span id="lblActiveKw" class="text-brand-700 underline font-extrabold"><?php echo htmlspecialchars($initial_kw) ?></span>
          </span>
        </div>
        <span class="hidden sm:inline-block text-slate-300">&bull;</span>
        <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500">
          <span id="badgeNodeCount" class="font-semibold text-slate-700">0 Nodes</span>
          <span>&bull;</span>
          <span id="badgeEdgeCount" class="font-semibold text-slate-700">0 Links</span>
        </div>
      </div>

      <!-- Floating Toolbar Controls -->
      <div class="flex items-center gap-1 sm:gap-1.5">
        <button type="button" id="btnZoomIn" title="Zoom In" 
                class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center justify-center text-xs transition-colors shadow-2xs">
          <i class="fa fa-plus"></i>
        </button>
        <button type="button" id="btnZoomOut" title="Zoom Out" 
                class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center justify-center text-xs transition-colors shadow-2xs">
          <i class="fa fa-minus"></i>
        </button>
        <button type="button" id="btnFitMap" title="Center / Fit All Nodes" 
                class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center justify-center text-xs transition-colors shadow-2xs">
          <i class="fa fa-expand"></i>
        </button>
        <button type="button" id="btnTogglePhysics" title="Freeze / Stabilize Node Positions" 
                class="px-2.5 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center gap-1 text-xs font-medium transition-colors shadow-2xs">
          <i class="fa fa-lock text-[10px]"></i>
          <span class="hidden md:inline text-[11px]" id="txtPhysics">Freeze</span>
        </button>
        <button type="button" id="btnResetView" title="Reset Camera View" 
                class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center justify-center text-xs transition-colors shadow-2xs">
          <i class="fa fa-rotate-left"></i>
        </button>
      </div>

    </div>

    <!-- The Vis-Network Container -->
    <div class="relative w-full">
      <div id="visNetworkContainer" class="w-full h-[520px] sm:h-[620px] lg:h-[680px] bg-[#fafbfd] cursor-grab active:cursor-grabbing outline-none"></div>

      <!-- Loading Overlay -->
      <div id="graphLoader" class="absolute inset-0 bg-white/80 backdrop-blur-xs flex flex-col items-center justify-center gap-3 z-10 transition-opacity duration-200">
        <div class="w-10 h-10 border-3 border-brand-200 border-t-brand-700 rounded-full animate-spin"></div>
        <p class="text-xs font-semibold text-slate-600">Generating Concept Mapping & Interconnections...</p>
      </div>

      <!-- No Matches Overlay -->
      <div id="graphEmpty" class="hidden absolute inset-0 bg-white/95 flex flex-col items-center justify-center p-6 text-center z-10">
        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl mb-4">
          <i class="fa fa-circle-nodes"></i>
        </div>
        <h3 class="text-base font-bold text-slate-800 mb-1">No Connected Research Found</h3>
        <p class="text-xs text-slate-500 max-w-sm mb-5 leading-relaxed">
          We could not find any archived theses or capstone papers matching <strong id="txtEmptyKw" class="text-slate-800"></strong> with the current filters.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-2">
          <button type="button" onclick="setKeyword('Technology')" class="px-3.5 py-1.5 rounded-lg bg-brand-50 text-brand-700 text-xs font-semibold hover:bg-brand-100">
            Explore "Technology"
          </button>
          <button type="button" onclick="setKeyword('SDLC')" class="px-3.5 py-1.5 rounded-lg bg-brand-50 text-brand-700 text-xs font-semibold hover:bg-brand-100">
            Explore "SDLC"
          </button>
          <button type="button" onclick="setKeyword('Management')" class="px-3.5 py-1.5 rounded-lg bg-brand-50 text-brand-700 text-xs font-semibold hover:bg-brand-100">
            Explore "Management"
          </button>
        </div>
      </div>

      <!-- Legend Pill Box (matching user's color palette) -->
      <div class="absolute bottom-3 left-3 right-3 sm:right-auto bg-white/90 backdrop-blur-md border border-slate-200/90 rounded-xl px-3 py-2 shadow-sm z-10 flex flex-wrap items-center gap-2 sm:gap-4 text-[11px] text-slate-600">
        <span class="font-bold text-slate-400 uppercase tracking-wider text-[10px]">Legend:</span>
        <div class="flex items-center gap-1.5">
          <span class="w-3 h-3 rounded-full bg-[#1e1b4b] border border-[#312e81]"></span>
          <span class="font-medium text-slate-700">Central Topic</span>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="w-3 h-3 rounded-full bg-[#3b50c4] border border-[#2b3ca3]"></span>
          <span class="font-medium text-slate-700">Themes & Methods</span>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="w-3 h-3 rounded-full bg-[#5c67f2] border border-[#4338ca]"></span>
          <span class="font-medium text-slate-700">Theses & Studies</span>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="w-3 h-3 rounded-full bg-[#818cf8] border border-[#6366f1]"></span>
          <span class="font-medium text-slate-700">Degree Programs</span>
        </div>
      </div>

      <!-- Quick Hint Tag -->
      <div class="hidden md:flex absolute top-3 right-3 bg-white/85 backdrop-blur-md border border-slate-200 rounded-lg px-2.5 py-1 text-[11px] text-slate-500 items-center gap-1.5 z-10 shadow-2xs pointer-events-none">
        <i class="fa fa-hand-pointer text-brand-600 text-[10px]"></i>
        <span>Click any node to view connected studies</span>
      </div>

    </div>

    <!-- Slide-over / Modal Detail Inspector for clicked node -->
    <div id="nodeInspector" class="hidden absolute top-0 right-0 bottom-0 w-full sm:w-[480px] lg:w-[520px] bg-white border-l border-slate-200 shadow-2xl z-30 flex flex-col transform transition-transform duration-200">
      
      <!-- Inspector Header -->
      <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 bg-slate-50/80">
        <div class="flex items-center gap-2">
          <span id="inspectBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-brand-100 text-brand-800">
            Study Detail
          </span>
        </div>
        <button type="button" onclick="closeInspector();" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 flex items-center justify-center transition-colors">
          <i class="fa fa-times text-xs"></i>
        </button>
      </div>

      <!-- Inspector Body -->
      <div id="inspectContent" class="flex-grow overflow-y-auto p-5 space-y-4">
        <!-- Injected via JavaScript -->
      </div>

      <!-- Inspector Footer Actions -->
      <div id="inspectFooter" class="p-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between gap-2">
        <!-- Injected via JavaScript -->
      </div>

    </div>

  </div>

  <!-- Connected Studies Section (Responsive Grid below map) -->
  <div class="space-y-4">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
          <i class="fa fa-book-bookmark text-brand-600 text-base"></i>
          <span>Connected Theses & Capstone Studies</span>
          <span id="connectedCountBadge" class="ml-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 border border-brand-200">
            0 Studies
          </span>
        </h2>
        <p class="text-xs text-slate-500 mt-0.5">
          Academic archives directly related to <strong class="text-slate-800" id="lblConnectedKw">the active keyword</strong>.
        </p>
      </div>

      <div class="flex items-center gap-2 text-xs">
        <span class="text-slate-400">Sort:</span>
        <button type="button" onclick="sortStudies('year')" id="btnSortYear" class="px-2.5 py-1 rounded-lg bg-slate-100 font-semibold text-slate-700 hover:bg-slate-200">
          Year
        </button>
        <button type="button" onclick="sortStudies('title')" id="btnSortTitle" class="px-2.5 py-1 rounded-lg bg-transparent font-medium text-slate-500 hover:bg-slate-100">
          Title
        </button>
      </div>
    </div>

    <!-- Studies Cards Container -->
    <div id="studiesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <!-- Populated via JavaScript -->
    </div>

    <!-- Empty State for Studies Grid -->
    <div id="studiesEmptyGrid" class="hidden bg-white rounded-2xl border border-slate-200 p-8 text-center">
      <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl mx-auto mb-3">
        <i class="fa fa-folder-open"></i>
      </div>
      <h4 class="text-sm font-bold text-slate-800">No matching studies found</h4>
      <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Try clearing your filters or picking another keyword from the popular themes above.</p>
    </div>

  </div>

</div>

<!-- In-Page Quick View Study Modal -->
<div id="studyQuickModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6 transition-all duration-200">
  <div class="relative bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-2xl w-full max-w-3xl overflow-hidden my-auto max-h-[92vh] flex flex-col animate-in fade-in zoom-in-95 duration-150">
    
    <!-- Modal Header -->
    <div class="px-5 sm:px-7 py-4 border-b border-slate-200 bg-slate-50/80 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-brand-50 text-brand-700 border border-brand-200">
          <i class="fa fa-book-bookmark text-[11px]"></i>
          <span id="modalCourseBadge">BSIS</span>
        </span>
        <span id="modalArchiveCode" class="font-mono text-xs text-slate-500 bg-slate-200/70 px-2 py-0.5 rounded">
          2025030001
        </span>
        <span id="modalYearBadge" class="text-xs font-bold text-slate-400">
          2024
        </span>
      </div>
      <button type="button" onclick="closeStudyModal()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center text-sm transition-colors">
        <i class="fa fa-times"></i>
      </button>
    </div>

    <!-- Modal Scrollable Content -->
    <div class="p-5 sm:p-7 overflow-y-auto space-y-6 flex-grow">
      
      <!-- Title -->
      <div>
        <h2 id="modalStudyTitle" class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-snug tracking-tight">
          Study Title
        </h2>
        <p id="modalDeptName" class="text-xs font-semibold text-slate-500 mt-1 flex items-center gap-1.5">
          <i class="fa fa-graduation-cap text-brand-600"></i>
          <span>Department of Information Systems</span>
        </p>
      </div>

      <!-- Authors & Adviser -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80">
          <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5 flex items-center gap-1.5">
            <i class="fa fa-user-graduate text-slate-500 text-xs"></i>
            <span>Researchers & Authors</span>
          </h4>
          <p id="modalAuthors" class="text-xs sm:text-sm font-semibold text-slate-800 leading-relaxed">
            Author Name
          </p>
        </div>

        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80">
          <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5 flex items-center gap-1.5">
            <i class="fa fa-chalkboard-user text-slate-500 text-xs"></i>
            <span>Research Adviser</span>
          </h4>
          <p id="modalFacilitator" class="text-xs sm:text-sm font-semibold text-slate-800 leading-relaxed">
            Faculty Adviser
          </p>
        </div>
      </div>

      <!-- Executive Abstract -->
      <div>
        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-1.5">
          <i class="fa fa-file-lines text-brand-600"></i>
          <span>Executive Abstract</span>
        </h4>
        <div id="modalAbstract" class="text-xs sm:text-sm text-slate-700 leading-relaxed space-y-3 bg-white p-4 rounded-2xl border border-slate-200/80 max-h-60 overflow-y-auto text-justify">
          Abstract content...
        </div>
      </div>

      <!-- Standardized Citation Generator Tabs -->
      <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-3">
        <div class="flex items-center justify-between">
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
            <i class="fa fa-quote-left text-brand-600 text-[11px]"></i>
            <span>Standardized Academic Citation</span>
          </h4>
          <span class="text-[11px] text-slate-400">Institutional Reference Standard</span>
        </div>
        
        <!-- Format Tabs -->
        <div class="flex items-center gap-1 border-b border-slate-200 pb-2">
          <button type="button" onclick="switchCitationTab('apa')" id="tabBtn_apa" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-white text-brand-700 shadow-2xs border border-slate-200">APA 7th</button>
          <button type="button" onclick="switchCitationTab('mla')" id="tabBtn_mla" class="px-2.5 py-1 rounded-lg text-xs font-medium text-slate-500 hover:text-slate-800">MLA 9th</button>
          <button type="button" onclick="switchCitationTab('chicago')" id="tabBtn_chicago" class="px-2.5 py-1 rounded-lg text-xs font-medium text-slate-500 hover:text-slate-800">Chicago</button>
          <button type="button" onclick="switchCitationTab('ieee')" id="tabBtn_ieee" class="px-2.5 py-1 rounded-lg text-xs font-medium text-slate-500 hover:text-slate-800">IEEE</button>
        </div>

        <div class="relative bg-white rounded-xl p-3 border border-slate-200 font-mono text-[11px] sm:text-xs text-slate-800 leading-relaxed">
          <div id="modalCitationText">Citation string...</div>
          <button type="button" onclick="copyCurrentCitation()" class="mt-2 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-brand-700 text-white text-[11px] font-semibold transition-colors shadow-2xs">
            <i class="fa fa-copy text-[10px]"></i>
            <span id="btnCopyCitationTxt">Copy Citation</span>
          </button>
        </div>
      </div>

      <!-- Keywords Tags -->
      <div>
        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Subject Classifications & Keywords</h4>
        <div id="modalKeywords" class="flex flex-wrap gap-1.5">
          <!-- Keyword tags -->
        </div>
      </div>

    </div>

    <!-- Modal Action Footer -->
    <div class="px-5 sm:px-7 py-4 border-t border-slate-200 bg-slate-50/80 flex flex-wrap items-center justify-between gap-3">
      <button type="button" onclick="focusStudyFromModal()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 transition-colors">
        <i class="fa fa-crosshairs text-brand-600"></i>
        <span>Focus on Interactive Map</span>
      </button>

      <div class="flex items-center gap-2">
        <button type="button" onclick="closeStudyModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200/60 transition-colors">
          Close
        </button>
        <a id="modalFullPageBtn" href="#" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl text-xs font-bold text-white bg-brand-700 hover:bg-brand-800 shadow-sm transition-all">
          <span>Open Full Research Page</span>
          <i class="fa fa-arrow-right text-[10px]"></i>
        </a>
      </div>
    </div>

  </div>
</div>

<!-- Interactive Client-side Script -->
<script>
  // State variables
  const canViewArchive = <?php echo ($can_view_archive ? 'true' : 'false') ?>;
  const canOpenStudy = <?php echo ($can_open_study ? 'true' : 'false') ?>;
  let currentKeyword = "<?php echo addslashes($initial_kw) ?>";
  let network = null;
  let networkData = { nodes: new vis.DataSet([]), edges: new vis.DataSet([]) };
  let currentRawData = null;
  let isPhysicsFrozen = false;
  let currentLayout = "force";
  let activeSelectedNodeId = null;

  // Active study modal state
  let currentModalStudyId = null;
  let currentModalCitations = {};
  let currentActiveCitationFormat = 'apa';

  // Search debounce timer
  let searchDebounceTimer = null;

  // On page load
  document.addEventListener('DOMContentLoaded', function() {
    initVisNetwork();
    fetchKeywordMap(currentKeyword);

    // Bind search form input clear button & live autocomplete
    const kwInput = document.getElementById('kwInput');
    const kwClear = document.getElementById('kwClearBtn');
    const suggestionsDropdown = document.getElementById('searchSuggestionsDropdown');

    kwInput.addEventListener('input', function() {
      const val = this.value.trim();
      if (val.length > 0) {
        kwClear.classList.remove('hidden');
      } else {
        kwClear.classList.add('hidden');
      }

      // Trigger live suggestion autocomplete
      clearTimeout(searchDebounceTimer);
      if (val.length >= 2) {
        searchDebounceTimer = setTimeout(() => {
          fetchLiveSuggestions(val);
        }, 220);
      } else {
        suggestionsDropdown.classList.add('hidden');
      }
    });

    if (kwInput.value.trim().length > 0) {
      kwClear.classList.remove('hidden');
    }

    kwClear.addEventListener('click', function() {
      kwInput.value = '';
      kwClear.classList.add('hidden');
      suggestionsDropdown.classList.add('hidden');
      kwInput.focus();
    });

    // Close suggestions on outside click
    document.addEventListener('click', function(e) {
      if (!document.getElementById('kwSearchForm').contains(e.target)) {
        suggestionsDropdown.classList.add('hidden');
      }
    });

    // Close suggestions on Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        suggestionsDropdown.classList.add('hidden');
        closeStudyModal();
      }
    });

    // Toolbar buttons
    document.getElementById('btnZoomIn').addEventListener('click', () => {
      if (!network) return;
      const scale = network.getScale();
      network.moveTo({ scale: scale * 1.25, animation: { duration: 300 } });
    });

    document.getElementById('btnZoomOut').addEventListener('click', () => {
      if (!network) return;
      const scale = network.getScale();
      network.moveTo({ scale: scale * 0.8, animation: { duration: 300 } });
    });

    document.getElementById('btnFitMap').addEventListener('click', () => {
      if (!network) return;
      network.fit({ animation: { duration: 450, easingFunction: 'easeInOutQuad' } });
    });

    document.getElementById('btnResetView').addEventListener('click', () => {
      if (!network) return;
      network.fit({ animation: { duration: 400 } });
      closeInspector();
    });

    document.getElementById('btnTogglePhysics').addEventListener('click', togglePhysics);

    document.getElementById('btnExportImage').addEventListener('click', exportMapAsImage);
    document.getElementById('btnShareMap').addEventListener('click', shareCurrentMap);
  });

  // Fetch Live Autocomplete Suggestions
  function fetchLiveSuggestions(term) {
    const dropdown = document.getElementById('searchSuggestionsDropdown');
    fetch(`<?php echo base_url ?>keyword_mapping_api.php?action=suggest&term=${encodeURIComponent(term)}`)
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          renderSuggestionsDropdown(data);
        }
      })
      .catch(err => console.error('Error fetching suggestions:', err));
  }

  // Render Autocomplete Dropdown with Matching Topics & Direct Studies
  function renderSuggestionsDropdown(data) {
    const dropdown = document.getElementById('searchSuggestionsDropdown');
    dropdown.innerHTML = '';

    const hasKws = data.matching_keywords && data.matching_keywords.length > 0;
    const hasStudies = data.matching_studies && data.matching_studies.length > 0;

    if (!hasKws && !hasStudies) {
      dropdown.innerHTML = `
        <div class="p-4 text-center text-xs text-slate-500">
          <i class="fa fa-circle-info text-slate-400 mb-1 block text-base"></i>
          No research topics or studies matching "<strong>${escapeHtml(data.term)}</strong>".
        </div>
      `;
      dropdown.classList.remove('hidden');
      return;
    }

    let html = '';

    // 1. Matching Keywords Section
    if (hasKws) {
      html += `
        <div class="p-3 bg-slate-50/70">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-1.5">
            <i class="fa fa-tags text-brand-600"></i>
            <span>Matching Research Topics & Themes</span>
          </div>
          <div class="flex flex-wrap gap-1.5">
            ${data.matching_keywords.map(k => `
              <button type="button" onclick="selectSuggestionKeyword('${escapeHtml(k.keyword)}')" 
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white hover:bg-brand-50 hover:text-brand-700 text-slate-700 border border-slate-200 transition-colors shadow-2xs">
                <span>${escapeHtml(k.keyword)}</span>
                <span class="text-[10px] font-bold px-1.5 py-0.2 rounded-full bg-slate-100 text-slate-500">${k.count}</span>
              </button>
            `).join('')}
          </div>
        </div>
      `;
    }

    // 2. Matching Studies Section
    if (hasStudies) {
      html += `
        <div class="p-3">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2 flex items-center justify-between">
            <span class="flex items-center gap-1.5">
              <i class="fa fa-book-bookmark text-brand-600"></i>
              <span>Possible Particular Studies (${data.matching_studies.length})</span>
            </span>
            <span class="text-[10px] text-slate-400 font-normal">Direct thesis results</span>
          </div>
          <div class="space-y-1.5">
            ${data.matching_studies.map(st => `
              <div class="p-2.5 rounded-xl hover:bg-slate-50 border border-transparent hover:border-slate-200 transition-all flex items-center justify-between gap-3 group">
                <div class="min-w-0 flex-grow">
                  <div class="flex items-center gap-1.5 text-[11px] text-slate-400 mb-0.5">
                    <span class="font-bold text-brand-700">${escapeHtml(st.course_name)}</span>
                    <span>&bull;</span>
                    <span>${escapeHtml(st.year)}</span>
                  </div>
                  <h4 class="text-xs font-bold text-slate-800 group-hover:text-brand-700 transition-colors truncate">
                    ${escapeHtml(st.title)}
                  </h4>
                  <p class="text-[11px] text-slate-400 truncate">
                    ${st.authors && st.authors.length > 0 ? escapeHtml(st.authors.join(', ')) : 'Researchers'}
                  </p>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                  <button type="button" onclick="openStudyModal(${st.id})" 
                          title="Quick View Study Abstract & Citations" 
                          class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 border border-brand-200 transition-colors flex items-center gap-1">
                    <i class="fa fa-eye text-[11px]"></i>
                    <span>Quick View</span>
                  </button>
                  <button type="button" onclick="focusOrExploreStudy(${st.id}, '${escapeHtml(st.keywords && st.keywords[0] ? st.keywords[0] : st.title)}')" 
                          title="Focus on Interactive Knowledge Map" 
                          class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 transition-colors flex items-center gap-1">
                    <i class="fa fa-diagram-project text-[11px] text-slate-500"></i>
                    <span>Map</span>
                  </button>
                </div>
              </div>
            `).join('')}
          </div>
        </div>
      `;
    }

    dropdown.innerHTML = html;
    dropdown.classList.remove('hidden');
  }

  // Handle clicking a suggestion keyword
  function selectSuggestionKeyword(kw) {
    document.getElementById('searchSuggestionsDropdown').classList.add('hidden');
    setKeyword(kw);
  }

  // Handle focusing or exploring a study from suggestion
  function focusOrExploreStudy(studyId, primaryKw) {
    document.getElementById('searchSuggestionsDropdown').classList.add('hidden');
    const existingNode = networkData.nodes.get('study_' + studyId);
    if (existingNode) {
      focusStudyOnMap(studyId);
    } else {
      // Map this study's primary keyword then focus
      setKeyword(primaryKw);
      setTimeout(() => {
        focusStudyOnMap(studyId);
      }, 700);
    }
  }

  // Initialize Vis.js Network instance
  function initVisNetwork() {
    const container = document.getElementById('visNetworkContainer');
    const options = getNetworkOptions(currentLayout);

    network = new vis.Network(container, networkData, options);

    // Event handlers
    network.on('click', function(params) {
      if (params.nodes.length > 0) {
        const nodeId = params.nodes[0];
        handleNodeClick(nodeId);
      } else {
        closeInspector();
      }
    });

    network.on('doubleClick', function(params) {
      if (params.nodes.length > 0) {
        const nodeId = params.nodes[0];
        const node = networkData.nodes.get(nodeId);
        if (node && node.data) {
          if (node.data.type === 'subtopic') {
            setKeyword(node.data.keyword);
          } else if (node.data.type === 'study') {
            openStudyModal(node.data.id);
          }
        }
      }
    });

    // Window resize handler
    window.addEventListener('resize', () => {
      if (network) {
        network.redraw();
      }
    });
  }

  // Get Vis Network Configuration based on Layout
  function getNetworkOptions(layoutMode) {
    const isHierarchical = layoutMode.startsWith('hierarchical');
    const direction = layoutMode === 'hierarchical_lr' ? 'LR' : 'UD';

    return {
      autoResize: true,
      nodes: {
        borderWidth: 1.5,
        borderWidthSelected: 2.5,
        shape: 'box',
        shapeProperties: {
          borderRadius: 22
        },
        font: {
          color: '#ffffff',
          face: 'Plus Jakarta Sans, Inter, sans-serif',
          size: 13,
          bold: {
            color: '#ffffff',
            size: 13,
            face: 'Plus Jakarta Sans, sans-serif'
          }
        },
        shadow: {
          enabled: true,
          color: 'rgba(0,0,0,0.12)',
          size: 8,
          x: 0,
          y: 3
        }
      },
      edges: {
        width: 1.5,
        color: {
          color: '#cbd5e1',
          highlight: '#3b50c4',
          hover: '#94a3b8'
        },
        arrows: {
          to: {
            enabled: true,
            scaleFactor: 0.75
          }
        },
        smooth: isHierarchical ? false : {
          enabled: true,
          type: 'curvedCW',
          roundness: 0.15
        },
        font: {
          color: '#64748b',
          size: 10,
          face: 'Plus Jakarta Sans, sans-serif',
          background: '#ffffff',
          strokeWidth: 0,
          align: 'horizontal'
        }
      },
      layout: isHierarchical ? {
        hierarchical: {
          enabled: true,
          direction: direction,
          sortMethod: 'directed',
          levelSeparation: 160,
          nodeSpacing: 180,
          treeSpacing: 200
        }
      } : {
        improvedLayout: true
      },
      physics: isHierarchical ? false : {
        enabled: true,
        solver: 'forceAtlas2Based',
        forceAtlas2Based: {
          gravitationalConstant: -75,
          centralGravity: 0.015,
          springLength: 140,
          springConstant: 0.08,
          damping: 0.45,
          avoidOverlap: 0.8
        },
        stabilization: {
          enabled: true,
          iterations: 200,
          updateInterval: 25
        }
      },
      interaction: {
        hover: true,
        hoverConnectedEdges: true,
        selectConnectedEdges: true,
        tooltipDelay: 150,
        zoomView: true,
        dragView: true,
        multiselect: false
      }
    };
  }

  // Switch layout mode (Force network vs Hierarchical)
  function switchLayout(mode) {
    currentLayout = mode;
    if (!network) return;
    const options = getNetworkOptions(mode);
    network.setOptions(options);
    network.fit({ animation: { duration: 500 } });
  }

  // Fetch data from backend API
  function fetchKeywordMap(keyword) {
    currentKeyword = keyword;
    const deptId = document.getElementById('filterDept').value;
    const courseId = document.getElementById('filterCourse').value;
    const year = document.getElementById('filterYear').value;

    document.getElementById('lblActiveKw').textContent = keyword;
    document.getElementById('lblConnectedKw').textContent = `"${keyword}"`;
    document.getElementById('kwInput').value = keyword;

    // Show loading spinner
    document.getElementById('graphLoader').classList.remove('hidden');
    document.getElementById('graphEmpty').classList.add('hidden');

    const params = new URLSearchParams({
      kw: keyword,
      dept_id: deptId,
      course_id: courseId,
      year: year
    });

    fetch(`<?php echo base_url ?>keyword_mapping_api.php?${params.toString()}`)
      .then(res => res.json())
      .then(data => {
        document.getElementById('graphLoader').classList.add('hidden');
        if (data.status === 'success') {
          currentRawData = data;
          renderGraph(data);
          renderStudiesGrid(data.studies);
          renderPopularPills(data.popular_keywords);
          updateSummaryBadges(data);
        } else {
          showEmptyState(keyword);
        }
      })
      .catch(err => {
        console.error('Error fetching keyword mapping data:', err);
        document.getElementById('graphLoader').classList.add('hidden');
        showEmptyState(keyword);
      });
  }

  // Render nodes and edges into Vis.js
  function renderGraph(data) {
    if (!data.graph.nodes || data.graph.nodes.length === 0) {
      showEmptyState(data.keyword);
      return;
    }

    document.getElementById('graphEmpty').classList.add('hidden');

    // Update Vis Dataset
    networkData.nodes.clear();
    networkData.edges.clear();

    networkData.nodes.add(data.graph.nodes);
    networkData.edges.add(data.graph.edges);

    // If physics was frozen previously, re-apply state
    if (isPhysicsFrozen) {
      network.setOptions({ physics: { enabled: false } });
    }

    // Auto-fit view after stabilization
    setTimeout(() => {
      network.fit({ animation: { duration: 600, easingFunction: 'easeInOutQuad' } });
    }, 350);
  }

  // Render Popular Keyword Pills
  function renderPopularPills(keywords) {
    const container = document.getElementById('popularPillsContainer');
    container.innerHTML = '';

    if (!keywords || keywords.length === 0) return;

    keywords.forEach(kw => {
      const isSelected = kw.toLowerCase() === currentKeyword.toLowerCase();
      const pill = document.createElement('button');
      pill.type = 'button';
      pill.className = `px-2.5 py-1 rounded-full text-xs font-semibold transition-all ${
        isSelected
          ? 'bg-brand-600 text-white shadow-xs'
          : 'bg-slate-100 hover:bg-slate-200 text-slate-700'
      }`;
      pill.innerHTML = `<span>${escapeHtml(kw)}</span>`;
      pill.onclick = () => setKeyword(kw);
      container.appendChild(pill);
    });
  }

  // Render Connected Studies Grid Below Canvas
  function renderStudiesGrid(studies) {
    const grid = document.getElementById('studiesGrid');
    const emptyNotice = document.getElementById('studiesEmptyGrid');
    grid.innerHTML = '';

    if (!studies || studies.length === 0) {
      emptyNotice.classList.remove('hidden');
      return;
    }

    emptyNotice.classList.add('hidden');

    studies.forEach(study => {
      const card = document.createElement('div');
      card.className = "bg-white rounded-2xl border border-slate-200 p-5 shadow-xs hover:shadow-md hover:border-brand-200 transition-all flex flex-col justify-between group";

      let kwTagsHtml = '';
      if (study.keywords_array && study.keywords_array.length > 0) {
        kwTagsHtml = study.keywords_array.slice(0, 4).map(kw => `
          <button type="button" onclick="setKeyword('${escapeHtml(kw)}')" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 hover:bg-brand-50 hover:text-brand-700 transition-colors">
            #${escapeHtml(kw)}
          </button>
        `).join('');
      }

      const authorsStr = study.authors_array && study.authors_array.length > 0 
        ? study.authors_array.join(', ')
        : 'Clarendon College Researchers';

      card.innerHTML = `
        <div>
          <!-- Top Badges -->
          <div class="flex items-center justify-between gap-2 mb-2.5 text-xs">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">
              ${escapeHtml(study.course_name || 'Academic Study')}
            </span>
            <span class="font-bold text-slate-400 text-[11px]">
              ${escapeHtml(study.year || '')}
            </span>
          </div>

          <!-- Title -->
          <h3 class="text-sm sm:text-base font-bold text-slate-900 group-hover:text-brand-700 transition-colors line-clamp-2 mb-2">
            <a href="javascript:void(0)" onclick="openStudyModal(${study.id})">
              ${escapeHtml(study.title)}
            </a>
          </h3>

          <!-- Authors -->
          <div class="flex items-center gap-1.5 text-xs text-slate-500 mb-3">
            <i class="fa fa-user-graduate text-slate-400 text-[11px] shrink-0"></i>
            <span class="truncate">${escapeHtml(authorsStr)}</span>
          </div>

          <!-- Abstract Snippet -->
          <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed mb-4">
            ${escapeHtml(study.abstract_preview || 'No abstract text available for this capstone project.')}
          </p>

          <!-- Keywords Tags -->
          <div class="flex flex-wrap items-center gap-1.5 mb-4">
            ${kwTagsHtml}
          </div>
        </div>

        <!-- Card Action Footer -->
        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
          <div class="flex items-center gap-1.5">
            <button type="button" onclick="focusStudyOnMap(${study.id})" 
                    title="Center and highlight in the knowledge network"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 bg-slate-50 hover:bg-slate-100 border border-slate-200 transition-colors">
              <i class="fa fa-crosshairs text-brand-600 text-[11px]"></i>
              <span>Map</span>
            </button>
            <button type="button" onclick="openStudyModal(${study.id})" 
                    title="Quick View full abstract and standardized citations"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 border border-brand-200 transition-colors">
              <i class="fa fa-eye text-[11px]"></i>
              <span>Quick View</span>
            </button>
          </div>

          ${canOpenStudy ? `
            <a href="<?php echo base_url ?>?page=view_archive&id=${study.id}" 
               title="Open full dedicated study page"
               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-white bg-slate-900 hover:bg-brand-700 transition-colors shadow-2xs">
              <span>Read Study</span>
              <i class="fa fa-arrow-right text-[10px]"></i>
            </a>
          ` : `
            <a href="<?php echo base_url ?>login.php?redirect=${encodeURIComponent('index.php?page=view_archive&id=' + study.id)}" 
               title="Clarendon student sign-in required to read this study"
               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-200/90 transition-colors shadow-2xs">
              <i class="fa fa-lock text-[10px] text-amber-600"></i>
              <span>Log In to View</span>
            </a>
          `}
        </div>
      `;

      grid.appendChild(card);
    });
  }

  // Update Summary Badges
  function updateSummaryBadges(data) {
    const nodeCount = data.graph.nodes ? data.graph.nodes.length : 0;
    const edgeCount = data.graph.edges ? data.graph.edges.length : 0;
    const studyCount = data.studies ? data.studies.length : 0;

    document.getElementById('badgeNodeCount').textContent = `${nodeCount} Nodes`;
    document.getElementById('badgeEdgeCount').textContent = `${edgeCount} Links`;
    document.getElementById('connectedCountBadge').textContent = `${studyCount} Studies`;
  }

  // Show Empty State Overlay
  function showEmptyState(keyword) {
    document.getElementById('graphEmpty').classList.remove('hidden');
    document.getElementById('txtEmptyKw').textContent = `"${keyword}"`;
    document.getElementById('badgeNodeCount').textContent = `0 Nodes`;
    document.getElementById('badgeEdgeCount').textContent = `0 Links`;
    document.getElementById('connectedCountBadge').textContent = `0 Studies`;
    document.getElementById('studiesGrid').innerHTML = '';
    document.getElementById('studiesEmptyGrid').classList.remove('hidden');
    networkData.nodes.clear();
    networkData.edges.clear();
  }

  // Handle Node Click with Connected Studies List
  function handleNodeClick(nodeId) {
    activeSelectedNodeId = nodeId;
    const node = networkData.nodes.get(nodeId);
    if (!node) return;

    const inspector = document.getElementById('nodeInspector');
    const inspectContent = document.getElementById('inspectContent');
    const inspectFooter = document.getElementById('inspectFooter');
    const inspectBadge = document.getElementById('inspectBadge');

    inspector.classList.remove('hidden');

    if (node.data.type === 'study') {
      inspectBadge.textContent = 'Thesis / Capstone';
      inspectBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-indigo-100 text-indigo-800';

      const s = node.data;
      const authorsStr = s.authors && s.authors.length > 0 ? s.authors.join(', ') : 'Not specified';
      const kwChips = s.keywords && s.keywords.length > 0 ? s.keywords.map(k => `
        <button type="button" onclick="setKeyword('${escapeHtml(k)}')" class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-brand-50 text-brand-700 hover:bg-brand-100 transition-colors">
          #${escapeHtml(k)}
        </button>
      `).join('') : '<span class="text-xs text-slate-400">None</span>';

      inspectContent.innerHTML = `
        <div>
          <div class="flex items-center gap-2 text-xs text-slate-400 font-bold mb-1">
            <span>Archive Code: ${escapeHtml(s.archive_code || '')}</span>
            <span>&bull;</span>
            <span>${escapeHtml(s.year || '')}</span>
          </div>
          <h3 class="text-base font-bold text-slate-900 leading-snug">
            ${escapeHtml(s.title)}
          </h3>
          <div class="mt-2 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
            <i class="fa fa-graduation-cap mr-1.5 text-brand-600"></i> ${escapeHtml(s.course_name || '')} (${escapeHtml(s.department_name || '')})
          </div>
        </div>

        <button type="button" onclick="openStudyModal(${s.id})" 
                class="w-full py-2.5 px-3 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-800 border border-brand-200 text-xs font-bold flex items-center justify-center gap-2 transition-colors">
          <i class="fa fa-eye"></i>
          <span>Open Quick View Modal & Citations</span>
        </button>

        <div>
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Authors / Researchers</h4>
          <p class="text-xs text-slate-700 font-medium leading-relaxed bg-slate-50 p-2.5 rounded-xl border border-slate-200/70">
            ${escapeHtml(authorsStr)}
          </p>
        </div>

        <div>
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Abstract Preview</h4>
          <p class="text-xs text-slate-600 leading-relaxed max-h-40 overflow-y-auto bg-slate-50 p-3 rounded-xl border border-slate-200/70">
            ${escapeHtml(s.abstract || 'No abstract content available.')}
          </p>
        </div>

        <div>
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Keywords & Concepts</h4>
          <div class="flex flex-wrap gap-1.5">
            ${kwChips}
          </div>
        </div>
      `;

      inspectFooter.innerHTML = `
        <button type="button" onclick="closeInspector();" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100">
          Close
        </button>
        <a href="<?php echo base_url ?>?page=view_archive&id=${s.id}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-brand-700 hover:bg-brand-800 shadow-sm transition-all">
          <span>Read Full Study</span>
          <i class="fa fa-arrow-right text-[10px]"></i>
        </a>
      `;

    } else if (node.data.type === 'subtopic' || node.data.type === 'root') {
      const kw = node.data.keyword;
      const count = node.data.count || (node.data.connected_studies ? node.data.connected_studies.length : 0);
      inspectBadge.textContent = node.data.type === 'root' ? 'Active Central Topic' : 'Connected Concept';
      inspectBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800';

      // Build connected studies list inside the inspector
      let studiesListHtml = '';
      if (node.data.connected_studies && node.data.connected_studies.length > 0) {
        studiesListHtml = `
          <div class="mt-4 pt-3 border-t border-slate-100">
            <div class="flex items-center justify-between mb-3">
              <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                <i class="fa fa-book-bookmark text-brand-600"></i>
                <span>Connected Studies (${node.data.connected_studies.length})</span>
              </h4>
              <span class="text-[10px] text-slate-400 font-medium">Full archive results</span>
            </div>
            <div class="space-y-3">
              ${node.data.connected_studies.map(st => `
                <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs hover:border-brand-300 hover:shadow-xs transition-all flex flex-col gap-2 group">
                  <div class="flex items-start justify-between gap-2">
                    <h5 class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-brand-700 leading-snug">
                      ${escapeHtml(st.title)}
                    </h5>
                    <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-brand-50 text-brand-800 border border-brand-200">
                      ${escapeHtml(st.course_name || 'Study')}
                    </span>
                  </div>
                  
                  <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                    <i class="fa fa-user-graduate text-[10px] text-slate-400 shrink-0"></i>
                    <span class="truncate">${st.authors && st.authors.length > 0 ? escapeHtml(st.authors.join(', ')) : 'Researchers'}</span>
                  </div>

                  <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-[11px]">
                    <span class="font-bold text-slate-400">Class of ${escapeHtml(st.year || '')}</span>
                    <div class="flex items-center gap-1.5">
                      <button type="button" onclick="focusStudyOnMap(${st.id})" 
                              title="Focus node on map"
                              class="text-[11px] font-semibold text-slate-600 hover:text-brand-700 px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-colors flex items-center gap-1">
                        <i class="fa fa-crosshairs text-[10px] text-brand-600"></i>
                        <span>Map</span>
                      </button>
                      <button type="button" onclick="openStudyModal(${st.id})" 
                              title="Open Quick View abstract & citations"
                              class="text-[11px] font-bold text-white bg-brand-700 hover:bg-brand-800 px-2.5 py-1 rounded-lg shadow-2xs transition-colors flex items-center gap-1">
                        <i class="fa fa-eye text-[10px]"></i>
                        <span>Quick View &rarr;</span>
                      </button>
                    </div>
                  </div>
                </div>
              `).join('')}
            </div>
          </div>
        `;
      }

      inspectContent.innerHTML = `
        <div>
          <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Concept / Theme</span>
          <h3 class="text-xl font-extrabold text-slate-900 mt-1">
            ${escapeHtml(kw)}
          </h3>
        </div>

        <div class="bg-blue-50/70 border border-blue-100 rounded-xl p-3.5 text-xs text-blue-900 space-y-1.5">
          <p class="font-medium">
            This research theme is linked with <strong>${count}</strong> archived works.
          </p>
          <div class="text-[11px] text-blue-700">
            Click below to re-center the knowledge graph around this topic.
          </div>
        </div>

        ${studiesListHtml}
      `;

      inspectFooter.innerHTML = `
        <button type="button" onclick="closeInspector();" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100">
          Close
        </button>
        <button type="button" onclick="setKeyword('${escapeHtml(kw)}')" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition-all">
          <i class="fa fa-crosshairs text-[10px]"></i>
          <span>Re-center Map on this Topic</span>
        </button>
      `;

    } else if (node.data.type === 'course') {
      inspectBadge.textContent = 'Degree Program';
      inspectBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-purple-100 text-purple-800';

      let courseStudiesHtml = '';
      if (node.data.connected_studies && node.data.connected_studies.length > 0) {
        courseStudiesHtml = `
          <div class="mt-4 pt-3 border-t border-slate-100">
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
              <i class="fa fa-graduation-cap text-purple-600"></i>
              <span>Theses Under this Program (${node.data.connected_studies.length})</span>
            </h4>
            <div class="space-y-3">
              ${node.data.connected_studies.map(st => `
                <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs hover:border-purple-300 hover:shadow-xs transition-all flex flex-col gap-2 group">
                  <div class="flex items-start justify-between gap-2">
                    <h5 class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-purple-700 leading-snug">
                      ${escapeHtml(st.title)}
                    </h5>
                    <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-100 text-purple-800">
                      ${escapeHtml(st.year || '')}
                    </span>
                  </div>
                  <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                    <i class="fa fa-user-graduate text-[10px] text-slate-400 shrink-0"></i>
                    <span class="truncate">${st.authors && st.authors.length > 0 ? escapeHtml(st.authors.join(', ')) : 'Researchers'}</span>
                  </div>
                  <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100">
                    <button type="button" onclick="focusStudyOnMap(${st.id})" 
                            class="text-[11px] font-semibold text-slate-600 hover:text-purple-600 px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-colors flex items-center gap-1">
                      <i class="fa fa-crosshairs text-[10px] text-purple-600"></i>
                      <span>Map</span>
                    </button>
                    <button type="button" onclick="openStudyModal(${st.id})" 
                            class="text-[11px] font-bold text-white bg-purple-700 hover:bg-purple-800 px-2.5 py-1 rounded-lg shadow-2xs transition-colors flex items-center gap-1">
                      <i class="fa fa-eye text-[10px]"></i>
                      <span>Quick View &rarr;</span>
                    </button>
                  </div>
                </div>
              `).join('')}
            </div>
          </div>
        `;
      }

      inspectContent.innerHTML = `
        <div>
          <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Academic Program</span>
          <h3 class="text-xl font-extrabold text-slate-900 mt-1">
            ${escapeHtml(node.data.course_name)}
          </h3>
        </div>

        <div class="bg-purple-50/70 border border-purple-100 rounded-xl p-3.5 text-xs text-purple-900 space-y-1">
          <p class="font-medium">
            Student theses addressing <strong>${escapeHtml(currentKeyword)}</strong>.
          </p>
        </div>

        ${courseStudiesHtml}
      `;

      inspectFooter.innerHTML = `
        <button type="button" onclick="closeInspector();" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100">
          Close
        </button>
        <a href="<?php echo base_url ?>?page=projects_per_course&id=${node.data.course_id || ''}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-purple-700 hover:bg-purple-800 shadow-sm transition-all">
          <span>Browse Program Catalog</span>
          <i class="fa fa-arrow-right text-[10px]"></i>
        </a>
      `;
    }
  }

  // Close inspector panel
  function closeInspector() {
    document.getElementById('nodeInspector').classList.add('hidden');
    activeSelectedNodeId = null;
  }

  // Open Quick View Study Modal
  function openStudyModal(studyId) {
    currentModalStudyId = studyId;
    const modal = document.getElementById('studyQuickModal');

    // Fetch full details via API
    fetch(`<?php echo base_url ?>keyword_mapping_api.php?action=get_study&id=${studyId}`)
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success' && data.study) {
          populateStudyModal(data.study);
          modal.classList.remove('hidden');
          document.body.classList.add('overflow-hidden');
        } else {
          alert('Study information could not be retrieved.');
        }
      })
      .catch(err => {
        console.error('Error fetching study detail:', err);
        alert('An error occurred while loading study details.');
      });
  }

  // Populate Study Modal with Data
  function populateStudyModal(s) {
    document.getElementById('modalCourseBadge').textContent = s.course_name || 'Academic Study';
    document.getElementById('modalArchiveCode').textContent = s.archive_code || 'ARCHIVE';
    document.getElementById('modalYearBadge').textContent = s.year || '';
    document.getElementById('modalStudyTitle').textContent = s.title;
    document.getElementById('modalDeptName').innerHTML = `<i class="fa fa-graduation-cap text-brand-600"></i> <span>${escapeHtml(s.department_name || 'Clarendon College')}</span>`;
    
    document.getElementById('modalAuthors').textContent = s.authors && s.authors.length > 0 ? s.authors.join(', ') : 'Clarendon College Researchers';
    document.getElementById('modalFacilitator').textContent = s.facilitator_name || 'Institutional Faculty';
    
    if (canViewArchive) {
      document.getElementById('modalAbstract').innerHTML = s.abstract_html || escapeHtml(s.abstract || 'No abstract text available.');
      document.getElementById('modalFullPageBtn').href = `<?php echo base_url ?>?page=view_archive&id=${s.id}`;
      document.getElementById('modalFullPageBtn').innerHTML = `<span>Dedicated Page</span><i class="fa fa-arrow-right text-[10px]"></i>`;
      document.getElementById('modalFullPageBtn').className = "px-4 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-brand-700 transition-colors inline-flex items-center gap-1.5 shadow-2xs";
    } else {
      const cleanAbs = s.abstract || '';
      const previewAbs = cleanAbs.length > 220 ? cleanAbs.substring(0, 220) + '...' : cleanAbs;
      document.getElementById('modalAbstract').innerHTML = `
        <div class="space-y-3">
          <p class="text-sm text-slate-700 leading-relaxed select-none">${escapeHtml(previewAbs)}</p>
          <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-center gap-2.5">
            <i class="fa fa-lock text-amber-600"></i>
            <span>Full abstract &amp; thesis manuscript restricted to Clarendon students.</span>
          </div>
        </div>
      `;
      document.getElementById('modalFullPageBtn').href = `<?php echo base_url ?>login.php?redirect=${encodeURIComponent('index.php?page=view_archive&id=' + s.id)}`;
      document.getElementById('modalFullPageBtn').innerHTML = `<i class="fa fa-lock text-xs text-amber-950"></i><span>Sign In to Read Study</span>`;
      document.getElementById('modalFullPageBtn').className = "px-4 py-2 rounded-xl text-xs font-bold text-slate-950 bg-amber-400 hover:bg-amber-500 transition-colors inline-flex items-center gap-1.5 shadow-2xs";
    }

    // Citations
    currentModalCitations = s.citations || {};
    switchCitationTab('apa');

    // Keywords
    const kwContainer = document.getElementById('modalKeywords');
    kwContainer.innerHTML = '';
    if (s.keywords && s.keywords.length > 0) {
      s.keywords.forEach(kw => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-50 text-brand-700 hover:bg-brand-100 border border-brand-200 transition-colors';
        btn.innerHTML = `#${escapeHtml(kw)}`;
        btn.onclick = () => {
          closeStudyModal();
          setKeyword(kw);
        };
        kwContainer.appendChild(btn);
      });
    } else {
      kwContainer.innerHTML = '<span class="text-xs text-slate-400">No keywords indexed</span>';
    }
  }

  // Switch citation format tabs in modal
  function switchCitationTab(format) {
    currentActiveCitationFormat = format;
    ['apa', 'mla', 'chicago', 'ieee'].forEach(f => {
      const btn = document.getElementById('tabBtn_' + f);
      if (btn) {
        if (f === format) {
          btn.className = 'px-2.5 py-1 rounded-lg text-xs font-bold bg-white text-brand-700 shadow-2xs border border-slate-200';
        } else {
          btn.className = 'px-2.5 py-1 rounded-lg text-xs font-medium text-slate-500 hover:text-slate-800';
        }
      }
    });

    const citText = currentModalCitations[format] || 'Citation format unavailable';
    document.getElementById('modalCitationText').textContent = citText;
    document.getElementById('btnCopyCitationTxt').textContent = 'Copy Citation';
  }

  // Copy citation to clipboard
  function copyCurrentCitation() {
    const citText = currentModalCitations[currentActiveCitationFormat] || '';
    if (!citText) return;

    if (navigator.clipboard) {
      navigator.clipboard.writeText(citText).then(() => {
        const btnTxt = document.getElementById('btnCopyCitationTxt');
        btnTxt.textContent = 'Copied to Clipboard!';
        setTimeout(() => {
          btnTxt.textContent = 'Copy Citation';
        }, 2200);
      });
    } else {
      prompt('Copy citation:', citText);
    }
  }

  // Focus study on map from modal
  function focusStudyFromModal() {
    const sId = currentModalStudyId;
    closeStudyModal();
    if (sId) {
      focusStudyOnMap(sId);
    }
  }

  // Close Quick View Modal
  function closeStudyModal() {
    document.getElementById('studyQuickModal').classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  }

  // Focus a specific study on the map
  function focusStudyOnMap(studyId) {
    const nodeId = 'study_' + studyId;
    if (!network) return;

    const node = networkData.nodes.get(nodeId);
    if (node) {
      // Scroll to canvas smoothly
      document.getElementById('visNetworkContainer').scrollIntoView({ behavior: 'smooth', block: 'center' });

      // Select node and animate camera
      network.selectNodes([nodeId]);
      network.focus(nodeId, {
        scale: 1.35,
        animation: {
          duration: 600,
          easingFunction: 'easeInOutQuad'
        }
      });

      handleNodeClick(nodeId);
    }
  }

  // Set new active keyword & re-fetch
  function setKeyword(newKw) {
    if (!newKw || newKw.trim() === '') return;
    document.getElementById('kwInput').value = newKw;
    document.getElementById('kwClearBtn').classList.remove('hidden');
    triggerSearch();
  }

  // Trigger search from input & filters
  function triggerSearch() {
    const val = document.getElementById('kwInput').value.trim();
    if (val === '') return;

    // Hide suggestions
    document.getElementById('searchSuggestionsDropdown').classList.add('hidden');

    // Update browser URL query string without reloading page
    const url = new URL(window.location);
    url.searchParams.set('page', 'keyword_mapping');
    url.searchParams.set('kw', val);

    const deptId = document.getElementById('filterDept').value;
    const courseId = document.getElementById('filterCourse').value;
    const year = document.getElementById('filterYear').value;

    if (deptId > 0) url.searchParams.set('dept_id', deptId); else url.searchParams.delete('dept_id');
    if (courseId > 0) url.searchParams.set('course_id', courseId); else url.searchParams.delete('course_id');
    if (year > 0) url.searchParams.set('year', year); else url.searchParams.delete('year');

    window.history.pushState({}, '', url);

    closeInspector();
    fetchKeywordMap(val);
  }

  // Toggle physics
  function togglePhysics() {
    if (!network) return;
    isPhysicsFrozen = !isPhysicsFrozen;
    network.setOptions({ physics: { enabled: !isPhysicsFrozen } });
    const txt = document.getElementById('txtPhysics');
    const btn = document.getElementById('btnTogglePhysics');
    if (isPhysicsFrozen) {
      txt.textContent = 'Unfreeze';
      btn.classList.add('bg-brand-50', 'text-brand-700', 'border-brand-300');
    } else {
      txt.textContent = 'Freeze';
      btn.classList.remove('bg-brand-50', 'text-brand-700', 'border-brand-300');
    }
  }

  // Export Map as PNG Image
  function exportMapAsImage() {
    if (!network) return;
    const canvas = document.querySelector('#visNetworkContainer canvas');
    if (!canvas) return;

    const link = document.createElement('a');
    link.download = `Keyword_Map_${currentKeyword.replace(/[^a-z0-9]/gi, '_')}.png`;
    link.href = canvas.toDataURL('image/png');
    link.click();
  }

  // Share Map link
  function shareCurrentMap() {
    if (navigator.clipboard) {
      navigator.clipboard.writeText(window.location.href).then(() => {
        alert('Keyword Map link copied to clipboard!');
      });
    } else {
      prompt('Copy this link:', window.location.href);
    }
  }

  // Sort connected studies
  function sortStudies(mode) {
    if (!currentRawData || !currentRawData.studies) return;
    const list = [...currentRawData.studies];

    const btnYear = document.getElementById('btnSortYear');
    const btnTitle = document.getElementById('btnSortTitle');

    if (mode === 'year') {
      list.sort((a, b) => (b.year || 0) - (a.year || 0));
      btnYear.className = 'px-2.5 py-1 rounded-lg bg-slate-100 font-semibold text-slate-700 hover:bg-slate-200';
      btnTitle.className = 'px-2.5 py-1 rounded-lg bg-transparent font-medium text-slate-500 hover:bg-slate-100';
    } else {
      list.sort((a, b) => (a.title || '').localeCompare(b.title || ''));
      btnTitle.className = 'px-2.5 py-1 rounded-lg bg-slate-100 font-semibold text-slate-700 hover:bg-slate-200';
      btnYear.className = 'px-2.5 py-1 rounded-lg bg-transparent font-medium text-slate-500 hover:bg-slate-100';
    }

    renderStudiesGrid(list);
  }

  // Helper escape
  function escapeHtml(text) {
    if (!text) return '';
    return String(text)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }
</script>
