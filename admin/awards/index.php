<?php
// Fetch awards with associated course, department, and archive details
$awards_qry = $conn->query("SELECT aw.*, c.name as course_name, d.name as department_name, a.title as archive_title, a.archive_code
    FROM award_list aw
    LEFT JOIN course_list c ON aw.course_id = c.id
    LEFT JOIN department_list d ON c.department_id = d.id
    LEFT JOIN archive_list a ON aw.archive_id = a.id
    ORDER BY aw.school_year DESC, aw.date_created DESC");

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

// Fetch active courses for modal dropdown
$courses_qry = $conn->query("SELECT c.*, d.name as department_name FROM course_list c LEFT JOIN department_list d ON c.department_id = d.id WHERE c.status = 1 ORDER BY d.name ASC, c.name ASC");
$course_options = [];
while ($row = $courses_qry->fetch_assoc()) {
    $course_options[] = $row;
}

// Fetch published archives for selection
$archives_qry = $conn->query("SELECT id, archive_code, title, year, members, course_id FROM archive_list WHERE status = 1 ORDER BY year DESC, title ASC");
$archive_options = [];
$archive_lookup = [];
while ($row = $archives_qry->fetch_assoc()) {
    $clean_members = strip_tags(html_entity_decode($row['members']));
    $row['members_clean'] = $clean_members;
    $archive_options[] = $row;
    $archive_lookup[$row['id']] = [
        'title' => $row['title'],
        'members' => $clean_members,
        'course_id' => $row['course_id'],
        'year' => $row['year']
    ];
}

// Statistics metrics
$total_awards = $conn->query("SELECT COUNT(*) as c FROM award_list")->fetch_assoc()['c'] ?? 0;
$total_depts_awarded = $conn->query("SELECT COUNT(DISTINCT c.department_id) as c FROM award_list aw LEFT JOIN course_list c ON aw.course_id = c.id WHERE aw.status = 1")->fetch_assoc()['c'] ?? 0;
$total_with_individuals = $conn->query("SELECT COUNT(*) as c FROM award_list WHERE individual_awardees IS NOT NULL AND TRIM(individual_awardees) != ''")->fetch_assoc()['c'] ?? 0;
?>

<div class="space-y-6">
  
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <div class="flex items-center gap-2">
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Awarded Theses & Capstones</h1>
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
          Hall of Fame Management
        </span>
      </div>
      <p class="text-xs text-slate-500 mt-1">
        Manage honors conferred to outstanding thesis and capstone studies, highlighting recognized individual researchers and student awardees.
      </p>
    </div>
    <button type="button" onclick="openAwardModal()" 
            class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm transition-all flex items-center gap-2">
      <i class="fa fa-trophy"></i> Add Awarded Study
    </button>
  </div>

  <!-- Metric Badges Overview -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl flex-shrink-0">
        <i class="fa fa-trophy"></i>
      </div>
      <div>
        <div class="text-2xl font-black text-slate-900"><?php echo number_format($total_awards) ?></div>
        <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Awarded Theses & Capstones</div>
      </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-xl flex-shrink-0">
        <i class="fa fa-building-columns"></i>
      </div>
      <div>
        <div class="text-2xl font-black text-slate-900"><?php echo number_format($total_depts_awarded) ?></div>
        <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Departments Recognized</div>
      </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl flex-shrink-0">
        <i class="fa fa-user-graduate"></i>
      </div>
      <div>
        <div class="text-2xl font-black text-slate-900"><?php echo number_format($total_with_individuals) ?></div>
        <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Studies with Individual Honorees</div>
      </div>
    </div>
  </div>

  <!-- Awards Directory Table Card -->
  <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse datatable">
        <thead>
          <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3.5 px-4 text-center">Cover</th>
            <th class="py-3.5 px-4">Academic Year</th>
            <th class="py-3.5 px-4">Award Distinction</th>
            <th class="py-3.5 px-4">Awarded Thesis / Capstone</th>
            <th class="py-3.5 px-4">Individual Awardee(s)</th>
            <th class="py-3.5 px-4">Research Authors</th>
            <th class="py-3.5 px-4">Degree Program</th>
            <th class="py-3.5 px-4">Status</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          <?php if ($awards_qry && $awards_qry->num_rows > 0): ?>
            <?php while ($aw = $awards_qry->fetch_assoc()): ?>
              <tr class="hover:bg-slate-50/60 transition-colors">
                
                <td class="py-3.5 px-4 text-center">
                  <?php 
                    $thumb = '';
                    if (!empty($aw['photo_path']) && is_file(base_app . explode('?', $aw['photo_path'])[0])) {
                      $thumb = base_url . htmlspecialchars($aw['photo_path']);
                    }
                  ?>
                  <?php if (!empty($thumb)): ?>
                    <img src="<?php echo $thumb ?>" alt="Cover Photo" class="w-10 h-10 rounded-xl object-cover border border-amber-300 shadow-2xs mx-auto">
                  <?php else: ?>
                    <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 text-xs mx-auto">
                      <i class="fa fa-book-bookmark"></i>
                    </div>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 font-bold text-[11px]">
                    <i class="fa fa-calendar-alt text-slate-400 text-[10px]"></i>
                    S.Y. <?php echo htmlspecialchars($aw['school_year']) ?>
                  </span>
                </td>

                <td class="py-3.5 px-4 whitespace-nowrap">
                  <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-xs flex-shrink-0">
                      <i class="fa fa-trophy"></i>
                    </span>
                    <div>
                      <span class="font-bold text-slate-900 block"><?php echo htmlspecialchars($aw['award_name']) ?></span>
                      <span class="text-[10px] text-amber-700 font-semibold uppercase tracking-wider">Academic Honor</span>
                    </div>
                  </div>
                </td>

                <td class="py-3.5 px-4 max-w-xs">
                  <?php if (!empty($aw['archive_title'])): ?>
                    <a href="<?php echo base_url ?>?page=view_archive&id=<?php echo $aw['archive_id'] ?>" target="_blank"
                       class="text-brand-700 hover:text-brand-900 font-bold line-clamp-2 transition-colors flex items-start gap-1.5" title="View archive">
                      <i class="fa fa-arrow-up-right-from-square text-[10px] text-brand-500 mt-1 flex-shrink-0"></i>
                      <span><?php echo htmlspecialchars($aw['archive_title']) ?></span>
                    </a>
                    <?php if (!empty($aw['archive_code'])): ?>
                      <span class="inline-block text-[10px] text-slate-400 mt-0.5 font-mono">#<?php echo htmlspecialchars($aw['archive_code']) ?></span>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="text-slate-700 font-medium line-clamp-2"><?php echo htmlspecialchars($aw['recipient_name']) ?></span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 max-w-xs">
                  <?php 
                    $indiv_list = parse_individual_awardees($aw['individual_awardees'] ?? '');
                  ?>
                  <?php if (!empty($indiv_list)): ?>
                    <div class="flex flex-wrap gap-1 items-center">
                      <?php foreach ($indiv_list as $indiv): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-950 border border-amber-200/90 text-[11px] font-medium" title="<?php echo htmlspecialchars($indiv['award']) ?>">
                          <i class="fa fa-medal text-amber-600 text-[9px] flex-shrink-0"></i>
                          <span class="font-bold text-slate-900"><?php echo htmlspecialchars($indiv['name']) ?></span>
                          <?php if (!empty($indiv['award'])): ?>
                            <span class="text-amber-800 font-semibold">(<?php echo htmlspecialchars($indiv['award']) ?>)</span>
                          <?php endif; ?>
                        </span>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <span class="text-slate-400 italic text-[11px]">All Study Authors</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 max-w-xs">
                  <div class="font-medium text-slate-700 line-clamp-2">
                    <?php echo htmlspecialchars($aw['recipient_name']) ?>
                  </div>
                  <?php if (!empty($aw['citation'])): ?>
                    <div class="text-[10px] text-slate-400 line-clamp-1 italic mt-0.5">
                      "<?php echo htmlspecialchars($aw['citation']) ?>"
                    </div>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 whitespace-nowrap">
                  <div class="font-semibold text-slate-800 text-[11px]">
                    <?php echo htmlspecialchars($aw['course_name'] ?: '---') ?>
                  </div>
                  <div class="text-[10px] text-slate-400">
                    <?php echo htmlspecialchars($aw['department_name'] ?: '') ?>
                  </div>
                </td>

                <td class="py-3.5 px-4 whitespace-nowrap">
                  <?php if ($aw['status'] == 1): ?>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Published
                    </span>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Draft
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
                  <button type="button" onclick='editAward(<?php echo htmlspecialchars(json_encode($aw), ENT_QUOTES, 'UTF-8') ?>)' 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-pen-to-square text-[10px]"></i> Edit
                  </button>
                  <button type="button" onclick="deleteAward(<?php echo $aw['id'] ?>, '<?php echo addslashes($aw['award_name']) ?>')" 
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-[11px] transition-colors">
                    <i class="fa fa-trash-can text-[10px]"></i> Delete
                  </button>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="9" class="py-12 text-center text-slate-400">
                <i class="fa fa-trophy text-3xl mb-2 block opacity-30"></i>
                No awarded thesis or capstone recorded yet. Click "Add Awarded Study" above to feature your first honoree!
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Award Modal -->
<div id="awardModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
  <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200 max-h-[90vh] overflow-y-auto" id="awardModalBox">
    
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
      <div class="flex items-center gap-2">
        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-sm">
          <i class="fa fa-trophy"></i>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-900" id="awardModalTitle">Add Awarded Thesis / Capstone</h3>
          <p class="text-[11px] text-slate-400">Record academic recognition for an outstanding thesis or capstone study.</p>
        </div>
      </div>
      <button onclick="closeAwardModal()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center">
        <i class="fa fa-times text-xs"></i>
      </button>
    </div>

    <form id="awardForm" class="space-y-4" enctype="multipart/form-data">
      <input type="hidden" name="id" id="awardId">

      <!-- Linked Published Archive (Primary) -->
      <div id="archiveSelectContainer" class="p-3.5 rounded-2xl bg-amber-50/50 border border-amber-200/80">
        <label class="block text-xs font-bold text-slate-800 uppercase tracking-wider mb-1 flex items-center justify-between">
          <span><i class="fa fa-book-bookmark text-amber-600 mr-1"></i> Select Thesis / Capstone Study <span class="text-rose-500">*</span></span>
          <span class="text-[10px] text-amber-800 font-semibold lowercase">Auto-fills year, authors & degree program</span>
        </label>
        <select name="archive_id" id="awardArchiveId" onchange="handleArchiveSelect(this.value)"
                class="w-full text-xs rounded-xl border border-slate-200 bg-white p-3 focus:outline-none font-medium">
          <option value="">-- Choose from Published Archive List --</option>
          <?php foreach ($archive_options as $arc): ?>
            <option value="<?php echo $arc['id'] ?>">
              [<?php echo htmlspecialchars($arc['archive_code']) ?> &bull; S.Y. <?php echo $arc['year'] ?>] <?php echo htmlspecialchars($arc['title']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- School Year -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
            Academic / School Year <span class="text-rose-500">*</span>
          </label>
          <input type="text" name="school_year" id="awardSchoolYear" required placeholder="e.g. 2024-2025" list="sy_presets"
                 class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none">
          <datalist id="sy_presets">
            <option value="<?php echo (date('Y')-1).'-'.date('Y') ?>">
            <option value="<?php echo date('Y').'-'.(date('Y')+1) ?>">
            <option value="<?php echo (date('Y')-2).'-'.(date('Y')-1) ?>">
          </datalist>
        </div>

        <!-- Degree Program -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
            Degree Program <span class="text-rose-500">*</span>
          </label>
          <select name="course_id" id="awardCourseId" required
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none font-medium">
            <option value="">-- Select Degree Course --</option>
            <?php foreach ($course_options as $crs): ?>
              <option value="<?php echo $crs['id'] ?>">
                <?php echo htmlspecialchars($crs['name']) ?> (<?php echo htmlspecialchars($crs['department_name']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Award Title / Distinction Name -->
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
          Award Title / Distinction Conferred <span class="text-rose-500">*</span>
        </label>
        <input type="text" name="award_name" id="awardName" required placeholder="e.g. Best Capstone Project"
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none mb-1.5">
        
        <!-- Preset pills -->
        <div class="flex flex-wrap gap-1.5 text-[10px]">
          <span class="text-slate-400 self-center">Presets:</span>
          <button type="button" onclick="setAwardPreset('Best Capstone Project')" class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-medium">🏆 Best Capstone</button>
          <button type="button" onclick="setAwardPreset('Best Thesis')" class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-medium">🏆 Best Thesis</button>
          <button type="button" onclick="setAwardPreset('Most Innovative Research')" class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100 font-medium">💡 Most Innovative</button>
          <button type="button" onclick="setAwardPreset('Best Technical & Software Architecture')" class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 font-medium">💻 Best Technical Architecture</button>
          <button type="button" onclick="setAwardPreset('Outstanding Oral Defense Distinction')" class="px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 font-medium">🎖️ Outstanding Oral Defense</button>
        </div>
      </div>

      <!-- Individual Honorees Repeater (Compact & Space-Efficient) -->
      <div class="p-3.5 rounded-2xl bg-indigo-50/40 border border-indigo-100/90 space-y-2.5">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-indigo-100">
          <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-[11px] shadow-2xs">
              <i class="fa fa-medal"></i>
            </span>
            <div>
              <label class="block text-xs font-bold text-indigo-950 leading-none">
                Individual Honorees <span class="text-indigo-600 font-normal text-[11px]">(Optional)</span>
              </label>
              <span class="text-[10px] text-indigo-600/80">Members with individual awards on this study</span>
            </div>
          </div>
          <button type="button" onclick="addIndividualRow()" 
                  class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px] transition-colors flex items-center gap-1 cursor-pointer shadow-2xs">
            <i class="fa fa-plus text-[9px]"></i> Add Honoree
          </button>
        </div>

        <!-- Quick Author Click Pills (From selected archive) -->
        <div id="authorSuggestionBox" class="hidden flex items-center gap-1.5 flex-wrap text-[11px] py-1 px-2.5 rounded-xl bg-white/80 border border-indigo-100">
          <span class="text-[10px] font-bold text-indigo-700 whitespace-nowrap"><i class="fa fa-wand-magic-sparkles text-indigo-500 mr-0.5"></i> Add Author:</span>
          <div id="authorChipsContainer" class="flex flex-wrap gap-1"></div>
        </div>

        <!-- Dynamic Rows Container: Compact List -->
        <div id="individualRowsContainer" class="space-y-1.5">
          <!-- Dynamically injected compact member rows -->
        </div>

        <div id="noIndividualRowsMsg" class="text-center py-2 text-[11px] text-indigo-400 bg-white/50 rounded-xl border border-dashed border-indigo-200">
          No individual honorees added. (Leave empty if award is for the entire research team).
        </div>
      </div>

      <!-- All Authors / Project Members -->
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
          Research Authors / Project Team Members <span class="text-rose-500">*</span>
        </label>
        <input type="text" name="recipient_name" id="awardRecipientName" required placeholder="e.g. Juan Dela Cruz, Maria Santos, Pedro Gomez"
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none">
        <span class="text-[10px] text-slate-400">All student authors credited for this thesis or capstone project.</span>
      </div>

      <!-- Date Awarded -->
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
          Date Awarded / Recognition Date
        </label>
        <input type="date" name="date_awarded" id="awardDateAwarded" 
               class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none">
      </div>

      <!-- Citation / Commendation -->
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
          Award Citation / Recognition Commendation
        </label>
        <textarea name="citation" id="awardCitation" rows="3" placeholder="Commended for exceptional software architecture, community impact, rigorous research methodology, and exemplary defense performance..." 
                  class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none"></textarea>
      </div>

      <!-- Cover Photo / Defense Picture -->
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
          Cover Photo / Defense Recognition Picture 
          <span class="text-slate-400 font-normal lowercase">(Research project banner, group defense photo, or ceremony picture)</span>
        </label>
        <div class="flex items-center gap-4 p-3.5 rounded-2xl border border-slate-200 bg-slate-50/60">
          <div class="w-16 h-16 rounded-xl bg-slate-200 border border-slate-300 flex items-center justify-center overflow-hidden flex-shrink-0 shadow-inner">
            <img id="awardPhotoPreview" src="" alt="Preview" class="w-full h-full object-cover hidden">
            <i id="awardPhotoIcon" class="fa fa-camera text-slate-400 text-xl"></i>
          </div>
          <div class="flex-grow space-y-1.5">
            <input type="file" name="photo" id="awardPhoto" accept="image/*" onchange="previewAwardPhoto(this)"
                   class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200 cursor-pointer">
            <div id="removePhotoWrapper" class="hidden">
              <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 font-semibold cursor-pointer select-none">
                <input type="checkbox" name="remove_photo" id="awardRemovePhoto" value="1" onchange="toggleRemovePhoto(this)">
                <span>Remove current photo</span>
              </label>
            </div>
          </div>
        </div>
      </div>

      <!-- Status -->
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
          Visibility Status <span class="text-rose-500">*</span>
        </label>
        <select name="status" id="awardStatus" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:outline-none font-semibold">
          <option value="1">Published (Visible in Hall of Fame & Timeline)</option>
          <option value="0">Draft (Hidden)</option>
        </select>
      </div>

      <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
        <button type="button" onclick="closeAwardModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
          Cancel
        </button>
        <button type="submit" id="awardSubmitBtn" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm transition-all flex items-center gap-1.5">
          <i class="fa fa-check"></i> Save Award Record
        </button>
      </div>
    </form>

  </div>
</div>

<script>
const archiveLookup = <?php echo json_encode($archive_lookup) ?>;

function previewAwardPhoto(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      document.getElementById('awardPhotoPreview').src = e.target.result;
      document.getElementById('awardPhotoPreview').classList.remove('hidden');
      document.getElementById('awardPhotoIcon').classList.add('hidden');
    }
    reader.readAsDataURL(input.files[0]);
    if (document.getElementById('awardRemovePhoto')) {
      document.getElementById('awardRemovePhoto').checked = false;
    }
  }
}

function toggleRemovePhoto(cb) {
  if (cb.checked) {
    document.getElementById('awardPhotoPreview').classList.add('opacity-30');
  } else {
    document.getElementById('awardPhotoPreview').classList.remove('opacity-30');
  }
}

function setAwardPreset(title) {
  document.getElementById('awardName').value = title;
}

function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function addIndividualRow(name = '', award = '') {
  const container = document.getElementById('individualRowsContainer');
  const noMsg = document.getElementById('noIndividualRowsMsg');
  if (noMsg) noMsg.classList.add('hidden');

  const rowDiv = document.createElement('div');
  rowDiv.className = 'individual-row flex items-center gap-2 p-1.5 bg-white rounded-xl border border-indigo-200/80 shadow-2xs';
  rowDiv.innerHTML = `
    <span class="w-5 h-5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold flex items-center justify-center flex-shrink-0 row-num">1</span>
    <div class="flex-1 min-w-0">
      <input type="text" name="individual_names[]" value="${escapeHtml(name)}" required placeholder="Student / Member Name" 
             class="individual-name-input w-full text-xs rounded-lg border border-slate-200 bg-slate-50/50 py-1.5 px-2.5 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-400 font-semibold text-slate-800">
    </div>
    <div class="flex-1 min-w-0">
      <input type="text" name="individual_awards[]" value="${escapeHtml(award)}" required placeholder="Award Distinction (e.g. Programmer of Year)" 
             class="individual-award-input w-full text-xs rounded-lg border border-slate-200 bg-slate-50/50 py-1.5 px-2.5 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-400 font-semibold text-slate-800">
    </div>
    <select onchange="applyPresetSelect(this)" class="text-[11px] rounded-lg border border-slate-200 bg-slate-50 py-1.5 px-1.5 text-slate-700 focus:outline-none flex-shrink-0 cursor-pointer">
      <option value="">Preset...</option>
      <option value="Programmer of the Year">💻 Programmer</option>
      <option value="Best Presenter">🎤 Presenter</option>
      <option value="Best System Analyst">📊 Analyst</option>
      <option value="Best Technical Writer">📝 Writer</option>
      <option value="Outstanding Oral Defense">🎖️ Defense</option>
      <option value="Leadership Distinction">⭐ Leadership</option>
    </select>
    <button type="button" onclick="removeIndividualRow(this)" class="w-6 h-6 rounded-lg text-rose-500 hover:bg-rose-50 hover:text-rose-700 flex items-center justify-center text-xs transition-colors flex-shrink-0 cursor-pointer" title="Remove">
      <i class="fa fa-times"></i>
    </button>
  `;
  container.appendChild(rowDiv);
  updateRowNumbers();
}

function removeIndividualRow(btn) {
  const row = btn.closest('.individual-row');
  if (row) row.remove();
  updateRowNumbers();
}

function updateRowNumbers() {
  const container = document.getElementById('individualRowsContainer');
  if (!container) return;
  const rows = container.querySelectorAll('.individual-row');
  rows.forEach((r, idx) => {
    const num = r.querySelector('.row-num');
    if (num) num.textContent = idx + 1;
  });
  const noMsg = document.getElementById('noIndividualRowsMsg');
  if (noMsg) {
    if (rows.length === 0) noMsg.classList.remove('hidden');
    else noMsg.classList.add('hidden');
  }
}

function applyPresetSelect(sel) {
  if (!sel.value) return;
  const row = sel.closest('.individual-row');
  if (row) {
    const input = row.querySelector('.individual-award-input');
    if (input) {
      if (input.value.trim().length > 0) {
        if (!input.value.includes(sel.value)) {
          input.value = input.value.trim() + ', ' + sel.value;
        }
      } else {
        input.value = sel.value;
      }
      input.focus();
    }
  }
  sel.value = '';
}

function parseAuthorSuggestions(membersStr) {
  const box = document.getElementById('authorSuggestionBox');
  const container = document.getElementById('authorChipsContainer');
  if (!box || !container) return;
  if (!membersStr || !membersStr.trim()) {
    box.classList.add('hidden');
    container.innerHTML = '';
    return;
  }
  const rawParts = membersStr.split(',');
  const authors = [];
  rawParts.forEach(p => {
    let clean = p.replace(/\(.*?\)/g, '').trim();
    if (clean.length > 0 && !authors.includes(clean)) {
      authors.push(clean);
    }
  });

  if (authors.length > 0) {
    box.classList.remove('hidden');
    container.innerHTML = '';
    authors.forEach(auth => {
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 hover:bg-indigo-100 text-indigo-900 border border-indigo-200 text-[10px] font-bold transition-colors cursor-pointer';
      chip.innerHTML = `<i class="fa fa-plus text-[8px] text-indigo-600"></i> <span>${escapeHtml(auth)}</span>`;
      chip.onclick = function() {
        addIndividualRow(auth, '');
      };
      container.appendChild(chip);
    });
  } else {
    box.classList.add('hidden');
  }
}

function handleArchiveSelect(aid) {
  if (aid && archiveLookup[aid]) {
    const arc = archiveLookup[aid];
    if (arc.members) {
      document.getElementById('awardRecipientName').value = arc.members;
      parseAuthorSuggestions(arc.members);
    } else {
      parseAuthorSuggestions('');
    }
    if (arc.course_id) {
      document.getElementById('awardCourseId').value = arc.course_id;
      $('#awardCourseId').val(arc.course_id).trigger('change.select2');
    }
    if (arc.year) {
      document.getElementById('awardSchoolYear').value = arc.year;
    }
  } else {
    parseAuthorSuggestions('');
  }
}

function openAwardModal() {
  document.getElementById('awardForm').reset();
  document.getElementById('awardId').value = '';
  document.getElementById('awardArchiveId').value = '';
  document.getElementById('individualRowsContainer').innerHTML = '';
  updateRowNumbers();
  parseAuthorSuggestions('');
  $('#awardArchiveId').val('').trigger('change.select2');
  $('#awardCourseId').val('').trigger('change.select2');
  $('#awardStatus').val('1').trigger('change.select2');
  document.getElementById('awardModalTitle').textContent = 'Add Awarded Thesis / Capstone';
  
  // Reset photo preview
  document.getElementById('awardPhotoPreview').src = '';
  document.getElementById('awardPhotoPreview').classList.add('hidden');
  document.getElementById('awardPhotoIcon').classList.remove('hidden');
  document.getElementById('removePhotoWrapper').classList.add('hidden');
  if (document.getElementById('awardRemovePhoto')) {
    document.getElementById('awardRemovePhoto').checked = false;
  }
  
  const m = document.getElementById('awardModal');
  m.classList.remove('hidden');
  setTimeout(() => { 
    m.classList.remove('opacity-0'); 
    document.getElementById('awardModalBox').classList.remove('scale-95'); 
  }, 10);
}

function editAward(data) {
  document.getElementById('awardId').value = data.id;
  document.getElementById('awardSchoolYear').value = data.school_year || '';
  document.getElementById('awardName').value = data.award_name || '';
  document.getElementById('awardArchiveId').value = data.archive_id || '';
  document.getElementById('awardRecipientName').value = data.recipient_name || '';
  document.getElementById('awardCourseId').value = data.course_id || '';
  document.getElementById('awardDateAwarded').value = data.date_awarded || '';
  document.getElementById('awardCitation').value = data.citation || '';
  document.getElementById('awardStatus').value = data.status;
  document.getElementById('awardModalTitle').textContent = 'Edit Awarded Thesis / Capstone';

  // Load individual awardees rows
  document.getElementById('individualRowsContainer').innerHTML = '';
  if (data.individual_awardees && data.individual_awardees.trim()) {
    try {
      const parsed = JSON.parse(data.individual_awardees);
      if (Array.isArray(parsed) && parsed.length > 0) {
        parsed.forEach(item => {
          addIndividualRow(item.name || '', item.award || '');
        });
      } else {
        addIndividualRow(data.individual_awardees, '');
      }
    } catch(e) {
      const m = data.individual_awardees.match(/^(.*?)\s*\((.*?)\)$/);
      if (m) {
        addIndividualRow(m[1].trim(), m[2].trim());
      } else {
        addIndividualRow(data.individual_awardees.trim(), '');
      }
    }
  }
  updateRowNumbers();

  // Populate author suggestion chips
  parseAuthorSuggestions(data.recipient_name || '');

  // Photo preview
  if (data.photo_path) {
    document.getElementById('awardPhotoPreview').src = _base_url_ + data.photo_path;
    document.getElementById('awardPhotoPreview').classList.remove('hidden', 'opacity-30');
    document.getElementById('awardPhotoIcon').classList.add('hidden');
    document.getElementById('removePhotoWrapper').classList.remove('hidden');
    if (document.getElementById('awardRemovePhoto')) {
      document.getElementById('awardRemovePhoto').checked = false;
    }
  } else {
    document.getElementById('awardPhotoPreview').src = '';
    document.getElementById('awardPhotoPreview').classList.add('hidden');
    document.getElementById('awardPhotoIcon').classList.remove('hidden');
    document.getElementById('removePhotoWrapper').classList.add('hidden');
  }

  $('#awardArchiveId').val(data.archive_id || '').trigger('change.select2');
  $('#awardCourseId').val(data.course_id || '').trigger('change.select2');
  $('#awardStatus').val(data.status).trigger('change.select2');

  const m = document.getElementById('awardModal');
  m.classList.remove('hidden');
  setTimeout(() => { 
    m.classList.remove('opacity-0'); 
    document.getElementById('awardModalBox').classList.remove('scale-95'); 
  }, 10);
}

function closeAwardModal() {
  const m = document.getElementById('awardModal');
  m.classList.add('opacity-0'); 
  document.getElementById('awardModalBox').classList.add('scale-95');
  setTimeout(() => m.classList.add('hidden'), 200);
}

document.getElementById('awardForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const isUpdate = !!formData.get('id');

  confirm_modal({
    title: isUpdate ? 'Update Award Record' : 'Save Award Record',
    message: isUpdate 
      ? 'Are you sure you want to save the updates to this award record?' 
      : 'Are you sure you want to create and publish this new award record?',
    type: 'primary',
    confirmText: isUpdate ? 'Update Award' : 'Save Award',
    onConfirm: () => {
      const btn = document.getElementById('awardSubmitBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

      fetch(_base_url_ + 'classes/Master.php?f=save_award', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-check"></i> Save Award Record';
        if (data.status === 'success') {
          alert_toast(data.msg || 'Award saved successfully', 'success');
          closeAwardModal();
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.msg || 'Save failed', 'error');
        }
      })
      .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-check"></i> Save Award Record';
        alert_toast('Network or server error occurred', 'error');
      });
    }
  });
});

function deleteAward(id, name) {
  confirm_modal({
    title: 'Delete Award Record',
    message: `Are you sure you want to delete the award <strong>"${name}"</strong>?`,
    subtext: 'This award entry will be permanently removed from repository showcases.',
    type: 'danger',
    confirmText: 'Delete Award',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/Master.php?f=delete_award', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          alert_toast('Award deleted successfully', 'success');
          setTimeout(() => location.reload(), 600);
        } else {
          alert_toast(data.error || 'Delete error occurred', 'error');
        }
      });
    }
  });
}
</script>
