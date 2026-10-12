<footer class="bg-white border-t border-slate-200 mt-auto py-4 px-6 text-xs text-slate-400 flex flex-col sm:flex-row items-center justify-between gap-2">
  <div class="flex items-center gap-2">
    <span>Virtual Vault Nexus &bull; <strong>VVNOTCAS Version 2.0 (2nd Version)</strong> &bull; Clarendon College Administration</span>
  </div>
  <div class="flex items-center gap-3">
    <span>5-Year Automated Archival Retention</span>
    <span>&bull;</span>
    <a href="<?php echo base_url ?>?page=developers" target="_blank" class="text-slate-500 hover:text-brand-600 transition-colors">Development Team</a>
  </div>
</footer>

<?php if ($_settings->chk_flashdata('success')): ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      alert_toast("<?php echo addslashes($_settings->flashdata('success')) ?>", 'success');
    });
  </script>
<?php endif; ?>
<?php if ($_settings->chk_flashdata('error')): ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      alert_toast("<?php echo addslashes($_settings->flashdata('error')) ?>", 'error');
    });
  </script>
<?php endif; ?>
