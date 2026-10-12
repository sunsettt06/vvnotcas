<?php
$sys_name = $_settings->info('name') ?: 'Virtual Vault Nexus';
$sys_email = $_settings->info('email') ?: 'vvn@clarendon.edu.ph';
$sys_contact = $_settings->info('contact') ?: '(+63) 987 654 3210';
?>

<footer class="bg-slate-900 text-slate-300 border-t border-slate-800 mt-20">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-10">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
      
      <!-- Column 1: Institutional Identity & Version 2.0 -->
      <div class="space-y-4">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-xl bg-brand-700 flex items-center justify-center p-2 text-white shadow-md" title="VVNOTCAS">
            <?php if (is_file(base_app . 'uploads/logo.png')): ?>
              <img src="<?php echo base_url ?>uploads/logo.png" alt="VVNOTCAS Logo" class="w-full h-full object-contain filter brightness-125">
            <?php else: ?>
              <i class="fa fa-vault text-lg"></i>
            <?php endif; ?>
          </div>
          <?php if (is_file(base_app . 'uploads/school_logo.png')): ?>
            <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center p-1 shadow-md" title="Clarendon College">
              <img src="<?php echo base_url ?>uploads/school_logo.png" alt="Clarendon College" class="w-full h-full object-contain">
            </div>
          <?php endif; ?>
          <div>
            <h4 class="text-white font-bold text-base tracking-tight"><?php echo htmlspecialchars($sys_name) ?></h4>
            <div class="flex items-center gap-1.5 mt-0.5">
              <span class="text-xs text-brand-400 font-medium">VVN OTCAS</span>
              <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold bg-brand-500/20 text-brand-300 rounded border border-brand-500/30">Version 2.0</span>
            </div>
          </div>
        </div>
        <p class="text-xs text-slate-400 leading-relaxed">
          The official institutional repository of Clarendon College. <strong>VVNOTCAS V2.0</strong> is dedicated to preserving, indexing, and presenting capstone projects and research theses with enhanced digital searchability and visual analytics.
        </p>
      </div>

      <!-- Column 2: Repository Navigation -->
      <div class="space-y-3">
        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-200">Repository Navigation</h5>
        <ul class="space-y-2 text-xs">
          <li><a href="<?php echo base_url ?>?page=projects" class="text-slate-400 hover:text-brand-400 transition-colors flex items-center gap-2"><i class="fa fa-chevron-right text-[9px] text-slate-600"></i> Browse Academic Works</a></li>
          <li><a href="<?php echo base_url ?>?page=projects_per_department" class="text-slate-400 hover:text-brand-400 transition-colors flex items-center gap-2"><i class="fa fa-chevron-right text-[9px] text-slate-600"></i> Department Archives</a></li>
          <li><a href="<?php echo base_url ?>?page=projects_per_course" class="text-slate-400 hover:text-brand-400 transition-colors flex items-center gap-2"><i class="fa fa-chevron-right text-[9px] text-slate-600"></i> Programs & Disciplines</a></li>
          <li><a href="<?php echo base_url ?>?page=keyword_mapping" class="text-slate-400 hover:text-brand-400 transition-colors flex items-center gap-2"><i class="fa fa-chevron-right text-[9px] text-slate-600"></i> Interactive Keyword Map</a></li>
        </ul>
      </div>

      <!-- Column 3: About & Recognition -->
      <div class="space-y-3">
        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-200">About & Recognition</h5>
        <ul class="space-y-2 text-xs">
          <li><a href="<?php echo base_url ?>?page=awards" class="text-slate-400 hover:text-brand-400 transition-colors flex items-center gap-2"><i class="fa fa-chevron-right text-[9px] text-slate-600"></i> Hall of Fame & Awards</a></li>
          <li><a href="<?php echo base_url ?>?page=about" class="text-slate-400 hover:text-brand-400 transition-colors flex items-center gap-2"><i class="fa fa-chevron-right text-[9px] text-slate-600"></i> About Clarendon College</a></li>
        </ul>
      </div>

      <!-- Column 4: Location, Contact & Version 2.0 Standard -->
      <div class="space-y-3">
        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-200">Campus Location & Contact</h5>
        <div class="text-xs text-slate-400 space-y-2 leading-relaxed">
          <p class="flex items-start gap-2.5">
            <i class="fa fa-location-dot text-brand-400 mt-0.5 text-xs"></i>
            <span>Clarendon College, Odiong, Roxas, Oriental Mindoro, Philippines</span>
          </p>
          <div class="flex items-center gap-2.5 pt-2 text-slate-400">
            <a href="https://www.facebook.com/clarendoncollege" target="_blank" rel="noopener noreferrer" title="Clarendon College Facebook Page" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-brand-600 hover:text-white flex items-center justify-center transition-colors">
              <i class="fab fa-facebook-f text-xs"></i>
            </a>
            <a href="https://clarendoncollege.edu.ph/" target="_blank" rel="noopener noreferrer" title="Clarendon College Official Website" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-brand-600 hover:text-white flex items-center justify-center transition-colors">
              <i class="fas fa-globe text-xs"></i>
            </a>
            <a href="mailto:<?php echo htmlspecialchars($sys_email) ?>" title="Email Institutional Repository" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-brand-600 hover:text-white flex items-center justify-center transition-colors">
              <i class="fas fa-envelope text-xs"></i>
            </a>
            <a href="tel:<?php echo htmlspecialchars($sys_contact) ?>" title="Campus Contact Line" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-brand-600 hover:text-white flex items-center justify-center transition-colors">
              <i class="fas fa-phone text-xs"></i>
            </a>
          </div>
        </div>
      </div>

    </div>

    <!-- Bottom Bar -->
    <div class="border-t border-slate-800/80 mt-12 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
      <p>&copy; <?php echo date('Y') ?> <?php echo htmlspecialchars($sys_name) ?> &bull; <strong>VVNOTCAS Version 2.0</strong>. All rights reserved.</p>
    </div>
  </div>
</footer>

<!-- Flash Message Trigger -->
<?php if ($_settings->chk_flashdata('success')): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      alert_toast("<?php echo addslashes($_settings->flashdata('success')) ?>", 'success');
    });
  </script>
<?php endif; ?>
<?php if ($_settings->chk_flashdata('error')): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      alert_toast("<?php echo addslashes($_settings->flashdata('error')) ?>", 'error');
    });
  </script>
<?php endif; ?>
