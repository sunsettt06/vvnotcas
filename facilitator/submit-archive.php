<?php
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? intval($_GET['id']) : 0;
$archive = [];
$members_list = [''];
$keywords_list = [''];

if ($id > 0) {
    $fac_id = $_settings->userdata('id');
    $qry = $conn->query("SELECT * FROM archive_list WHERE id = '{$id}' AND facilitator_id = '{$fac_id}'");
    if ($qry && $qry->num_rows > 0) {
        $archive = $qry->fetch_assoc();
        $members_raw = html_entity_decode($archive['members'] ?? '');
        $members_list = array_filter(array_map('trim', explode(',', $members_raw)));
        if (empty($members_list)) $members_list = [''];

        $kw_raw = html_entity_decode($archive['keywords'] ?? '');
        $keywords_list = array_filter(array_map('trim', explode(',', $kw_raw)));
        if (empty($keywords_list)) $keywords_list = [''];
    } else {
        echo "<div class='text-center py-20 text-slate-500'>Archive not found or access denied.</div>";
        return;
    }
}

$existing_banner_path = !empty($archive['banner_path']) ? explode('?', $archive['banner_path'])[0] : '';
$has_existing_banner = !empty($existing_banner_path) && is_file(base_app . $existing_banner_path);

$existing_doc_path = !empty($archive['document_path']) ? explode('?', $archive['document_path'])[0] : '';
$has_existing_doc = !empty($existing_doc_path) && is_file(base_app . $existing_doc_path);

// Fetch active courses
$courses_qry = $conn->query("SELECT c.*, d.name as department_name FROM course_list c LEFT JOIN department_list d ON c.department_id = d.id WHERE c.status = 1 ORDER BY d.name ASC, c.name ASC");

// Fetch evaluator remarks if returned for revision
$evaluator_remarks = '';
if ($id > 0) {
    $rem_qry = $conn->query("SELECT response, reason, action_type, response_date FROM request_archive_changes WHERE archive_id = '{$id}' AND status = 'approved' ORDER BY response_date DESC, id DESC LIMIT 1");
    if ($rem_qry && $rem_qry->num_rows > 0) {
        $rem_row = $rem_qry->fetch_assoc();
        $evaluator_remarks = trim($rem_row['response'] ?? '');
    }
}
?>

<div class="max-w-4xl mx-auto space-y-6">
  
  <div class="flex items-center justify-between pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">
        <?php echo $id > 0 ? 'Edit Academic Archive' : 'Submit Academic Archive' ?>
      </h1>
      <p class="text-xs text-slate-500 mt-1">
        <?php echo $id > 0 ? 'Resubmit revised capstone metadata and manuscript for administrative review.' : 'Fill out research details and attach manuscript to archive into Clarendon College repository.' ?>
      </p>
    </div>
    <a href="<?php echo base_url ?>facilitator/?page=my_archives" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 px-3.5 py-2 rounded-xl">
      &larr; Back to My Archives
    </a>
  </div>

  <div class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm">
    <?php if (!empty($evaluator_remarks)): ?>
      <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-3 shadow-xs">
        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0 text-sm">
          <i class="fa fa-triangle-exclamation"></i>
        </div>
        <div class="flex-grow min-w-0 pt-0.5">
          <div class="text-xs font-bold uppercase tracking-wider text-amber-800 mb-1">Evaluator Revision Remarks</div>
          <div class="text-xs text-amber-900 leading-relaxed font-medium">
            <?php echo nl2br(htmlspecialchars($evaluator_remarks)) ?>
          </div>
          <div class="mt-2 text-[11px] text-amber-700 font-semibold">
            <i class="fa fa-circle-info mr-1"></i> Please update the necessary details or re-upload your manuscript as noted above before resubmitting.
          </div>
        </div>
      </div>
    <?php endif; ?>

    <form id="archiveForm" enctype="multipart/form-data" class="space-y-6">
      <input type="hidden" name="id" value="<?php echo $id ?>">

      <!-- Project Title -->
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Project / Thesis Title <span class="text-rose-500">*</span></label>
        <textarea name="title" required rows="2" placeholder="e.g. Pharmacare: A Web-Based Pharmacy Inventory Management System" 
                  class="w-full text-xs font-medium rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all"><?php echo htmlspecialchars($archive['title'] ?? '') ?></textarea>
      </div>

      <!-- Course & Year -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Degree Program <span class="text-rose-500">*</span></label>
          <select name="course_id" required 
                  class="w-full text-xs font-medium rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
            <option value="">-- Select Degree Program --</option>
            <?php while ($c = $courses_qry->fetch_assoc()): ?>
              <option value="<?php echo $c['id'] ?>" <?php echo ((isset($archive['course_id']) && $archive['course_id'] == $c['id']) || ($_settings->userdata('course_id') == $c['id'])) ? 'selected' : '' ?>>
                <?php echo htmlspecialchars($c['name']) ?> &mdash; <?php echo htmlspecialchars($c['description']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Academic Year <span class="text-rose-500">*</span></label>
          <select name="year" required 
                  class="w-full text-xs font-medium rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
            <?php 
            $curr_year = date('Y');
            for ($y = $curr_year; $y >= $curr_year - 30; $y--): 
            ?>
              <option value="<?php echo $y ?>" <?php echo (isset($archive['year']) && $archive['year'] == $y) ? 'selected' : '' ?>>
                Class of <?php echo $y ?>
              </option>
            <?php endfor; ?>
          </select>
        </div>
      </div>

      <!-- Authors Multi-Input -->
      <div>
        <div class="flex items-center justify-between mb-2">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
            Student Researchers / Authors <span class="text-rose-500">*</span>
          </label>
          <button type="button" id="addAuthorBtn" class="text-xs font-bold text-brand-600 hover:text-brand-800 flex items-center gap-1">
            <i class="fa fa-plus-circle"></i> Add Author
          </button>
        </div>
        <div id="authorList" class="space-y-2">
          <?php foreach ($members_list as $auth): ?>
            <div class="flex items-center gap-2 author-item">
              <input type="text" name="members[]" required placeholder="Full Name (e.g. Herman R. Agustin Jr.)" 
                     value="<?php echo htmlspecialchars($auth) ?>"
                     class="flex-grow text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
              <button type="button" class="remove-author-btn w-9 h-9 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors">
                <i class="fa fa-trash text-xs"></i>
              </button>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Abstract Textarea -->
      <div>
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Executive Abstract <span class="text-rose-500">*</span></label>
        <textarea name="abstract" required rows="6" placeholder="Provide background, objective, methodology, key findings, and conclusion..." 
                  class="w-full text-xs font-normal rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all leading-relaxed"><?php echo htmlspecialchars(html_entity_decode($archive['abstract'] ?? '')) ?></textarea>
      </div>

      <!-- Keywords Multi-Input -->
      <div>
        <div class="flex items-center justify-between mb-2">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Subject Keywords</label>
          <button type="button" id="addKeywordBtn" class="text-xs font-bold text-brand-600 hover:text-brand-800 flex items-center gap-1">
            <i class="fa fa-plus-circle"></i> Add Keyword
          </button>
        </div>
        <div id="keywordList" class="space-y-2">
          <?php foreach ($keywords_list as $kw): ?>
            <div class="flex items-center gap-2 keyword-item">
              <input type="text" name="keywords[]" placeholder="e.g. Inventory Management, SDLC, ISO 9126" 
                     value="<?php echo htmlspecialchars($kw) ?>"
                     class="flex-grow text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
              <button type="button" class="remove-keyword-btn w-9 h-9 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors">
                <i class="fa fa-trash text-xs"></i>
              </button>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- File Uploads -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-slate-100">
        
        <!-- Cover Banner Upload & Management -->
        <div class="space-y-3">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Cover Banner (PNG / JPEG)</label>
          
          <?php if ($has_existing_banner): ?>
            <!-- Current Cover Banner Card -->
            <div id="currentCoverCard" class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-2xl">
              <img src="<?php echo base_url . $archive['banner_path'] ?>" alt="Cover" class="w-16 h-12 object-cover rounded-xl border border-slate-200 shadow-2xs">
              <div class="min-w-0 flex-1">
                <span class="block text-xs font-bold text-slate-800 truncate">Current Cover Image</span>
                <span class="block text-[11px] text-emerald-600 font-medium">Uploaded</span>
              </div>
              <button type="button" id="removeCoverBtn" class="px-3 py-1.5 text-xs font-semibold text-rose-600 hover:text-white hover:bg-rose-600 border border-rose-200 rounded-xl transition-colors flex items-center gap-1.5">
                <i class="fa fa-trash-can"></i>
                <span>Remove</span>
              </button>
            </div>

            <!-- Removed Cover Banner Alert (Hidden initially) -->
            <div id="coverRemovedNotice" class="hidden p-3 bg-rose-50 border border-rose-200 rounded-2xl flex items-center justify-between">
              <div class="flex items-center gap-2 text-rose-700 text-xs font-semibold">
                <i class="fa fa-circle-exclamation text-rose-500"></i>
                <span>Cover photo marked for removal</span>
              </div>
              <button type="button" id="undoRemoveCoverBtn" class="text-xs font-bold text-brand-600 hover:underline">
                Undo
              </button>
            </div>
          <?php endif; ?>

          <input type="hidden" name="remove_img" id="removeCoverInput" value="0">

          <div class="border-2 border-dashed border-slate-200 rounded-2xl p-4 text-center hover:border-brand-400 transition-colors bg-slate-50/50">
            <input type="file" name="img" accept="image/png, image/jpeg" id="coverInput" class="hidden">
            <label for="coverInput" class="cursor-pointer block">
              <i class="fa fa-image text-slate-400 text-2xl mb-2"></i>
              <span class="block text-xs font-bold text-slate-700">
                <?php echo $has_existing_banner ? 'Upload New Cover Photo' : 'Choose Cover Image' ?>
              </span>
              <span class="text-[10px] text-slate-400">Standardized to 1280x720</span>
            </label>
            <div id="coverPreview" class="mt-2 text-xs text-brand-600 font-semibold truncate"></div>
          </div>
        </div>

        <!-- PDF Manuscript Upload & Management -->
        <div class="space-y-3">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
            Academic Manuscript (PDF) <span class="text-slate-400 font-normal lowercase text-[11px]">(optional)</span>
          </label>

          <?php if ($has_existing_doc): ?>
            <!-- Current PDF Card -->
            <div id="currentPdfCard" class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-2xl">
              <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa fa-file-pdf"></i>
              </div>
              <div class="min-w-0 flex-1">
                <span class="block text-xs font-bold text-slate-800 truncate">Current Manuscript Attached</span>
                <a href="<?php echo base_url . $archive['document_path'] ?>" target="_blank" class="text-[11px] text-brand-600 hover:underline inline-flex items-center gap-1 font-medium">
                  View PDF <i class="fa fa-arrow-up-right-from-square text-[9px]"></i>
                </a>
              </div>
              <button type="button" id="removePdfBtn" class="px-3 py-1.5 text-xs font-semibold text-rose-600 hover:text-white hover:bg-rose-600 border border-rose-200 rounded-xl transition-colors flex items-center gap-1.5">
                <i class="fa fa-trash-can"></i>
                <span>Remove</span>
              </button>
            </div>

            <!-- Removed PDF Alert (Hidden initially) -->
            <div id="pdfRemovedNotice" class="hidden p-3 bg-rose-50 border border-rose-200 rounded-2xl flex items-center justify-between">
              <div class="flex items-center gap-2 text-rose-700 text-xs font-semibold">
                <i class="fa fa-circle-exclamation text-rose-500"></i>
                <span>PDF manuscript marked for removal</span>
              </div>
              <button type="button" id="undoRemovePdfBtn" class="text-xs font-bold text-brand-600 hover:underline">
                Undo
              </button>
            </div>
          <?php endif; ?>

          <input type="hidden" name="remove_pdf" id="removePdfInput" value="0">

          <div class="border-2 border-dashed border-slate-200 rounded-2xl p-4 text-center hover:border-brand-400 transition-colors bg-slate-50/50">
            <input type="file" name="pdf" accept="application/pdf" id="pdfInput" class="hidden">
            <label for="pdfInput" class="cursor-pointer block">
              <i class="fa fa-file-pdf text-rose-500 text-2xl mb-2"></i>
              <span class="block text-xs font-bold text-slate-700">
                <?php echo $has_existing_doc ? 'Upload Replacement PDF' : 'Attach PDF Manuscript' ?>
              </span>
              <span class="text-[10px] text-slate-400">Strict application/pdf MIME type</span>
            </label>
            <div id="pdfPreview" class="mt-2 text-xs text-rose-600 font-semibold truncate"></div>
          </div>
        </div>

      </div>

      <!-- Submission Button -->
      <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
        <a href="<?php echo base_url ?>facilitator/?page=my_archives" class="px-5 py-3 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold transition-colors">
          Cancel
        </a>
        <button type="submit" id="submitBtn" class="px-6 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs uppercase tracking-wider shadow-md transition-all flex items-center gap-2">
          <i class="fa fa-paper-plane"></i>
          <span><?php echo $id > 0 ? 'Update & Resubmit Archive' : 'Submit Archive for Review' ?></span>
        </button>
      </div>

    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const authorList = document.getElementById('authorList');
  const addAuthorBtn = document.getElementById('addAuthorBtn');
  const keywordList = document.getElementById('keywordList');
  const addKeywordBtn = document.getElementById('addKeywordBtn');
  const form = document.getElementById('archiveForm');
  const submitBtn = document.getElementById('submitBtn');

  // Add author row
  addAuthorBtn?.addEventListener('click', function() {
    const div = document.createElement('div');
    div.className = 'flex items-center gap-2 author-item';
    div.innerHTML = `
      <input type="text" name="members[]" required placeholder="Full Name (e.g. Member Name)" 
             class="flex-grow text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
      <button type="button" class="remove-author-btn w-9 h-9 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors">
        <i class="fa fa-trash text-xs"></i>
      </button>
    `;
    authorList.appendChild(div);
  });

  // Remove author row
  authorList?.addEventListener('click', function(e) {
    if (e.target.closest('.remove-author-btn')) {
      if (authorList.querySelectorAll('.author-item').length > 1) {
        e.target.closest('.author-item').remove();
      } else {
        alert_toast('At least one author is required.', 'error');
      }
    }
  });

  // Add keyword row
  addKeywordBtn?.addEventListener('click', function() {
    const div = document.createElement('div');
    div.className = 'flex items-center gap-2 keyword-item';
    div.innerHTML = `
      <input type="text" name="keywords[]" placeholder="Keyword tag" 
             class="flex-grow text-xs rounded-xl border border-slate-200 bg-slate-50/50 p-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
      <button type="button" class="remove-keyword-btn w-9 h-9 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors">
        <i class="fa fa-trash text-xs"></i>
      </button>
    `;
    keywordList.appendChild(div);
  });

  // Remove keyword row
  keywordList?.addEventListener('click', function(e) {
    if (e.target.closest('.remove-keyword-btn')) {
      if (keywordList.querySelectorAll('.keyword-item').length > 1) {
        e.target.closest('.keyword-item').remove();
      }
    }
  });

  // File management: Cover Photo
  const removeCoverBtn = document.getElementById('removeCoverBtn');
  const undoRemoveCoverBtn = document.getElementById('undoRemoveCoverBtn');
  const removeCoverInput = document.getElementById('removeCoverInput');
  const currentCoverCard = document.getElementById('currentCoverCard');
  const coverRemovedNotice = document.getElementById('coverRemovedNotice');
  const coverInput = document.getElementById('coverInput');
  const coverPreview = document.getElementById('coverPreview');

  removeCoverBtn?.addEventListener('click', function() {
    if (removeCoverInput) removeCoverInput.value = '1';
    currentCoverCard?.classList.add('hidden');
    coverRemovedNotice?.classList.remove('hidden');
    if (coverInput) coverInput.value = '';
    if (coverPreview) coverPreview.textContent = '';
  });

  undoRemoveCoverBtn?.addEventListener('click', function() {
    if (removeCoverInput) removeCoverInput.value = '0';
    coverRemovedNotice?.classList.add('hidden');
    currentCoverCard?.classList.remove('hidden');
  });

  coverInput?.addEventListener('change', function() {
    if (this.files && this.files[0]) {
      coverPreview.textContent = 'Selected: ' + this.files[0].name;
      // If a new cover is picked, cancel deletion flag and show new replacement state
      if (removeCoverInput) removeCoverInput.value = '0';
      coverRemovedNotice?.classList.add('hidden');
      currentCoverCard?.classList.add('hidden');
    } else {
      coverPreview.textContent = '';
    }
  });

  // File management: PDF Manuscript
  const removePdfBtn = document.getElementById('removePdfBtn');
  const undoRemovePdfBtn = document.getElementById('undoRemovePdfBtn');
  const removePdfInput = document.getElementById('removePdfInput');
  const currentPdfCard = document.getElementById('currentPdfCard');
  const pdfRemovedNotice = document.getElementById('pdfRemovedNotice');
  const pdfInput = document.getElementById('pdfInput');
  const pdfPreview = document.getElementById('pdfPreview');

  removePdfBtn?.addEventListener('click', function() {
    if (removePdfInput) removePdfInput.value = '1';
    currentPdfCard?.classList.add('hidden');
    pdfRemovedNotice?.classList.remove('hidden');
    if (pdfInput) pdfInput.value = '';
    if (pdfPreview) pdfPreview.textContent = '';
  });

  undoRemovePdfBtn?.addEventListener('click', function() {
    if (removePdfInput) removePdfInput.value = '0';
    pdfRemovedNotice?.classList.add('hidden');
    currentPdfCard?.classList.remove('hidden');
  });

  pdfInput?.addEventListener('change', function() {
    if (this.files && this.files[0]) {
      pdfPreview.textContent = 'Selected: ' + this.files[0].name;
      // If a new PDF is attached, cancel deletion flag and show new replacement state
      if (removePdfInput) removePdfInput.value = '0';
      pdfRemovedNotice?.classList.add('hidden');
      currentPdfCard?.classList.add('hidden');
    } else {
      pdfPreview.textContent = '';
    }
  });

  // Form submit
  form?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(form);
    const archiveId = parseInt(formData.get('id') || '0', 10);
    const isEdit = archiveId > 0;
    const hasExistingDoc = <?php echo (!empty($archive['document_path'])) ? 'true' : 'false' ?>;
    const pdfFileInput = document.getElementById('pdfInput');

    // Validation checks
    const titleVal = (formData.get('title') || '').trim();
    if (!titleVal) {
      alert_toast('Please enter the project / thesis title.', 'warning');
      return;
    }
    if (!formData.get('course_id')) {
      alert_toast('Please select a degree program.', 'warning');
      return;
    }
    if (!formData.get('year')) {
      alert_toast('Please select an academic year.', 'warning');
      return;
    }
    const abstractVal = (formData.get('abstract') || '').trim();
    if (!abstractVal) {
      alert_toast('Please provide an executive abstract.', 'warning');
      return;
    }

    confirm_modal({
      title: isEdit ? 'Submit Revised Archive' : 'Submit Research Archive',
      message: isEdit 
        ? 'Are you ready to submit your revised document and metadata for administrative re-evaluation?' 
        : 'Are you sure you want to submit this research study? It will be submitted to repository administrators for verification and public release.',
      type: 'primary',
      confirmText: isEdit ? 'Submit Revisions' : 'Submit Archive',
      onConfirm: () => {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Submitting...';

        fetch(_base_url_ + 'classes/Master.php?f=save_archive', {
          method: 'POST',
          body: formData
        })
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') {
            alert_toast(data.msg || 'Archive saved successfully!', 'success');
            setTimeout(() => {
              window.location.href = _base_url_ + 'facilitator/?page=my_archives';
            }, 1200);
          } else {
            alert_toast(data.msg || 'An error occurred.', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa fa-paper-plane"></i> ' + (isEdit ? 'Update & Resubmit Archive' : 'Submit Archive for Review');
          }
        })
        .catch(err => {
          console.error(err);
          alert_toast('Server error occurred during submission.', 'error');
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="fa fa-paper-plane"></i> ' + (isEdit ? 'Update & Resubmit Archive' : 'Submit Archive for Review');
        });
      }
    });
  });
});
</script>
