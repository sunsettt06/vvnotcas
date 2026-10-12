<?php
// Permanent developer photos from uploads/developers/
function get_dev_photo($filename, $fallback_meta = '') {
    global $_settings;
    if (is_file(base_app . 'uploads/developers/' . $filename)) {
        return 'uploads/developers/' . $filename;
    }
    if (!empty($fallback_meta)) {
        $meta_val = $_settings->info($fallback_meta);
        if (!empty($meta_val) && is_file(base_app . explode('?', $meta_val)[0])) {
            return $meta_val;
        }
    }
    return '';
}

$dev_photo_team = get_dev_photo('VVN OTCAS Team.jpg', 'dev_photo_team') ?: 'uploads/developers/team.jpg';
$dev_photo_trisha = get_dev_photo('Trisha D. Abarracoso.jpg', 'dev_photo_trisha') ?: 'uploads/developers/trisha.jpg';
$dev_photo_carlo = get_dev_photo('Carlo James D. Forca.jpg', 'dev_photo_carlo') ?: 'uploads/developers/carlo.jpg';
$dev_photo_christian = get_dev_photo('Christian M. Macayana.jpg', 'dev_photo_christian') ?: 'uploads/developers/christian.jpg';
$dev_photo_adviser = get_dev_photo('Roderick F. Mayo.jpg', 'dev_photo_adviser') ?: 'uploads/developers/adviser.jpg';

// Helper to get web-safe URL for files with spaces
function dev_photo_url($path) {
    if (empty($path)) return '';
    $parts = explode('/', $path);
    $encoded_parts = array_map('rawurlencode', $parts);
    return base_url . implode('/', $encoded_parts);
}

// Check capstone archive ID for VVN OTCAS
$vvn_archive_id = 70;
$chk_arch = $conn->query("SELECT id FROM archive_list WHERE title LIKE '%Virtual Vault Nexus%' ORDER BY id DESC LIMIT 1");
if ($chk_arch && $chk_arch->num_rows > 0) {
    $vvn_archive_id = $chk_arch->fetch_assoc()['id'];
}
?>

<!-- Header Banner -->
<div class="bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-white py-12 border-b border-slate-800 relative overflow-hidden">
  <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-brand-500/10 blur-3xl pointer-events-none"></div>
  <div class="absolute -left-20 -bottom-20 w-80 h-80 rounded-full bg-indigo-500/10 blur-3xl pointer-events-none"></div>

  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
    <div class="flex flex-wrap items-center justify-center gap-2 mb-3">
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 text-xs font-semibold backdrop-blur-sm">
        <i class="fa fa-school text-[11px]"></i> Clarendon College Inc.
      </span>
    </div>

    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white mb-3">
      Developers of Virtual Vault Nexus
    </h1>

    <p class="text-sm sm:text-base text-slate-300 max-w-2xl mx-auto leading-relaxed">
      Meet the student developers and research adviser behind <strong>VVN OTCAS</strong>, a capstone project that gained an award for organizing and archiving student research at Clarendon College.
    </p>

    <!-- Three Awards displayed before View Capstone Project (without indicating who won which award) -->
    <div class="flex flex-wrap items-center justify-center gap-2.5 mt-6 mb-6">
      <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-200 text-xs font-semibold backdrop-blur-sm">
        <i class="fa fa-trophy text-amber-300 text-[11px]"></i> Best Capstone Project
      </span>
      <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-200 text-xs font-semibold backdrop-blur-sm">
        <i class="fa fa-medal text-amber-300 text-[11px]"></i> Best in Capstone
      </span>
      <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-200 text-xs font-semibold backdrop-blur-sm">
        <i class="fa fa-laptop-code text-amber-300 text-[11px]"></i> Programmer of the Year
      </span>
    </div>

    <!-- View Capstone Project Button -->
    <div class="flex items-center justify-center">
      <a href="<?php echo base_url ?>?page=view_archive&id=<?php echo $vvn_archive_id ?>" 
         class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white font-bold text-xs uppercase tracking-wider shadow-lg shadow-brand-900/40 transition-all">
        <i class="fa fa-file-lines text-xs"></i>
        <span>View Capstone Project</span>
      </a>
    </div>
  </div>
</div>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">

  <!-- Group / Team Photo Showcase -->
  <section class="bg-white rounded-3xl overflow-hidden border border-slate-200/90 shadow-sm hover:shadow-md transition-shadow">
    <!-- Unobstructed High-Resolution Team Photo -->
    <div class="relative w-full bg-slate-950 overflow-hidden" id="teamPhotoContainer">
      <?php if (!empty($dev_photo_team) && is_file(base_app . $dev_photo_team)): ?>
        <img src="<?php echo dev_photo_url($dev_photo_team) ?>" 
             alt="VVN OTCAS Development Team" 
             id="teamPhotoImg"
             class="w-full h-auto object-cover block">
      <?php else: ?>
        <div class="p-16 text-center text-slate-400 space-y-3" id="teamPhotoPlaceholder">
          <div class="w-16 h-16 rounded-2xl bg-slate-800 text-slate-300 flex items-center justify-center text-2xl mx-auto">
            <i class="fa fa-image"></i>
          </div>
          <div>
            <h3 class="text-base font-bold text-white">Team Photo</h3>
            <p class="text-xs text-slate-400 max-w-md mx-auto mt-1">
              Virtual Vault Nexus Development Team
            </p>
          </div>
        </div>
      <?php endif; ?>

      <!-- Vibrant Celebratory Team Showcase Overlay -->
      <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/95 via-slate-950/30 to-transparent backdrop-blur-sm pt-16 sm:pt-20 pb-5 sm:pb-6 px-4 sm:px-6 text-center flex flex-col items-center justify-end"
           style="mask-image: linear-gradient(to top, black 60%, rgba(0,0,0,0.2) 85%, transparent 100%); -webkit-mask-image: linear-gradient(to top, black 60%, rgba(0,0,0,0.2) 85%, transparent 100%);">
        
        <!-- Institution & Batch Pill -->
        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/20 text-slate-100 text-xs font-semibold backdrop-blur-md shadow-sm mb-2">
          <i class="fa fa-graduation-cap text-amber-400 text-xs"></i>
          <span>BSIS Set A Class of 2025</span>
        </div>

        <!-- Dynamic Vibrant Title with Warm Gradient Accent -->
        <h2 class="text-2xl sm:text-3xl md:text-4xl font-black tracking-tight text-white drop-shadow-lg">
          VVN OTCAS <span class="text-transparent bg-clip-text bg-gradient-to-r from-rose-400 via-amber-300 to-amber-200">Team</span>
        </h2>

        <!-- Interactive Vibrant Role Chips Matching the 3 Developers in the Photo -->
        <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-2.5 mt-2.5">
        </div>
      </div>
    </div>
  </section>

  <!-- Developer Profiles Grid -->
  <div>
    <div class="text-center max-w-2xl mx-auto mb-8">
      <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Developers and Research Adviser</h2>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

      <!-- Member 1: Trisha D. Abarracoso -->
      <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm relative flex flex-col justify-between hover:shadow-lg transition-shadow">
        <div class="space-y-4">
          <!-- Profile Photo -->
          <div class="w-28 h-28 mx-auto rounded-2xl overflow-hidden border-2 border-slate-200 bg-slate-50 shadow-md flex items-center justify-center text-brand-600 text-3xl font-bold">
            <?php if (!empty($dev_photo_trisha) && is_file(base_app . $dev_photo_trisha)): ?>
              <img src="<?php echo dev_photo_url($dev_photo_trisha) ?>" 
                   id="img_trisha" alt="Trisha D. Abarracoso" class="w-full h-full object-cover">
            <?php else: ?>
              <span id="initials_trisha">TA</span>
            <?php endif; ?>
          </div>

          <!-- Name & Role -->
          <div class="text-center space-y-1">
            <h3 class="text-lg font-bold text-slate-900">Trisha D. Abarracoso</h3>
            <p class="text-xs font-semibold text-brand-700 uppercase tracking-wider">Project Manager & Programmer</p>
            <p class="text-[11px] text-slate-500"></p>
          </div>
        </div>
      </div>

      <!-- Member 2: Carlo James D. Forca -->
      <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm relative flex flex-col justify-between hover:shadow-lg transition-shadow">
        <div class="space-y-4">
          <!-- Profile Photo -->
          <div class="w-28 h-28 mx-auto rounded-2xl overflow-hidden border-2 border-slate-200 bg-sky-50 shadow-md flex items-center justify-center text-sky-600 text-3xl font-bold">
            <?php if (!empty($dev_photo_carlo) && is_file(base_app . $dev_photo_carlo)): ?>
              <img src="<?php echo dev_photo_url($dev_photo_carlo) ?>" 
                   id="img_carlo" alt="Carlo James D. Forca" class="w-full h-full object-cover">
            <?php else: ?>
              <span id="initials_carlo">CF</span>
            <?php endif; ?>
          </div>

          <!-- Name & Role -->
          <div class="text-center space-y-1">
            <h3 class="text-lg font-bold text-slate-900">Carlo James D. Forca</h3>
            <p class="text-xs font-semibold text-sky-700 uppercase tracking-wider">Technical Writer</p>
            <p class="text-[11px] text-slate-500"></p>
          </div>
        </div>
      </div>

      <!-- Member 3: Christian M. Macayana Jr. -->
      <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm relative flex flex-col justify-between hover:shadow-lg transition-shadow">
        <div class="space-y-4">
          <!-- Profile Photo -->
          <div class="w-28 h-28 mx-auto rounded-2xl overflow-hidden border-2 border-slate-200 bg-emerald-50 shadow-md flex items-center justify-center text-emerald-600 text-3xl font-bold">
            <?php if (!empty($dev_photo_christian) && is_file(base_app . $dev_photo_christian)): ?>
              <img src="<?php echo dev_photo_url($dev_photo_christian) ?>" 
                   id="img_christian" alt="Christian M. Macayana Jr." class="w-full h-full object-cover">
            <?php else: ?>
              <span id="initials_christian">CM</span>
            <?php endif; ?>
          </div>

          <!-- Name & Role -->
          <div class="text-center space-y-1">
            <h3 class="text-lg font-bold text-slate-900">Christian M. Macayana Jr.</h3>
            <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wider">System Analyst</p>
            <p class="text-[11px] text-slate-500"></p>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Research Adviser Card -->
  <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-6 sm:p-8 text-white border border-slate-800 shadow-xl flex flex-col md:flex-row items-center justify-between gap-6">
    <div class="flex flex-col md:flex-row items-center gap-6 text-center md:text-left">
      <div class="w-28 h-28 flex-shrink-0 mx-auto md:mx-0 rounded-2xl overflow-hidden border-2 border-indigo-400 bg-indigo-900/40 shadow-inner flex items-center justify-center text-indigo-300 text-3xl font-bold">
        <?php if (!empty($dev_photo_adviser) && is_file(base_app . $dev_photo_adviser)): ?>
          <img src="<?php echo dev_photo_url($dev_photo_adviser) ?>" 
               id="img_adviser" alt="Roderick F. Mayo" class="w-full h-full object-cover">
        <?php else: ?>
          <span id="initials_adviser">RM</span>
        <?php endif; ?>
      </div>

      <div class="space-y-1">
        <h3 class="text-xl sm:text-2xl font-bold text-white">Roderick F. Mayo</h3>
        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-300">Research Adviser / Facilitator</p>
        <p class="text-[11px] text-slate-400">Information Systems Department &bull; Clarendon College Inc.</p>
      </div>
    </div>
  </div>

</div>
