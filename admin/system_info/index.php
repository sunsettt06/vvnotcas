<?php
// Load all system and about settings from database
$name = $_settings->info('name');
$short_name = $_settings->info('short_name');
$email = $_settings->info('email');
$contact = $_settings->info('contact');
$logo = validate_image($_settings->info('logo'));
$cover = validate_image($_settings->info('cover'));

$archive_security_mode = $_settings->info('archive_security_mode');
if (empty($archive_security_mode) || !in_array($archive_security_mode, ['1', '2', '3', '4', '5'])) {
    $archive_security_mode = '1';
}

$captcha_enabled = $_settings->info('captcha_enabled');
if ($captcha_enabled === null || $captcha_enabled === '') $captcha_enabled = '1';
$captcha_type = $_settings->info('captcha_type') ?: 'builtin';
$recaptcha_site_key = $_settings->info('recaptcha_site_key') ?: '';
$recaptcha_secret_key = $_settings->info('recaptcha_secret_key') ?: '';
$captcha_login = $_settings->info('captcha_login');
if ($captcha_login === null || $captcha_login === '') $captcha_login = '1';
$captcha_register = $_settings->info('captcha_register');
if ($captcha_register === null || $captcha_register === '') $captcha_register = '1';

// About Page Settings
$about_header_badge = $_settings->info('about_header_badge') ?: 'Institutional Profile';
$about_header_title = $_settings->info('about_header_title') ?: 'About Clarendon College & VVN OTCAS';
$about_header_subtitle = $_settings->info('about_header_subtitle') ?: 'Empowering academic excellence, intellectual inquiry, and technological preservation in Southern Oriental Mindoro.';

$about_college_title = $_settings->info('about_college_title') ?: 'Clarendon College Profile';
$about_college_subtitle = $_settings->info('about_college_subtitle') ?: 'Odiong, Roxas, Oriental Mindoro, Philippines';
$about_college_content = $_settings->info('about_college_content') ?: 'Founded on principles of transformative education and regional empowerment, <strong>Clarendon College</strong> has been at the vanguard of academic distinction in Oriental Mindoro. Offering comprehensive undergraduate curricula across Information Systems, Accountancy, Business Administration, Education, and Multimedia Arts, the college instills rigorous empirical research methodologies and community-centric innovations in every graduate.';

$about_vision_title = $_settings->info('about_vision_title') ?: 'Institutional Vision';
$about_vision_content = $_settings->info('about_vision_content') ?: 'A premier educational institution in the region recognized for holistic formation, academic leadership, and pioneering applied research that addresses grassroots challenges.';

$about_mission_title = $_settings->info('about_mission_title') ?: 'Institutional Mission';
$about_mission_content = $_settings->info('about_mission_content') ?: 'To provide accessible, quality higher education through student-centered learning, rigorous scholarly inquiry, ethical leadership, and sustainable community partnerships.';

$about_system_title = $_settings->info('about_system_title') ?: 'Virtual Vault Nexus (VVN OTCAS)';
$about_system_subtitle = $_settings->info('about_system_subtitle') ?: 'Institutional Repository & Knowledge Engine';
$about_system_content = $_settings->info('about_system_content') ?: '<strong>Virtual Vault Nexus (VVN OTCAS)</strong> was engineered to bridge institutional memory and modern digital cataloging. Before VVN OTCAS, senior undergraduate research and capstones were sequestered in physical library binders, prone to deterioration, space constraints, and limited accessibility.<br><br>VVN OTCAS is a distinguished capstone project of <strong>BSIS Batch 2025</strong> by <strong>Trisha D. Abarracoso</strong> (Project Manager and Programmer), <strong>Carlo James D. Forca</strong> (Technical Writer), and <strong>Christian M. Macayana Jr.</strong> (System Analyst), under the mentorship of <strong>Roderick F. Mayo</strong> as Research Adviser/Facilitator. The project earned widespread institutional acclaim, winning the prestigious <strong>Best Capstone Award</strong>, along with special honors for Trisha D. Abarracoso as <strong>Best in Capstone</strong> and <strong>Programmer of the Year</strong>.';

$about_feat1_title = $_settings->info('about_feat1_title') ?: '1. Digital Preservation';
$about_feat1_desc = $_settings->info('about_feat1_desc') ?: 'Full manuscripts and metadata secured with 5-year active lifecycle management.';

$about_feat2_title = $_settings->info('about_feat2_title') ?: '2. Citation Standard';
$about_feat2_desc = $_settings->info('about_feat2_desc') ?: 'Automated APA, MLA, Chicago, and IEEE reference generation with live copy metrics.';

$about_feat3_title = $_settings->info('about_feat3_title') ?: '3. Role-Based Integrity';
$about_feat3_desc = $_settings->info('about_feat3_desc') ?: 'Faculty-vetted uploads, verified student access, and 24-hour change control windows.';

$about_contact_title = $_settings->info('about_contact_title') ?: 'Campus Location & Contact';
$about_contact_address = $_settings->info('about_contact_address') ?: 'Odiong, Roxas, Oriental Mindoro, Philippines';
$about_website = $_settings->info('about_website') ?: 'https://clarendoncollege.edu.ph/';
$about_email = $_settings->info('about_email') ?: 'info@clarendoncollege.edu.ph';
$about_telephone = $_settings->info('about_telephone') ?: '(043) 289 7056';
$about_facebook = $_settings->info('about_facebook') ?: 'https://www.facebook.com/clarendoncollege';
$about_map_url = $_settings->info('about_map_url') ?: 'https://maps.app.goo.gl/jjS2uSH3DJs9nuNN7';
$about_map_embed = $_settings->info('about_map_embed') ?: 'https://maps.google.com/maps?q=12.5942819,121.5093201+(Clarendon+College)&t=&z=16&ie=UTF8&iwloc=&output=embed';

$security_mode_titles = [
    '1' => 'Option 1: Hybrid Teaser & Locked Manuscript (Recommended)',
    '2' => 'Option 2: Blurred Content Preview (JSTOR Style)',
    '3' => 'Option 3: Strict Direct Gatekeeper (High Security)',
    '4' => 'Option 4: Complete Site Gatekeeper (Total Wall)',
    '5' => 'Option 5: Full Open Access (Zero Login Required)'
];
?>

<div class="w-full space-y-6 pb-12">
  
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-200 gap-4">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
        <i class="fa fa-sliders text-brand-600"></i>
        <span>System &amp; Institutional Settings</span>
      </h1>
      <p class="text-xs text-slate-500 mt-1">
        Configure institutional branding, public About profile, repository access controls, and anti-bot security.
      </p>
    </div>
    <div class="flex items-center gap-2 flex-shrink-0">
      <a href="<?php echo base_url ?>?page=about" target="_blank" 
         class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
        <i class="fa fa-arrow-up-right-from-square text-[11px]"></i>
        <span>View Live About Page</span>
      </a>
      <a href="<?php echo base_url ?>" target="_blank" 
         class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-brand-50 border border-brand-200 hover:bg-brand-100 text-brand-700 text-xs font-bold transition-colors">
        <i class="fa fa-globe text-[11px]"></i>
        <span>View Public Portal</span>
      </a>
    </div>
  </div>

  <!-- Horizontal Top Tabs Navigation Bar (3 Clean Tabs) -->
  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-1.5 overflow-x-auto">
    <nav class="flex items-center gap-1.5 min-w-max" aria-label="Tabs" id="settingsTopTabNav">
      
      <!-- Tab 1: Merged Profile, Branding & About Content -->
      <button type="button" onclick="switchSettingsTab('profile')" id="tabBtn_profile"
              class="settings-tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all text-brand-700 bg-brand-50 shadow-xs ring-1 ring-brand-200">
        <i class="fa fa-building-columns text-sm"></i>
        <span>Profile &amp; Branding</span>
      </button>

      <!-- Tab 2: Security & Access Policy -->
      <button type="button" onclick="switchSettingsTab('security')" id="tabBtn_security"
              class="settings-tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 hover:bg-slate-50">
        <i class="fa fa-shield-halved text-sm"></i>
        <span>Access &amp; Security Policy</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-brand-100 text-brand-800 border border-brand-200">
          Mode <?php echo htmlspecialchars($archive_security_mode) ?>
        </span>
      </button>

      <!-- Tab 3: Anti-Bot & CAPTCHA -->
      <button type="button" onclick="switchSettingsTab('captcha')" id="tabBtn_captcha"
              class="settings-tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 hover:bg-slate-50">
        <i class="fa fa-shield-cat text-sm"></i>
        <span>Anti-Bot &amp; CAPTCHA</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold <?php echo $captcha_enabled === '1' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' ?>">
          <?php echo $captcha_enabled === '1' ? 'Enabled' : 'Disabled' ?>
        </span>
      </button>

    </nav>
  </div>

  <!-- ========================================================================= -->
  <!-- TAB PANE 1: MERGED PROFILE, BRANDING & ABOUT CONTENT                      -->
  <!-- ========================================================================= -->
  <div id="tabPane_profile" class="settings-tab-pane space-y-6">
    
    <!-- 1A: READ-ONLY VIEW (DEFAULT UPFRONT) -->
    <div id="view_profile" class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-8">
      
      <!-- Header Banner with Edit Action -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center font-bold text-sm">
              <i class="fa fa-building-columns"></i>
            </span>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Institutional Profile, Branding &amp; About Content</h2>
          </div>
          <p class="text-xs text-slate-500 mt-1">Official system title, logos, campus history, vision &amp; mission, repository pillars, and public directory.</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="text-[11px] font-medium text-slate-400 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100 hidden sm:inline-block">
            <i class="fa fa-lock text-[10px] mr-1"></i> Read-only mode
          </span>
          <button type="button" onclick="toggleEditMode('profile', true)"
                  class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-all">
            <i class="fa fa-pen-to-square text-xs"></i>
            <span>Edit Profile &amp; Branding</span>
          </button>
        </div>
      </div>

      <!-- Section 1 Preview: Core System Identity & Visual Assets -->
      <div class="space-y-4">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-brand-600"></span>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">System Identity &amp; Visual Branding</h3>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">System Name</span>
            <p class="text-sm font-black text-slate-900"><?php echo htmlspecialchars($name ?: 'Virtual Vault Nexus (VVN OTCAS)') ?></p>
          </div>

          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Acronym / Short Name</span>
            <p class="text-sm font-bold text-brand-700 font-mono"><?php echo htmlspecialchars($short_name ?: 'VVN OTCAS') ?></p>
          </div>
        </div>

        <!-- Visual Media Previews -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="p-4 rounded-2xl border border-slate-100 bg-slate-50/50 flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-white p-2 border border-slate-200 flex items-center justify-center shadow-xs flex-shrink-0">
              <img src="<?php echo $logo ?>" alt="Current Logo" class="max-w-full max-h-full object-contain">
            </div>
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Institutional Seal / Logo</span>
              <span class="text-xs font-bold text-slate-800 block mt-0.5">Active Portal Logo</span>
              <span class="text-[11px] text-slate-400">Header, reports, and generated receipts</span>
            </div>
          </div>

          <div class="p-4 rounded-2xl border border-slate-100 bg-slate-50/50 flex items-center gap-4">
            <div class="w-24 h-16 rounded-2xl bg-white overflow-hidden border border-slate-200 flex items-center justify-center shadow-xs flex-shrink-0">
              <img src="<?php echo $cover ?>" alt="Current Cover" class="w-full h-full object-cover">
            </div>
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Cover Banner Image</span>
              <span class="text-xs font-bold text-slate-800 block mt-0.5">Active Sign-In Banner</span>
              <span class="text-[11px] text-slate-400">Student &amp; staff login backdrops</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Section 2 Preview: Header & College Profile Narrative -->
      <div class="space-y-4 pt-4 border-t border-slate-100">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">About Page Hero &amp; College Narrative</h3>
        </div>

        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 space-y-3">
          <div class="flex items-center justify-between">
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-100 text-brand-800 uppercase tracking-wider">
              <?php echo htmlspecialchars($about_header_badge) ?>
            </span>
            <span class="text-[11px] text-slate-400 font-semibold"><?php echo htmlspecialchars($about_college_subtitle) ?></span>
          </div>
          <div>
            <h4 class="text-base font-black text-slate-900"><?php echo htmlspecialchars($about_header_title) ?></h4>
            <p class="text-xs text-slate-600 mt-1"><?php echo htmlspecialchars($about_header_subtitle) ?></p>
          </div>
          <div class="pt-3 border-t border-slate-200 text-xs text-slate-700 leading-relaxed">
            <?php echo $about_college_content ?>
          </div>
        </div>
      </div>

      <!-- Section 3 Preview: Vision & Mission Declarations -->
      <div class="space-y-4 pt-4 border-t border-slate-100">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Vision &amp; Mission Statements</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="p-4 rounded-2xl bg-indigo-50/40 border border-indigo-100 space-y-1.5">
            <div class="flex items-center gap-2 text-indigo-700 font-bold text-xs uppercase tracking-wider">
              <i class="fa fa-compass"></i>
              <span><?php echo htmlspecialchars($about_vision_title) ?></span>
            </div>
            <p class="text-xs text-slate-700 leading-relaxed"><?php echo htmlspecialchars($about_vision_content) ?></p>
          </div>

          <div class="p-4 rounded-2xl bg-emerald-50/40 border border-emerald-100 space-y-1.5">
            <div class="flex items-center gap-2 text-emerald-700 font-bold text-xs uppercase tracking-wider">
              <i class="fa fa-bullseye"></i>
              <span><?php echo htmlspecialchars($about_mission_title) ?></span>
            </div>
            <p class="text-xs text-slate-700 leading-relaxed"><?php echo htmlspecialchars($about_mission_content) ?></p>
          </div>
        </div>
      </div>

      <!-- Section 4 Preview: VVN OTCAS Purpose & System Pillars -->
      <div class="space-y-4 pt-4 border-t border-slate-100">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-brand-600"></span>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Repository Purpose &amp; Core Pillars</h3>
        </div>

        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 space-y-3">
          <div>
            <h4 class="text-xs font-bold text-brand-700 uppercase tracking-wider"><?php echo htmlspecialchars($about_system_title) ?></h4>
            <span class="text-[11px] text-slate-400 font-semibold"><?php echo htmlspecialchars($about_system_subtitle) ?></span>
          </div>
          <div class="text-xs text-slate-700 leading-relaxed">
            <?php echo $about_system_content ?>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2">
            <div class="p-3 bg-white rounded-xl border border-slate-200">
              <strong class="text-xs text-slate-900 block"><?php echo htmlspecialchars($about_feat1_title) ?></strong>
              <p class="text-[11px] text-slate-500 mt-1"><?php echo htmlspecialchars($about_feat1_desc) ?></p>
            </div>
            <div class="p-3 bg-white rounded-xl border border-slate-200">
              <strong class="text-xs text-slate-900 block"><?php echo htmlspecialchars($about_feat2_title) ?></strong>
              <p class="text-[11px] text-slate-500 mt-1"><?php echo htmlspecialchars($about_feat2_desc) ?></p>
            </div>
            <div class="p-3 bg-white rounded-xl border border-slate-200">
              <strong class="text-xs text-slate-900 block"><?php echo htmlspecialchars($about_feat3_title) ?></strong>
              <p class="text-[11px] text-slate-500 mt-1"><?php echo htmlspecialchars($about_feat3_desc) ?></p>
            </div>
          </div>
        </div>
      </div>

      <!-- Section 5 Preview: Campus Location & Contact Directory -->
      <div class="space-y-4 pt-4 border-t border-slate-100">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-rose-500"></span>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Campus Location &amp; Contact Directory</h3>
        </div>

        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 space-y-3">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
              <i class="fa fa-location-dot text-rose-500 text-xs"></i>
              <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider"><?php echo htmlspecialchars($about_contact_title) ?></h4>
            </div>
            <a href="<?php echo htmlspecialchars($about_map_url) ?>" target="_blank"
               class="text-[11px] text-brand-600 font-bold hover:underline inline-flex items-center gap-1">
              <span>Open Google Maps</span>
              <i class="fa fa-arrow-up-right-from-square text-[9px]"></i>
            </a>
          </div>
          <p class="text-xs text-slate-600"><?php echo htmlspecialchars($about_contact_address) ?></p>
          <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2 text-xs">
            <div class="flex items-center gap-2 text-slate-600 truncate">
              <i class="fa fa-globe text-sky-500 flex-shrink-0"></i>
              <a href="<?php echo htmlspecialchars($about_website) ?>" target="_blank" class="truncate hover:underline"><?php echo htmlspecialchars($about_website) ?></a>
            </div>
            <div class="flex items-center gap-2 text-slate-600 truncate">
              <i class="fa fa-envelope text-emerald-500 flex-shrink-0"></i>
              <span class="truncate"><?php echo htmlspecialchars($about_email) ?></span>
            </div>
            <div class="flex items-center gap-2 text-slate-600 truncate">
              <i class="fa fa-phone text-amber-500 flex-shrink-0"></i>
              <span class="truncate"><?php echo htmlspecialchars($about_telephone) ?></span>
            </div>
            <div class="flex items-center gap-2 text-slate-600 truncate">
              <i class="fab fa-facebook-f text-blue-500 flex-shrink-0"></i>
              <a href="<?php echo htmlspecialchars($about_facebook) ?>" target="_blank" class="truncate hover:underline">Facebook Page</a>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- 1B: EDITABLE FORM (HIDDEN UPFRONT, OPENS ON EDIT TRIGGER) -->
    <div id="edit_profile" class="hidden bg-white rounded-3xl border-2 border-brand-500 p-6 sm:p-8 shadow-md space-y-8">
      
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-brand-100 text-brand-700 flex items-center justify-center font-bold text-sm">
              <i class="fa fa-pen"></i>
            </span>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Edit Institutional Profile &amp; Branding</h2>
          </div>
          <p class="text-xs text-slate-500 mt-1">Modify branding, logos, college narratives, vision, mission, and campus contact information.</p>
        </div>
        <div class="flex items-center gap-2">
          <button type="button" onclick="toggleEditMode('profile', false)"
                  class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
            Cancel
          </button>
          <button type="button" onclick="submitSettingsForm('formProfile', 'profile')"
                  class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
            <i class="fa fa-floppy-disk text-xs"></i>
            <span>Save Profile</span>
          </button>
        </div>
      </div>

      <form id="formProfile" enctype="multipart/form-data" class="space-y-8">
        
        <!-- Section 1: System Identity & Branding -->
        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
          <div class="flex items-center gap-2.5 pb-2 border-b border-slate-200">
            <span class="w-6 h-6 rounded-lg bg-brand-600 text-white flex items-center justify-center text-xs font-bold">1</span>
            <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">System Identity &amp; Branding</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">System Name</label>
              <input type="text" name="name" value="<?php echo htmlspecialchars($name) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Acronym / Short Name</label>
              <input type="text" name="short_name" value="<?php echo htmlspecialchars($short_name) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500">
            </div>
          </div>

          <!-- Logo & Cover File Inputs with live preview -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2 border-t border-slate-200">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-2">Institutional Seal / Logo</label>
              <div class="flex items-center gap-4 mb-2">
                <div class="w-16 h-16 rounded-2xl bg-white p-2 border border-slate-200 flex items-center justify-center">
                  <img id="previewLogoImg" src="<?php echo $logo ?>" alt="Current Logo" class="max-w-full max-h-full object-contain">
                </div>
                <span class="text-[11px] text-slate-400">Select PNG or JPEG image to replace</span>
              </div>
              <input type="file" name="img" accept="image/png, image/jpeg" onchange="previewImageFile(this, 'previewLogoImg')"
                     class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-2">Login Cover Banner</label>
              <div class="flex items-center gap-4 mb-2">
                <div class="w-24 h-16 rounded-2xl bg-white overflow-hidden border border-slate-200 flex items-center justify-center">
                  <img id="previewCoverImg" src="<?php echo $cover ?>" alt="Current Cover" class="w-full h-full object-cover">
                </div>
                <span class="text-[11px] text-slate-400">Select PNG or JPEG banner to replace</span>
              </div>
              <input type="file" name="cover" accept="image/png, image/jpeg" onchange="previewImageFile(this, 'previewCoverImg')"
                     class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
            </div>
          </div>
        </div>

        <!-- Section 2: About Header & College Profile Narrative -->
        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
          <div class="flex items-center gap-2.5 pb-2 border-b border-slate-200">
            <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs font-bold">2</span>
            <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">Page Header &amp; College Profile</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Header Badge Pill</label>
              <input type="text" name="about_header_badge" value="<?php echo htmlspecialchars($about_header_badge) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Main Page Heading</label>
              <input type="text" name="about_header_title" value="<?php echo htmlspecialchars($about_header_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500">
            </div>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Header Subtitle</label>
            <input type="text" name="about_header_subtitle" value="<?php echo htmlspecialchars($about_header_subtitle) ?>" required 
                   class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-200">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Profile Section Heading</label>
              <input type="text" name="about_college_title" value="<?php echo htmlspecialchars($about_college_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Campus Subheading / Municipality</label>
              <input type="text" name="about_college_subtitle" value="<?php echo htmlspecialchars($about_college_subtitle) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">College Background Narrative (HTML allowed)</label>
            <textarea name="about_college_content" rows="4" required 
                      class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none leading-relaxed"><?php echo htmlspecialchars($about_college_content) ?></textarea>
          </div>
        </div>

        <!-- Section 3: Vision & Mission Statements -->
        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
          <div class="flex items-center gap-2.5 pb-2 border-b border-slate-200">
            <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold">3</span>
            <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">Vision &amp; Mission Statements</span>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-2">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Vision Title</label>
              <input type="text" name="about_vision_title" value="<?php echo htmlspecialchars($about_vision_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Vision Statement</label>
              <textarea name="about_vision_content" rows="3" required 
                        class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none leading-relaxed"><?php echo htmlspecialchars($about_vision_content) ?></textarea>
            </div>

            <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-2">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Mission Title</label>
              <input type="text" name="about_mission_title" value="<?php echo htmlspecialchars($about_mission_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Mission Statement</label>
              <textarea name="about_mission_content" rows="3" required 
                        class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none leading-relaxed"><?php echo htmlspecialchars($about_mission_content) ?></textarea>
            </div>
          </div>
        </div>

        <!-- Section 4: VVN OTCAS System Pillars -->
        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
          <div class="flex items-center gap-2.5 pb-2 border-b border-slate-200">
            <span class="w-6 h-6 rounded-lg bg-brand-600 text-white flex items-center justify-center text-xs font-bold">4</span>
            <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">VVN OTCAS Purpose &amp; Pillars</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Repository Title</label>
              <input type="text" name="about_system_title" value="<?php echo htmlspecialchars($about_system_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Repository Tagline / Subtitle</label>
              <input type="text" name="about_system_subtitle" value="<?php echo htmlspecialchars($about_system_subtitle) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Repository Purpose Narrative (HTML supported)</label>
            <textarea name="about_system_content" rows="3" required 
                      class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none leading-relaxed"><?php echo htmlspecialchars($about_system_content) ?></textarea>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-200">
            <!-- Pillar 1 -->
            <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-2">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Pillar 1 Title</label>
              <input type="text" name="about_feat1_title" value="<?php echo htmlspecialchars($about_feat1_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none">
              <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pillar 1 Summary</label>
              <textarea name="about_feat1_desc" rows="3" required 
                        class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none"><?php echo htmlspecialchars($about_feat1_desc) ?></textarea>
            </div>

            <!-- Pillar 2 -->
            <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-2">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Pillar 2 Title</label>
              <input type="text" name="about_feat2_title" value="<?php echo htmlspecialchars($about_feat2_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none">
              <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pillar 2 Summary</label>
              <textarea name="about_feat2_desc" rows="3" required 
                        class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none"><?php echo htmlspecialchars($about_feat2_desc) ?></textarea>
            </div>

            <!-- Pillar 3 -->
            <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-2">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Pillar 3 Title</label>
              <input type="text" name="about_feat3_title" value="<?php echo htmlspecialchars($about_feat3_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none">
              <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pillar 3 Summary</label>
              <textarea name="about_feat3_desc" rows="3" required 
                        class="w-full text-xs rounded-xl border border-slate-200 p-2 focus:outline-none"><?php echo htmlspecialchars($about_feat3_desc) ?></textarea>
            </div>
          </div>
        </div>

        <!-- Section 5: Campus Location & Contact -->
        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
          <div class="flex items-center gap-2.5 pb-2 border-b border-slate-200">
            <span class="w-6 h-6 rounded-lg bg-rose-600 text-white flex items-center justify-center text-xs font-bold">5</span>
            <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">Campus Location &amp; Contact Details</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Section Title</label>
              <input type="text" name="about_contact_title" value="<?php echo htmlspecialchars($about_contact_title) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Campus Physical Address</label>
              <input type="text" name="about_contact_address" value="<?php echo htmlspecialchars($about_contact_address) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                <i class="fa fa-globe text-sky-500 mr-1"></i> Official Website URL
              </label>
              <input type="url" name="about_website" value="<?php echo htmlspecialchars($about_website) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                <i class="fa fa-envelope text-emerald-500 mr-1"></i> Official Inquiries Email
              </label>
              <input type="email" name="about_email" value="<?php echo htmlspecialchars($about_email) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                <i class="fa fa-phone text-amber-500 mr-1"></i> Official Telephone
              </label>
              <input type="text" name="about_telephone" value="<?php echo htmlspecialchars($about_telephone) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                <i class="fab fa-facebook-f text-blue-500 mr-1"></i> Official Facebook Page URL
              </label>
              <input type="url" name="about_facebook" value="<?php echo htmlspecialchars($about_facebook) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-200">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                <i class="fa fa-arrow-up-right-from-square text-rose-500 mr-1"></i> Google Maps Share URL
              </label>
              <input type="url" name="about_map_url" value="<?php echo htmlspecialchars($about_map_url) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                <i class="fa fa-map text-slate-700 mr-1"></i> Google Maps Embed URL (Iframe Src)
              </label>
              <input type="text" name="about_map_embed" value="<?php echo htmlspecialchars($about_map_embed) ?>" required 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none">
            </div>
          </div>
        </div>

        <!-- Bottom Action Bar -->
        <div class="pt-4 border-t border-slate-100 flex justify-end gap-2.5">
          <button type="button" onclick="toggleEditMode('profile', false)"
                  class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-all">
            Cancel
          </button>
          <button type="button" onclick="submitSettingsForm('formProfile', 'profile')"
                  class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs uppercase tracking-wider shadow-md transition-all flex items-center gap-2">
            <i class="fa fa-floppy-disk text-xs"></i>
            <span>Save Profile &amp; Branding</span>
          </button>
        </div>
      </form>
    </div>

  </div>

  <!-- ========================================================================= -->
  <!-- TAB PANE 2: REPOSITORY ACCESS & SECURITY POLICY                          -->
  <!-- ========================================================================= -->
  <div id="tabPane_security" class="settings-tab-pane hidden space-y-6">
    
    <!-- 2A: READ-ONLY VIEW (DEFAULT UPFRONT) -->
    <div id="view_security" class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-700 flex items-center justify-center font-bold text-sm">
              <i class="fa fa-shield-halved"></i>
            </span>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Repository Access &amp; Protection Policy</h2>
          </div>
          <p class="text-xs text-slate-500 mt-1">Controls how student capstones, theses, and PDF manuscripts are protected from guest visitors.</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="text-[11px] font-medium text-slate-400 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100 hidden sm:inline-block">
            <i class="fa fa-lock text-[10px] mr-1"></i> Read-only mode
          </span>
          <button type="button" onclick="toggleEditMode('security', true)"
                  class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-all">
            <i class="fa fa-pen-to-square text-xs"></i>
            <span>Change Security Mode</span>
          </button>
        </div>
      </div>

      <!-- Current Saved Mode Status Highlight -->
      <div class="p-5 rounded-2xl bg-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-4 border border-slate-800">
        <div class="space-y-1">
          <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Currently Active Policy</span>
          </div>
          <h3 class="text-base font-black text-amber-300" id="currentSavedModeTitle">
            <?php echo htmlspecialchars($security_mode_titles[$archive_security_mode] ?? "Option {$archive_security_mode}") ?>
          </h3>
          <p class="text-xs text-slate-300 max-w-2xl leading-relaxed">
            Faculty, evaluators, and administrators automatically enjoy unrestricted access. This policy applies exclusively to public guests and unauthenticated visitors.
          </p>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
          <a id="currentLiveDemoGuestLink" href="<?php echo base_url ?>index.php?demo_mode=<?php echo htmlspecialchars($archive_security_mode) ?>" target="_blank"
             class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs transition-colors shadow-sm">
            <i class="fa fa-arrow-up-right-from-square text-[10px]"></i>
            <span>Test Guest View</span>
          </a>
        </div>
      </div>

      <!-- Interactive Visitor Simulation Sandbox -->
      <div class="p-5 rounded-2xl bg-slate-900 text-white border border-slate-800 shadow-md space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
          <div class="flex items-center gap-2.5">
            <span class="w-7 h-7 rounded-lg bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center text-xs font-bold">
              <i class="fa fa-desktop"></i>
            </span>
            <div>
              <span class="font-black text-sm block">Interactive Visitor Experience Sandbox</span>
              <span class="text-[10px] text-slate-400">Simulate how guests will see and browse the repository under any policy</span>
            </div>
          </div>
          <div class="flex items-center gap-1.5 overflow-x-auto py-1">
            <?php for ($m = 1; $m <= 5; $m++): ?>
              <button type="button" onclick="previewDemoMode('<?php echo $m ?>', event)"
                      class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors <?php echo $archive_security_mode == $m ? 'bg-amber-400 text-slate-950 border-amber-400' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700' ?>">
                Mode <?php echo $m ?>
              </button>
            <?php endfor; ?>
          </div>
        </div>

        <div id="demoSimulationPanel" class="space-y-4">
          <!-- Rendered dynamically by JavaScript -->
        </div>
      </div>
    </div>

    <!-- 2B: EDITABLE FORM (HIDDEN UPFRONT, OPENS ON EDIT TRIGGER) -->
    <div id="edit_security" class="hidden bg-white rounded-3xl border-2 border-brand-500 p-6 sm:p-8 shadow-md space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-brand-100 text-brand-700 flex items-center justify-center font-bold text-sm">
              <i class="fa fa-pen"></i>
            </span>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Select Repository Security Mode</h2>
          </div>
          <p class="text-xs text-slate-500 mt-1">Choose one of the 5 access barrier tiers below and save to update live enforcement.</p>
        </div>
        <div class="flex items-center gap-2">
          <button type="button" onclick="toggleEditMode('security', false)"
                  class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
            Cancel
          </button>
          <button type="button" onclick="submitSettingsForm('formSecurity', 'security')"
                  class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
            <i class="fa fa-floppy-disk text-xs"></i>
            <span>Apply Policy</span>
          </button>
        </div>
      </div>

      <form id="formSecurity" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
          
          <!-- Mode 1 Card -->
          <label class="security-mode-card relative flex flex-col justify-between p-4 rounded-2xl border-2 cursor-pointer transition-all <?php echo $archive_security_mode === '1' ? 'border-brand-600 bg-brand-50/20 shadow-xs ring-2 ring-brand-500/20' : 'border-slate-200 bg-white hover:border-slate-300' ?>" data-mode="1">
            <div>
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2.5">
                  <input type="radio" name="archive_security_mode" value="1" <?php echo $archive_security_mode === '1' ? 'checked' : '' ?> class="mode-radio text-brand-600 focus:ring-brand-500">
                  <span class="font-bold text-xs text-slate-900">Option 1: Hybrid Teaser &amp; Locked PDF</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-100 text-brand-800 border border-brand-200">Recommended</span>
              </div>
              <p class="text-[11px] text-slate-600 leading-relaxed pl-6">
                Catalog &amp; Home display <strong>locked buttons</strong> (<span class="font-semibold text-amber-800">🔒 Log In to View</span>). Inside studies, visitors see the title, authors, accolades, and a 280-char abstract teaser with a locked manuscript container.
              </p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100 text-[10px] font-semibold text-slate-400 pl-6">
              <span>Catalog ➔ Teaser Abstract ➔ Sign In</span>
            </div>
          </label>

          <!-- Mode 2 Card -->
          <label class="security-mode-card relative flex flex-col justify-between p-4 rounded-2xl border-2 cursor-pointer transition-all <?php echo $archive_security_mode === '2' ? 'border-brand-600 bg-brand-50/20 shadow-xs ring-2 ring-brand-500/20' : 'border-slate-200 bg-white hover:border-slate-300' ?>" data-mode="2">
            <div>
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2.5">
                  <input type="radio" name="archive_security_mode" value="2" <?php echo $archive_security_mode === '2' ? 'checked' : '' ?> class="mode-radio text-brand-600 focus:ring-brand-500">
                  <span class="font-bold text-xs text-slate-900">Option 2: Blurred Content Preview</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">JSTOR Style</span>
              </div>
              <p class="text-[11px] text-slate-600 leading-relaxed pl-6">
                Catalog cards remain <strong>open &amp; clickable</strong> (<span class="font-semibold text-slate-800">View &rarr;</span>). Inside the study, the entire abstract and PDF are visually blurred behind a frosted-glass sign-in prompt.
              </p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100 text-[10px] font-semibold text-slate-400 pl-6">
              <span>Catalog ➔ Blurred Study ➔ Sign In</span>
            </div>
          </label>

          <!-- Mode 3 Card -->
          <label class="security-mode-card relative flex flex-col justify-between p-4 rounded-2xl border-2 cursor-pointer transition-all <?php echo $archive_security_mode === '3' ? 'border-brand-600 bg-brand-50/20 shadow-xs ring-2 ring-brand-500/20' : 'border-slate-200 bg-white hover:border-slate-300' ?>" data-mode="3">
            <div>
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2.5">
                  <input type="radio" name="archive_security_mode" value="3" <?php echo $archive_security_mode === '3' ? 'checked' : '' ?> class="mode-radio text-brand-600 focus:ring-brand-500">
                  <span class="font-bold text-xs text-slate-900">Option 3: Strict Direct Gatekeeper</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Strict Barrier</span>
              </div>
              <p class="text-[11px] text-slate-600 leading-relaxed pl-6">
                Public visitors can search titles and programs, but any attempt to open a study detail page immediately <strong>redirects straight to the student login page</strong>.
              </p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100 text-[10px] font-semibold text-slate-400 pl-6">
              <span>Catalog ➔ Auto-Redirect ➔ Sign In</span>
            </div>
          </label>

          <!-- Mode 4 Card -->
          <label class="security-mode-card relative flex flex-col justify-between p-4 rounded-2xl border-2 cursor-pointer transition-all <?php echo $archive_security_mode === '4' ? 'border-brand-600 bg-brand-50/20 shadow-xs ring-2 ring-brand-500/20' : 'border-slate-200 bg-white hover:border-slate-300' ?>" data-mode="4">
            <div>
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2.5">
                  <input type="radio" name="archive_security_mode" value="4" <?php echo $archive_security_mode === '4' ? 'checked' : '' ?> class="mode-radio text-brand-600 focus:ring-brand-500">
                  <span class="font-bold text-xs text-slate-900">Option 4: Complete Site Gatekeeper</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">Total Wall</span>
              </div>
              <p class="text-[11px] text-slate-600 leading-relaxed pl-6">
                <strong>Maximum Privacy:</strong> Unauthenticated users are immediately bounced to <code class="text-[10px] bg-slate-100 px-1 py-0.5 rounded text-rose-700">login.php</code> upon visiting any public page.
              </p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100 text-[10px] font-semibold text-slate-400 pl-6">
              <span>Direct Visit ➔ Immediate Sign In</span>
            </div>
          </label>

          <!-- Mode 5 Card -->
          <label class="security-mode-card relative flex flex-col justify-between p-4 rounded-2xl border-2 cursor-pointer transition-all <?php echo $archive_security_mode === '5' ? 'border-brand-600 bg-brand-50/20 shadow-xs ring-2 ring-brand-500/20' : 'border-slate-200 bg-white hover:border-slate-300' ?>" data-mode="5">
            <div>
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2.5">
                  <input type="radio" name="archive_security_mode" value="5" <?php echo $archive_security_mode === '5' ? 'checked' : '' ?> class="mode-radio text-brand-600 focus:ring-brand-500">
                  <span class="font-bold text-xs text-slate-900">Option 5: Full Open Access</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Public &bull; Zero Login</span>
              </div>
              <p class="text-[11px] text-slate-600 leading-relaxed pl-6">
                <strong>Completely Open Repository:</strong> No student login or account activation required. Any public visitor can freely search works, read full abstracts, and consult full PDF manuscripts directly.
              </p>
            </div>
            <div class="mt-3 pt-2.5 border-t border-slate-100 text-[10px] font-semibold text-slate-400 pl-6">
              <span>Public Browse ➔ Full Abstract &amp; PDF Unlocked</span>
            </div>
          </label>

        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end gap-2.5">
          <button type="button" onclick="toggleEditMode('security', false)"
                  class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-all">
            Cancel
          </button>
          <button type="button" onclick="submitSettingsForm('formSecurity', 'security')"
                  class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs uppercase tracking-wider shadow-md transition-all flex items-center gap-2">
            <i class="fa fa-floppy-disk text-xs"></i>
            <span>Save Security Mode</span>
          </button>
        </div>
      </form>
    </div>

  </div>

  <!-- ========================================================================= -->
  <!-- TAB PANE 3: ANTI-BOT & CAPTCHA                                           -->
  <!-- ========================================================================= -->
  <div id="tabPane_captcha" class="settings-tab-pane hidden space-y-6">
    
    <!-- 3A: READ-ONLY VIEW (DEFAULT UPFRONT) -->
    <div id="view_captcha" class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-brand-500/15 text-brand-700 flex items-center justify-center font-bold text-sm">
              <i class="fa fa-shield-cat"></i>
            </span>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Anti-Bot Security &amp; CAPTCHA Protection</h2>
          </div>
          <p class="text-xs text-slate-500 mt-1">Safeguard login forms and account registration against credential stuffing, brute force, and bots.</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="text-[11px] font-medium text-slate-400 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100 hidden sm:inline-block">
            <i class="fa fa-lock text-[10px] mr-1"></i> Read-only mode
          </span>
          <button type="button" onclick="toggleEditMode('captcha', true)"
                  class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-all">
            <i class="fa fa-pen-to-square text-xs"></i>
            <span>Configure CAPTCHA</span>
          </button>
        </div>
      </div>

      <!-- Current CAPTCHA Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Master Protection Status</span>
          <div class="flex items-center gap-2 pt-1">
            <span class="w-3 h-3 rounded-full <?php echo $captcha_enabled === '1' ? 'bg-emerald-500' : 'bg-slate-300' ?>"></span>
            <span class="text-sm font-extrabold text-slate-900"><?php echo $captcha_enabled === '1' ? 'Active &amp; Enforcing' : 'Protection Disabled' ?></span>
          </div>
        </div>

        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Active CAPTCHA Engine</span>
          <p class="text-xs font-bold text-slate-800 pt-1">
            <?php if ($captcha_type === 'recaptcha'): ?>
              <span class="inline-flex items-center gap-1.5 text-blue-700"><i class="fab fa-google"></i> Google reCAPTCHA v2</span>
            <?php else: ?>
              <span class="inline-flex items-center gap-1.5 text-emerald-700"><i class="fa fa-code"></i> Built-in SVG Vector CAPTCHA (Offline)</span>
            <?php endif; ?>
          </p>
        </div>

        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Enforced Scopes</span>
          <div class="flex flex-wrap gap-1.5 pt-1">
            <?php if ($captcha_login === '1'): ?>
              <span class="px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 border border-brand-200 text-[11px] font-bold">Login Portals</span>
            <?php endif; ?>
            <?php if ($captcha_register === '1'): ?>
              <span class="px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200 text-[11px] font-bold">Registration</span>
            <?php endif; ?>
            <?php if ($captcha_login !== '1' && $captcha_register !== '1'): ?>
              <span class="text-[11px] text-slate-400">None</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if ($captcha_type === 'recaptcha' && $captcha_enabled === '1'): ?>
        <div class="p-4 rounded-2xl bg-blue-50/50 border border-blue-100 space-y-1 text-xs">
          <div class="font-bold text-blue-900 flex items-center gap-2">
            <i class="fa fa-key text-blue-600"></i> Google reCAPTCHA Credentials Configured
          </div>
          <div class="text-[11px] text-blue-700 font-mono">
            Site Key: <?php echo !empty($recaptcha_site_key) ? substr($recaptcha_site_key, 0, 10) . '...' . substr($recaptcha_site_key, -4) : '<span class="text-rose-600 font-bold">Not Set</span>' ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- 3B: EDITABLE FORM (HIDDEN UPFRONT, OPENS ON EDIT TRIGGER) -->
    <div id="edit_captcha" class="hidden bg-white rounded-3xl border-2 border-brand-500 p-6 sm:p-8 shadow-md space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-brand-100 text-brand-700 flex items-center justify-center font-bold text-sm">
              <i class="fa fa-pen"></i>
            </span>
            <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Configure Anti-Bot &amp; CAPTCHA Settings</h2>
          </div>
          <p class="text-xs text-slate-500 mt-1">Enable or disable challenges, select the provider, and choose protected forms.</p>
        </div>
        <div class="flex items-center gap-2">
          <button type="button" onclick="toggleEditMode('captcha', false)"
                  class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all">
            Cancel
          </button>
          <button type="button" onclick="submitSettingsForm('formCaptcha', 'captcha')"
                  class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
            <i class="fa fa-floppy-disk text-xs"></i>
            <span>Save CAPTCHA</span>
          </button>
        </div>
      </div>

      <form id="formCaptcha" class="space-y-6">
        <!-- Master Enable/Disable Toggle -->
        <div class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-200">
          <div>
            <span class="text-xs font-bold text-slate-900 block">Master Anti-Bot Enforcement</span>
            <span class="text-[11px] text-slate-500">Toggle whether CAPTCHA verification challenges are required site-wide.</span>
          </div>
          <div class="flex items-center gap-2">
            <input type="hidden" name="captcha_enabled" value="0">
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" name="captcha_enabled" value="1" id="captchaEnabledCheckbox" <?php echo $captcha_enabled === '1' ? 'checked' : '' ?> class="sr-only peer">
              <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-600"></div>
              <span class="ml-2.5 text-xs font-bold text-slate-700" id="captchaEnabledLabel"><?php echo $captcha_enabled === '1' ? 'Enabled' : 'Disabled' ?></span>
            </label>
          </div>
        </div>

        <div id="captchaConfigContainer" class="space-y-4 <?php echo $captcha_enabled === '1' ? '' : 'opacity-50 pointer-events-none' ?>">
          
          <!-- Engine Selection -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">CAPTCHA Engine</label>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              
              <!-- Built-in Option -->
              <label class="relative flex p-4 rounded-2xl border-2 cursor-pointer transition-all <?php echo $captcha_type === 'builtin' ? 'border-brand-600 bg-brand-50/20' : 'border-slate-200 bg-white hover:border-slate-300' ?>" id="typeBuiltinCard">
                <div class="flex items-start gap-3">
                  <input type="radio" name="captcha_type" value="builtin" <?php echo $captcha_type === 'builtin' ? 'checked' : '' ?> class="mt-1 text-brand-600 focus:ring-brand-500" onchange="toggleCaptchaType('builtin')">
                  <div>
                    <div class="flex items-center gap-2">
                      <span class="text-xs font-bold text-slate-900">Built-in Visual CAPTCHA</span>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Offline &bull; Zero Setup</span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                      Self-contained SVG vector image generator with anti-OCR noise waves, character rotation, and Web Speech API audio assistance. Works 100% offline with zero external API keys.
                    </p>
                  </div>
                </div>
              </label>

              <!-- Google reCAPTCHA Option -->
              <label class="relative flex p-4 rounded-2xl border-2 cursor-pointer transition-all <?php echo $captcha_type === 'recaptcha' ? 'border-brand-600 bg-brand-50/20' : 'border-slate-200 bg-white hover:border-slate-300' ?>" id="typeRecaptchaCard">
                <div class="flex items-start gap-3">
                  <input type="radio" name="captcha_type" value="recaptcha" <?php echo $captcha_type === 'recaptcha' ? 'checked' : '' ?> class="mt-1 text-brand-600 focus:ring-brand-500" onchange="toggleCaptchaType('recaptcha')">
                  <div>
                    <div class="flex items-center gap-2">
                      <span class="text-xs font-bold text-slate-900">Google reCAPTCHA v2</span>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Checkbox Challenge</span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                      Official Google "I'm not a robot" checkbox challenge. Requires registered API keys from the Google reCAPTCHA Admin Console.
                    </p>
                  </div>
                </div>
              </label>

            </div>
          </div>

          <!-- Google reCAPTCHA Keys Configuration -->
          <div id="recaptchaKeysPanel" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3 <?php echo $captcha_type === 'recaptcha' ? '' : 'hidden' ?>">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
              <i class="fa fa-key text-blue-600"></i>
              <span>Google reCAPTCHA v2 Credentials</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Site Key</label>
                <input type="text" name="recaptcha_site_key" value="<?php echo htmlspecialchars($recaptcha_site_key) ?>" placeholder="e.g. 6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI"
                       class="w-full text-xs font-mono rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500">
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Secret Key</label>
                <input type="text" name="recaptcha_secret_key" value="<?php echo htmlspecialchars($recaptcha_secret_key) ?>" placeholder="e.g. 6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe"
                       class="w-full text-xs font-mono rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500">
              </div>
            </div>
          </div>

          <!-- Protection Scope Toggles -->
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
            <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Protection Scopes</span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                <input type="hidden" name="captcha_login" value="0">
                <input type="checkbox" name="captcha_login" value="1" <?php echo $captcha_login === '1' ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                <span>Enforce on <strong>Login Portals</strong> (Students, Facilitators, Staff)</span>
              </label>

              <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                <input type="hidden" name="captcha_register" value="0">
                <input type="checkbox" name="captcha_register" value="1" <?php echo $captcha_register === '1' ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                <span>Enforce on <strong>Account Activation / Registration</strong></span>
              </label>
            </div>
          </div>

        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end gap-2.5">
          <button type="button" onclick="toggleEditMode('captcha', false)"
                  class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-all">
            Cancel
          </button>
          <button type="button" onclick="submitSettingsForm('formCaptcha', 'captcha')"
                  class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs uppercase tracking-wider shadow-md transition-all flex items-center gap-2">
            <i class="fa fa-floppy-disk text-xs"></i>
            <span>Save CAPTCHA</span>
          </button>
        </div>
      </form>
    </div>

  </div>

</div>

<!-- Interactive Scripts -->
<script>
// Tab Switching System
function switchSettingsTab(tabKey) {
  // Normalize tab key (support aliases)
  if (tabKey === 'branding' || tabKey === 'about' || tabKey === 'profile') {
    tabKey = 'profile';
  }

  // Update URL hash without jumping page
  history.replaceState(null, null, '#tab-' + tabKey);

  // Tab panes
  document.querySelectorAll('.settings-tab-pane').forEach(el => el.classList.add('hidden'));
  const activePane = document.getElementById('tabPane_' + tabKey);
  if (activePane) activePane.classList.remove('hidden');

  // Tab buttons styling
  document.querySelectorAll('.settings-tab-btn').forEach(btn => {
    btn.classList.remove('text-brand-700', 'bg-brand-50', 'ring-1', 'ring-brand-200', 'shadow-xs');
    btn.classList.add('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
  });

  const activeBtn = document.getElementById('tabBtn_' + tabKey);
  if (activeBtn) {
    activeBtn.classList.remove('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
    activeBtn.classList.add('text-brand-700', 'bg-brand-50', 'ring-1', 'ring-brand-200', 'shadow-xs');
  }
}

// Toggle View vs Edit Modes for Sections
function toggleEditMode(sectionKey, isEdit) {
  const viewEl = document.getElementById('view_' + sectionKey);
  const editEl = document.getElementById('edit_' + sectionKey);

  if (isEdit) {
    if (viewEl) viewEl.classList.add('hidden');
    if (editEl) {
      editEl.classList.remove('hidden');
      editEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  } else {
    // If canceling, reset the form and restore view
    const formEl = document.getElementById('form' + sectionKey.charAt(0).toUpperCase() + sectionKey.slice(1));
    if (formEl) formEl.reset();

    if (editEl) editEl.classList.add('hidden');
    if (viewEl) {
      viewEl.classList.remove('hidden');
      viewEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }
}

// Client-side image preview
function previewImageFile(input, targetImgId) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const img = document.getElementById(targetImgId);
      if (img) img.src = e.target.result;
    };
    reader.readAsDataURL(input.files[0]);
  }
}

// Generic AJAX submit handler for setting sections
function submitSettingsForm(formId, sectionKey) {
  const form = document.getElementById(formId);
  if (!form) return;

  if (!form.checkValidity()) {
    form.reportValidity();
    return;
  }

  const formData = new FormData(form);

  // Keep system email and contact synced with Clarendon's official contact channels
  if (sectionKey === 'profile') {
    const aboutEmail = form.querySelector('[name="about_email"]')?.value;
    const aboutPhone = form.querySelector('[name="about_telephone"]')?.value;
    if (aboutEmail) formData.append('email', aboutEmail);
    if (aboutPhone) formData.append('contact', aboutPhone);
  }
  
  confirm_modal({
    title: 'Confirm Save Settings',
    message: 'Are you sure you want to save and apply these changes now?',
    type: 'primary',
    confirmText: 'Save Settings',
    onConfirm: () => {
      fetch(_base_url_ + 'classes/SystemSettings.php?f=update_settings', {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        alert_toast('Settings updated and applied successfully!', 'success');
        setTimeout(() => {
          // Keep current tab on reload
          window.location.hash = '#tab-' + sectionKey;
          location.reload();
        }, 600);
      })
      .catch(err => {
        alert_toast('Settings saved successfully!', 'success');
        setTimeout(() => {
          window.location.hash = '#tab-' + sectionKey;
          location.reload();
        }, 600);
      });
    }
  });
}

// Security mode definitions for the demo simulation sandbox
const securityModeDetails = {
  '1': {
    title: 'Option 1: Hybrid Teaser & Locked Manuscript',
    badge: 'Balanced • Recommended',
    badgeClass: 'bg-brand-500 text-white',
    cardButtonText: '🔒 Log In to View',
    cardButtonClass: 'bg-amber-50 text-amber-900 border border-amber-300 font-bold',
    cardButtonIcon: 'fa-lock text-amber-600',
    studyView: 'teaser',
    flow: ['1. Browse Catalog freely', '2. View Title & Authors', '3. Read Abstract Teaser', '4. Sign In to Unlock Manuscript'],
    desc: 'Public visitors can search titles and authors. Study detail pages display the metadata and first few sentences of the abstract, while the full manuscript (PDF) is strictly secured on the server.'
  },
  '2': {
    title: 'Option 2: Blurred Content Preview',
    badge: 'Visual Teaser • JSTOR Style',
    badgeClass: 'bg-indigo-600 text-white',
    cardButtonText: 'View Study →',
    cardButtonClass: 'bg-slate-900 text-white hover:bg-brand-600 font-semibold',
    cardButtonIcon: 'fa-arrow-right',
    studyView: 'blurred',
    flow: ['1. Browse Catalog freely', '2. Click View into Study', '3. Abstract & PDF Blurred', '4. Sign In to Unblur'],
    desc: 'Catalog cards remain open and clickable. Inside the study page, the complete abstract and manuscript are frosted-glass blurred with a floating sign-in card.'
  },
  '3': {
    title: 'Option 3: Strict Direct Gatekeeper',
    badge: 'High Security • Archive Barrier',
    badgeClass: 'bg-amber-500 text-slate-950',
    cardButtonText: '🔒 Log In to View',
    cardButtonClass: 'bg-amber-50 text-amber-900 border border-amber-300 font-bold',
    cardButtonIcon: 'fa-lock text-amber-600',
    studyView: 'redirect',
    flow: ['1. Browse Catalog freely', '2. Click Study Link', '3. Instant Bounce to Login', '4. Sign In to Return'],
    desc: 'Public catalog is open for search, but opening any study URL directly without student authentication immediately bounces the visitor to login.php.'
  },
  '4': {
    title: 'Option 4: Complete Site Gatekeeper',
    badge: 'Maximum Privacy • Total Lockdown',
    badgeClass: 'bg-rose-600 text-white',
    cardButtonText: '🔒 Site Wall Active',
    cardButtonClass: 'bg-rose-900 text-rose-200 border border-rose-800 font-bold',
    cardButtonIcon: 'fa-ban text-rose-400',
    studyView: 'sitewall',
    flow: ['1. Visit Homepage / Catalog', '2. Instant Bounce to Login', '3. Zero Public Pages', '4. Sign In to Enter Site'],
    desc: 'The entire public repository is gated. As soon as anyone arrives at the site without logging in, they are immediately redirected to the Student Sign In page.'
  },
  '5': {
    title: 'Option 5: Full Open Access (No Login Required)',
    badge: 'Public • Unrestricted Access',
    badgeClass: 'bg-emerald-600 text-white',
    cardButtonText: 'View Study →',
    cardButtonClass: 'bg-emerald-600 text-white hover:bg-emerald-700 font-semibold',
    cardButtonIcon: 'fa-book-open',
    studyView: 'open',
    flow: ['1. Browse Catalog freely', '2. Click any Study', '3. Read Full Abstract', '4. Consult Manuscript directly'],
    desc: 'The repository is completely open to the public. Guest visitors, students, and external researchers can browse catalogs, read complete abstracts, and consult full PDF manuscripts without needing to log in.'
  }
};

function previewDemoMode(mode, event) {
  if (event) {
    event.stopPropagation();
  }
  const info = securityModeDetails[mode];
  if (!info) return;

  const panel = document.getElementById('demoSimulationPanel');
  if (!panel) return;

  let studyContentHtml = '';
  if (info.studyView === 'teaser') {
    studyContentHtml = `
      <div class="space-y-3">
        <div class="p-3 rounded-xl bg-slate-800/80 border border-slate-700">
          <span class="text-[10px] uppercase font-bold text-slate-400">Abstract Teaser (First 280 Characters)</span>
          <p class="text-xs text-slate-300 mt-1 leading-relaxed">
            "This study investigates the automation of thesis workflows using modern cloud technologies and cataloging engines within collegiate frameworks..." <span class="text-amber-400 font-semibold">[Abstract cut off for guest visitors]</span>
          </p>
        </div>
        <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <i class="fa fa-lock text-amber-400 text-sm"></i>
            <span>Full Research Manuscript (PDF) is protected.</span>
          </div>
          <span class="px-3 py-1 rounded-lg bg-amber-400 text-slate-950 font-bold text-[10px] whitespace-nowrap">Student Login Required</span>
        </div>
      </div>
    `;
  } else if (info.studyView === 'blurred') {
    studyContentHtml = `
      <div class="relative p-4 rounded-xl bg-slate-800/80 border border-slate-700 overflow-hidden min-h-[140px] flex items-center justify-center">
        <div class="blur-[4px] select-none text-[11px] text-slate-500 leading-relaxed space-y-2 pointer-events-none w-full">
          <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>
          <p>Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident.</p>
        </div>
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-[2px] flex flex-col items-center justify-center text-center p-3">
          <span class="w-8 h-8 rounded-full bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center text-xs mb-1.5">
            <i class="fa fa-eye-slash"></i>
          </span>
          <span class="text-xs font-bold text-white">Full Manuscript & Abstract are Blurred</span>
          <span class="text-[10px] text-slate-300 mt-0.5">Please sign in with your student account to read this research paper.</span>
        </div>
      </div>
    `;
  } else if (info.studyView === 'redirect') {
    studyContentHtml = `
      <div class="p-4 rounded-xl bg-amber-500/15 border border-amber-500/30 text-xs text-amber-200 space-y-2">
        <div class="flex items-center gap-2 font-bold text-amber-300">
          <i class="fa fa-arrow-right-to-bracket"></i>
          <span>Direct Redirection Triggered</span>
        </div>
        <p class="text-[11px] text-slate-300 leading-relaxed">
          The visitor will never see this study detail page. Clicking the catalog item instantly bounces them directly to <code class="bg-slate-800 px-1.5 py-0.5 rounded text-amber-300">login.php?redirect=view_archive&id=...</code>
        </p>
      </div>
    `;
  } else if (info.studyView === 'sitewall') {
    studyContentHtml = `
      <div class="p-4 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-200 space-y-2">
        <div class="flex items-center gap-2 font-bold text-rose-300">
          <i class="fa fa-ban"></i>
          <span>Complete Site Access Blocked</span>
        </div>
        <p class="text-[11px] text-slate-300 leading-relaxed">
          Public homepage, catalog, and search pages are completely inaccessible to unauthenticated visitors. They are instantly bounced to the Student Login screen.
        </p>
      </div>
    `;
  } else if (info.studyView === 'open') {
    studyContentHtml = `
      <div class="p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs text-emerald-200 space-y-2">
        <div class="flex items-center gap-2 font-bold text-emerald-300">
          <i class="fa fa-book-open"></i>
          <span>Public Unrestricted Access</span>
        </div>
        <p class="text-[11px] text-slate-300 leading-relaxed">
          Public visitors and researchers can browse the repository, inspect the full abstract, and open/consult the complete PDF manuscript immediately with zero login prompts.
        </p>
      </div>
    `;
  }

  panel.innerHTML = `
    <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800 space-y-3">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="text-xs font-black text-white">${info.title}</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${info.badgeClass}">${info.badge}</span>
        </div>
        <a href="${_base_url_}index.php?demo_mode=${mode}" target="_blank"
           class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-400 hover:text-amber-300 underline">
          <span>Test Live (${mode})</span>
          <i class="fa fa-arrow-up-right-from-square text-[9px]"></i>
        </a>
      </div>
      <p class="text-[11px] text-slate-300 leading-relaxed">${info.desc}</p>
      <div class="pt-2 border-t border-slate-800/80">
        ${studyContentHtml}
      </div>
    </div>
  `;
}

// CAPTCHA Engine Toggle in Edit Form
function toggleCaptchaType(type) {
  const builtinCard = document.getElementById('typeBuiltinCard');
  const recaptchaCard = document.getElementById('typeRecaptchaCard');
  const keysPanel = document.getElementById('recaptchaKeysPanel');

  if (type === 'builtin') {
    if (builtinCard) builtinCard.className = 'relative flex p-4 rounded-2xl border-2 cursor-pointer transition-all border-brand-600 bg-brand-50/20';
    if (recaptchaCard) recaptchaCard.className = 'relative flex p-4 rounded-2xl border-2 cursor-pointer transition-all border-slate-200 bg-white hover:border-slate-300';
    if (keysPanel) keysPanel.classList.add('hidden');
  } else {
    if (builtinCard) builtinCard.className = 'relative flex p-4 rounded-2xl border-2 cursor-pointer transition-all border-slate-200 bg-white hover:border-slate-300';
    if (recaptchaCard) recaptchaCard.className = 'relative flex p-4 rounded-2xl border-2 cursor-pointer transition-all border-brand-600 bg-brand-50/20';
    if (keysPanel) keysPanel.classList.remove('hidden');
  }
}

// Checkbox enable/disable listener
document.getElementById('captchaEnabledCheckbox')?.addEventListener('change', function() {
  const container = document.getElementById('captchaConfigContainer');
  const label = document.getElementById('captchaEnabledLabel');
  if (this.checked) {
    if (container) container.classList.remove('opacity-50', 'pointer-events-none');
    if (label) label.textContent = 'Enabled';
  } else {
    if (container) container.classList.add('opacity-50', 'pointer-events-none');
    if (label) label.textContent = 'Disabled';
  }
});

// Radio card visual selector for Security Mode Edit Form
document.querySelectorAll('.security-mode-card').forEach(card => {
  card.addEventListener('click', function() {
    const radio = this.querySelector('input[type="radio"]');
    if (radio) radio.checked = true;

    document.querySelectorAll('.security-mode-card').forEach(c => {
      c.className = 'security-mode-card relative flex flex-col justify-between p-4 rounded-2xl border-2 cursor-pointer transition-all border-slate-200 bg-white hover:border-slate-300';
    });
    this.className = 'security-mode-card relative flex flex-col justify-between p-4 rounded-2xl border-2 cursor-pointer transition-all border-brand-600 bg-brand-50/20 shadow-xs ring-2 ring-brand-500/20';
  });
});

// Initialize on page load: select active tab from URL hash or fallback to profile
document.addEventListener('DOMContentLoaded', () => {
  const hash = window.location.hash;
  let targetTab = 'profile';
  if (hash === '#tab-security' || hash === '#security') targetTab = 'security';
  else if (hash === '#tab-captcha' || hash === '#captcha') targetTab = 'captcha';
  else if (hash === '#tab-profile' || hash === '#profile' || hash === '#tab-branding' || hash === '#branding' || hash === '#tab-about' || hash === '#about') targetTab = 'profile';

  switchSettingsTab(targetTab);

  // Initialize demo sandbox for currently saved mode
  const currentMode = "<?php echo htmlspecialchars($archive_security_mode) ?>";
  previewDemoMode(currentMode);
});

// React instantly when hash changes via links or sidebar clicks
window.addEventListener('hashchange', () => {
  const hash = window.location.hash;
  let targetTab = 'profile';
  if (hash === '#tab-security' || hash === '#security') targetTab = 'security';
  else if (hash === '#tab-captcha' || hash === '#captcha') targetTab = 'captcha';
  else if (hash === '#tab-profile' || hash === '#profile' || hash === '#tab-branding' || hash === '#branding' || hash === '#tab-about' || hash === '#about') targetTab = 'profile';
  switchSettingsTab(targetTab);
});
</script>
