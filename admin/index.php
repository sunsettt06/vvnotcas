<?php
require_once(dirname(__DIR__) . '/config.php');

if (!isset($_SESSION['userdata']['login_type']) || $_SESSION['userdata']['login_type'] != 1) {
    redirect('admin/login.php');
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

  <!-- Admin Sidebar -->
  <?php require_once(__DIR__ . '/inc/sidebar.php'); ?>

  <!-- Main Content Wrapper -->
  <div class="flex-grow flex flex-col min-w-0">
    
    <?php require_once(__DIR__ . '/inc/topbar.php'); ?>

    <main class="flex-grow p-6 sm:p-8">
      <?php
      if (is_dir(__DIR__ . '/' . $page) && file_exists(__DIR__ . '/' . $page . '/index.php')) {
          include(__DIR__ . '/' . $page . '/index.php');
      } elseif (file_exists(__DIR__ . '/' . $page . '.php')) {
          include(__DIR__ . '/' . $page . '.php');
      } else {
          echo "<div class='text-center py-20 text-slate-400'>Administrative module not found.</div>";
      }
      ?>
    </main>

    <?php require_once(__DIR__ . '/inc/footer.php'); ?>

  </div>

</body>
</html>
