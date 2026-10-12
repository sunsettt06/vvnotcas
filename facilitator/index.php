<?php
require_once(dirname(__DIR__) . '/config.php');

if (!isset($_SESSION['userdata']['login_type']) || $_SESSION['userdata']['login_type'] != 2) {
    redirect('facilitator/login.php');
}

$page = isset($_GET['page']) ? trim($_GET['page']) : 'home';
$page = preg_replace('/[^a-zA-Z0-9_-]/', '', $page);
if (empty($page)) {
    $page = 'home';
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 antialiased">
<?php require_once(__DIR__ . '/inc/header.php'); ?>
<body class="min-h-full flex bg-slate-50 font-sans text-slate-800">

  <!-- Facilitator Collapsible Sidebar -->
  <?php require_once(__DIR__ . '/inc/sidebar.php'); ?>

  <!-- Main Content Wrapper -->
  <div class="flex-grow flex flex-col min-w-0">
    
    <?php require_once(__DIR__ . '/inc/topbar.php'); ?>

    <main class="flex-grow p-6 sm:p-8">
      <?php
      $file = __DIR__ . '/' . $page . '.php';
      if (file_exists($file)) {
          include($file);
      } else {
          echo "<div class='text-center py-20 text-slate-400'>Page not found in Facilitator Workspace.</div>";
      }
      ?>
    </main>

    <?php require_once(__DIR__ . '/inc/footer.php'); ?>

  </div>

</body>
</html>
