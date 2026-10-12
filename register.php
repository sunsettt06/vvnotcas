<?php
require_once(__DIR__ . '/config.php');

$type = strtolower($_GET['type'] ?? $_GET['role'] ?? '');
if ($type === 'facilitator' || $type === 'faculty' || $type === 'adviser') {
    redirect('facilitator_register.php');
    exit;
} elseif ($type === 'student') {
    redirect('student_register.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 antialiased">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Account Activation Portal | <?php echo htmlspecialchars($_settings->info('name')) ?></title>
  <link rel="icon" type="image/png" href="<?php echo validate_image($_settings->info('logo')) ?>">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
          },
          colors: {
            brand: {
              50: '#fdf2f4',
              100: '#fbe6e9',
              200: '#f7cfd6',
              300: '#f0a8b7',
              400: '#e2748d',
              500: '#cd4467',
              600: '#b32b4f',
              700: '#881337',
              800: '#700c28',
              900: '#54081d',
              950: '#350311',
            }
          }
        }
      }
    }
  </script>
</head>
<body class="min-h-full flex items-center justify-center p-4 sm:p-6 lg:p-8 font-sans bg-slate-100/60">

  <div class="max-w-xl w-full bg-white rounded-3xl shadow-xl border border-slate-200/90 overflow-hidden">
    
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-brand-950 to-brand-900 p-8 text-white text-center">
      <div class="flex items-center justify-center gap-3 mb-4">
        <div class="w-10 h-10 rounded-2xl bg-brand-700 flex items-center justify-center p-2 shadow-sm" title="VVNOTCAS">
          <?php if (is_file(base_app . 'uploads/logo.png')): ?>
            <img src="<?php echo base_url ?>uploads/logo.png" alt="Logo" class="w-full h-full object-contain filter brightness-125">
          <?php else: ?>
            <i class="fa fa-vault text-base"></i>
          <?php endif; ?>
        </div>
        <?php if (is_file(base_app . 'uploads/school_logo.png')): ?>
          <div class="w-10 h-10 rounded-2xl bg-white border border-white/20 flex items-center justify-center p-1.5 shadow-sm" title="Clarendon College">
            <img src="<?php echo base_url ?>uploads/school_logo.png" alt="School Logo" class="w-full h-full object-contain">
          </div>
        <?php endif; ?>
      </div>

      <h1 class="text-2xl font-black tracking-tight">Clarendon College Institutional Portal</h1>
      <p class="text-xs text-slate-300 mt-1 max-w-sm mx-auto">
        Select your institutional role to verify your master roster record and activate your access credentials.
      </p>
    </div>

    <!-- Selection Grid -->
    <div class="p-8 space-y-4">
      
      <!-- Student Card -->
      <a href="<?php echo base_url ?>student_register.php" 
         class="group block p-5 rounded-2xl border border-slate-200 hover:border-brand-500 hover:bg-brand-50/40 transition-all shadow-sm hover:shadow-md">
        <div class="flex items-center gap-4">
          <div class="w-12 h-12 rounded-2xl bg-brand-100 text-brand-700 flex items-center justify-center text-xl flex-shrink-0 group-hover:scale-105 group-hover:bg-brand-600 group-hover:text-white transition-all">
            <i class="fa fa-user-graduate"></i>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
              <h2 class="text-sm font-bold text-slate-900 group-hover:text-brand-700 transition-colors">Student Account Activation</h2>
              <i class="fa fa-arrow-right text-xs text-slate-400 group-hover:text-brand-600 group-hover:translate-x-1 transition-all"></i>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
              Activate your account using your official student ID number, registrar name, and birthdate.
            </p>
          </div>
        </div>
      </a>

      <!-- Facilitator Card -->
      <a href="<?php echo base_url ?>facilitator_register.php" 
         class="group block p-5 rounded-2xl border border-slate-200 hover:border-brand-500 hover:bg-brand-50/40 transition-all shadow-sm hover:shadow-md">
        <div class="flex items-center gap-4">
          <div class="w-12 h-12 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-xl flex-shrink-0 group-hover:scale-105 group-hover:bg-brand-600 group-hover:text-white transition-all">
            <i class="fa fa-chalkboard-user"></i>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
              <h2 class="text-sm font-bold text-slate-900 group-hover:text-brand-700 transition-colors">Academic Facilitator Activation</h2>
              <i class="fa fa-arrow-right text-xs text-slate-400 group-hover:text-brand-600 group-hover:translate-x-1 transition-all"></i>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
              Faculty advisers and research mentors activate accounts using institutional email and assigned program.
            </p>
          </div>
        </div>
      </a>

      <!-- Return to Login Link -->
      <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
        <a href="<?php echo base_url ?>login.php" class="font-semibold text-brand-600 hover:underline inline-flex items-center gap-1">
          <i class="fa fa-arrow-left text-[10px]"></i> Return to Sign In
        </a>
        <span>VVN OTCAS</span>
      </div>

    </div>

  </div>

</body>
</html>
