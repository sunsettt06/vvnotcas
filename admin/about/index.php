<?php
// Forward to the unified Settings and About Page editor under the Profile tab
$redirect_url = base_url . "admin/?page=system_info#tab-profile";
?>
<script>
  window.location.replace("<?php echo $redirect_url ?>");
</script>
<div class="p-8 text-center text-slate-500 text-xs">
  Redirecting to the Institutional Settings &amp; About Editor...
  <a href="<?php echo $redirect_url ?>" class="text-brand-600 font-bold underline ml-1">Click here if not redirected automatically</a>
</div>
