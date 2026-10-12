<?php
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
$about_system_content = $_settings->info('about_system_content') ?: '<strong>Virtual Vault Nexus (VVN OTCAS)</strong> was created to help preserve and organize academic research digitally.<br><br>Developed by BSIS Batch 2025 students <strong>Trisha D. Abarracoso</strong> (Project Manager & Programmer), <strong>Carlo James D. Forca</strong> (Technical Writer), and <strong>Christian M. Macayana Jr.</strong> (System Analyst), under the guidance of <strong>Roderick F. Mayo</strong> as Research Adviser. The project gained an award for <strong>Best Capstone</strong>, along with recognition for Trisha D. Abarracoso as <strong>Best in Capstone</strong> and <strong>Programmer of the Year</strong>.';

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
?>

<div class="bg-slate-100/70 border-b border-slate-200 py-12">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-50 border border-brand-200 text-brand-700 text-xs font-semibold mb-4">
      <i class="fa fa-circle-info text-[11px]"></i> <?php echo htmlspecialchars($about_header_badge) ?>
    </div>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight"><?php echo htmlspecialchars($about_header_title) ?></h1>
    <p class="text-sm sm:text-base text-slate-600 max-w-2xl mx-auto mt-3">
      <?php echo htmlspecialchars($about_header_subtitle) ?>
    </p>
  </div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
  
  <!-- Institutional Background -->
  <section class="bg-white rounded-3xl p-8 border border-slate-200 shadow-sm space-y-4">
    <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
      <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-lg">
        <i class="fa fa-school"></i>
      </div>
      <div>
        <h2 class="text-lg font-bold text-slate-900"><?php echo htmlspecialchars($about_college_title) ?></h2>
        <span class="text-xs text-slate-400"><?php echo htmlspecialchars($about_college_subtitle) ?></span>
      </div>
    </div>
    <div class="text-sm text-slate-700 leading-relaxed text-justify">
      <?php echo nl2br($about_college_content) ?>
    </div>
  </section>

  <!-- Vision & Mission Grid -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-white rounded-3xl p-8 border border-slate-200 shadow-sm space-y-3">
      <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">
        <i class="fa fa-compass"></i>
      </div>
      <h3 class="text-base font-bold text-slate-900"><?php echo htmlspecialchars($about_vision_title) ?></h3>
      <div class="text-xs text-slate-600 leading-relaxed text-justify">
        <?php echo nl2br(htmlspecialchars($about_vision_content)) ?>
      </div>
    </div>

    <div class="bg-white rounded-3xl p-8 border border-slate-200 shadow-sm space-y-3">
      <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
        <i class="fa fa-bullseye"></i>
      </div>
      <h3 class="text-base font-bold text-slate-900"><?php echo htmlspecialchars($about_mission_title) ?></h3>
      <div class="text-xs text-slate-600 leading-relaxed text-justify">
        <?php echo nl2br(htmlspecialchars($about_mission_content)) ?>
      </div>
    </div>
  </div>

  <!-- The VVN OTCAS System Purpose -->
  <section class="bg-white rounded-3xl p-8 border border-slate-200 shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-lg">
          <i class="fa fa-vault"></i>
        </div>
        <div>
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-1.5">
            <span><?php echo htmlspecialchars($about_system_title) ?></span>
            <!-- Discrete Secret Button to Developer Credits Page -->
            <a href="<?php echo base_url ?>?page=developers" 
               class="inline-flex items-center text-slate-300 hover:text-brand-600 opacity-10 hover:opacity-100 focus:opacity-100 transition-opacity ml-1 p-0.5 rounded cursor-pointer" 
               title="Dev Vault" aria-label="Developer Vault">
              <i class="fa fa-terminal text-[10px]"></i>
            </a>
          </h2>
          <span class="text-xs text-slate-400"><?php echo htmlspecialchars($about_system_subtitle) ?></span>
        </div>
      </div>
      <a href="<?php echo base_url ?>?page=developers" 
         class="inline-flex items-center text-maroon-700 hover:text-maroon-900 transition-colors p-1.5 rounded-lg text-xs" 
         title="Credits" aria-label="Developers">
        <i class="fa fa-code-branch text-[11px]"></i>
      </a>
    </div>
    <div class="text-sm text-slate-700 leading-relaxed text-justify">
      <?php echo nl2br($about_system_content) ?>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4">
      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs space-y-1">
        <strong class="text-slate-900 block font-bold"><?php echo htmlspecialchars($about_feat1_title) ?></strong>
        <p class="text-slate-500"><?php echo htmlspecialchars($about_feat1_desc) ?></p>
      </div>
      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs space-y-1">
        <strong class="text-slate-900 block font-bold"><?php echo htmlspecialchars($about_feat2_title) ?></strong>
        <p class="text-slate-500"><?php echo htmlspecialchars($about_feat2_desc) ?></p>
      </div>
      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs space-y-1">
        <strong class="text-slate-900 block font-bold"><?php echo htmlspecialchars($about_feat3_title) ?></strong>
        <p class="text-slate-500"><?php echo htmlspecialchars($about_feat3_desc) ?></p>
      </div>
    </div>
  </section>

  <!-- Campus Location & Official Contact Channels -->
  <section class="bg-white rounded-3xl p-8 border border-slate-200 shadow-sm space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-lg">
          <i class="fa fa-map-location-dot"></i>
        </div>
        <div>
          <h2 class="text-lg font-bold text-slate-900"><?php echo htmlspecialchars($about_contact_title) ?></h2>
          <span class="text-xs text-slate-400"><?php echo htmlspecialchars($about_contact_address) ?></span>
        </div>
      </div>
      <a href="<?php echo htmlspecialchars($about_map_url) ?>" target="_blank" rel="noopener noreferrer" 
         class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors self-start sm:self-auto shadow-sm">
        <i class="fa fa-arrow-up-right-from-square text-[11px]"></i>
        <span>Open in Google Maps</span>
      </a>
    </div>

    <!-- Contact List (List Type, not box type) -->
    <div class="border border-slate-200/80 rounded-2xl bg-slate-50/40 divide-y divide-slate-100 overflow-hidden">
      
      <!-- Address Item -->
      <div class="p-4 flex items-center justify-between gap-4 hover:bg-white transition-colors">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-sm flex-shrink-0">
            <i class="fa fa-location-dot"></i>
          </div>
          <div class="min-w-0">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Campus Address</span>
            <span class="text-xs sm:text-sm font-semibold text-slate-800 block truncate"><?php echo htmlspecialchars($about_contact_address) ?></span>
          </div>
        </div>
        <a href="<?php echo htmlspecialchars($about_map_url) ?>" target="_blank" rel="noopener noreferrer" 
           class="text-xs font-semibold text-brand-700 hover:text-brand-800 inline-flex items-center gap-1.5 flex-shrink-0">
          <span>Directions</span>
          <i class="fa fa-chevron-right text-[10px]"></i>
        </a>
      </div>

      <!-- Website Item -->
      <div class="p-4 flex items-center justify-between gap-4 hover:bg-white transition-colors">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-sm flex-shrink-0">
            <i class="fa fa-globe"></i>
          </div>
          <div class="min-w-0">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Official Website</span>
            <a href="<?php echo htmlspecialchars($about_website) ?>" target="_blank" rel="noopener noreferrer" 
               class="text-xs sm:text-sm font-semibold text-slate-800 hover:text-brand-700 block truncate">
              <?php echo htmlspecialchars(preg_replace('#^https?://#', '', rtrim($about_website, '/'))) ?>
            </a>
          </div>
        </div>
        <a href="<?php echo htmlspecialchars($about_website) ?>" target="_blank" rel="noopener noreferrer" 
           class="text-xs font-semibold text-brand-700 hover:text-brand-800 inline-flex items-center gap-1.5 flex-shrink-0">
          <span>Visit</span>
          <i class="fa fa-arrow-up-right-from-square text-[10px]"></i>
        </a>
      </div>

      <!-- Email Item -->
      <div class="p-4 flex items-center justify-between gap-4 hover:bg-white transition-colors">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm flex-shrink-0">
            <i class="fa fa-envelope"></i>
          </div>
          <div class="min-w-0">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Inquiries & Admissions Email</span>
            <a href="mailto:<?php echo htmlspecialchars($about_email) ?>" 
               class="text-xs sm:text-sm font-semibold text-slate-800 hover:text-brand-700 block truncate">
              <?php echo htmlspecialchars($about_email) ?>
            </a>
          </div>
        </div>
        <a href="mailto:<?php echo htmlspecialchars($about_email) ?>" 
           class="text-xs font-semibold text-brand-700 hover:text-brand-800 inline-flex items-center gap-1.5 flex-shrink-0">
          <span>Send Mail</span>
          <i class="fa fa-paper-plane text-[10px]"></i>
        </a>
      </div>

      <!-- Telephone Item -->
      <div class="p-4 flex items-center justify-between gap-4 hover:bg-white transition-colors">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm flex-shrink-0">
            <i class="fa fa-phone"></i>
          </div>
          <div class="min-w-0">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Campus Telephone Trunkline</span>
            <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $about_telephone)) ?>" 
               class="text-xs sm:text-sm font-semibold text-slate-800 hover:text-brand-700 block truncate">
              <?php echo htmlspecialchars($about_telephone) ?>
            </a>
          </div>
        </div>
        <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $about_telephone)) ?>" 
           class="text-xs font-semibold text-brand-700 hover:text-brand-800 inline-flex items-center gap-1.5 flex-shrink-0">
          <span>Call</span>
          <i class="fa fa-phone-volume text-[10px]"></i>
        </a>
      </div>

      <!-- Facebook Item -->
      <div class="p-4 flex items-center justify-between gap-4 hover:bg-white transition-colors">
        <div class="flex items-center gap-3.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm flex-shrink-0">
            <i class="fab fa-facebook-f"></i>
          </div>
          <div class="min-w-0">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Official Facebook Page</span>
            <a href="<?php echo htmlspecialchars($about_facebook) ?>" target="_blank" rel="noopener noreferrer" 
               class="text-xs sm:text-sm font-semibold text-slate-800 hover:text-brand-700 block truncate">
              facebook.com/clarendoncollege
            </a>
          </div>
        </div>
        <a href="<?php echo htmlspecialchars($about_facebook) ?>" target="_blank" rel="noopener noreferrer" 
           class="text-xs font-semibold text-brand-700 hover:text-brand-800 inline-flex items-center gap-1.5 flex-shrink-0">
          <span>Visit Page</span>
          <i class="fa fa-arrow-up-right-from-square text-[10px]"></i>
        </a>
      </div>

    </div>

    <!-- Interactive Map Container -->
    <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-inner bg-slate-100 relative">
      <iframe 
        title="Clarendon College Google Maps Location"
        src="<?php echo htmlspecialchars($about_map_embed) ?>" 
        class="w-full h-80 sm:h-96 border-0" 
        loading="lazy" 
        allowfullscreen 
        referrerpolicy="no-referrer-when-downgrade">
      </iframe>
    </div>
  </section>

</div>
