<?php
require_once(__DIR__ . '/config.php');

// Emergency Captcha Reset via URL if locked out
if (isset($_GET['reset_captcha']) || (isset($_GET['captcha']) && $_GET['captcha'] === 'builtin')) {
    $conn->query("UPDATE system_info SET meta_value = 'builtin' WHERE meta_field = 'captcha_type'");
    if (isset($_SESSION['system_info'])) {
        $_SESSION['system_info']['captcha_type'] = 'builtin';
    }
}
$_settings->load_system_info(true);

// Handle Exit Demo
if (isset($_GET['exit_demo'])) {
    unset($_SESSION['demo_security_mode']);
    redirect('login.php');
    exit;
}

// Handle Set Demo Mode via URL
if (isset($_GET['demo_mode']) && in_array($_GET['demo_mode'], ['1', '2', '3', '4', '5'])) {
    $_SESSION['demo_security_mode'] = $_GET['demo_mode'];
}

$is_demo_active = isset($_SESSION['demo_security_mode']);
$security_mode = $is_demo_active ? $_SESSION['demo_security_mode'] : ($_settings->info('archive_security_mode') ?: '1');

// Sanitize Redirect URL
$redirect = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');
if (!empty($redirect)) {
    if (preg_match('/^https?:\/\//i', $redirect) || strpos($redirect, '//') === 0 || strpos($redirect, '\\') !== false) {
        $redirect = '';
    }
}

// Allow explicit account switching
if (isset($_GET['switch'])) {
    $_settings->sess_des();
    redirect('login.php' . (!empty($redirect) ? '?redirect=' . urlencode($redirect) : ''));
    exit;
}

// If already authenticated and not in demo mode, route directly to appropriate destination
if (!$is_demo_active) {
    if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
        redirect(!empty($redirect) ? $redirect : 'index.php?page=home');
        exit;
    } elseif (isset($_SESSION['userdata']['login_type'])) {
        if ($_SESSION['userdata']['login_type'] == 2) {
            redirect('facilitator/index.php?page=home');
        } else {
            redirect('admin/index.php?page=home');
        }
        exit;
    }
}

$message = '';
$type = '';

$flash_success = $_settings->flashdata('success');
$flash_error = $_settings->flashdata('error');
if (!empty($flash_success)) {
    $message = $flash_success;
    $type = 'success';
} elseif (!empty($flash_error)) {
    $message = $flash_error;
    $type = 'error';
}

// Process Smart Unified Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $credential = trim($_POST['credential'] ?? $_POST['username'] ?? $_POST['student_number'] ?? '');
    $password = $_POST['password'] ?? '';

    $captcha_err = '';
    if (!Captcha::verify('login', $captcha_err)) {
        $message = $captcha_err;
        $type = "error";
    } elseif (empty($credential) || empty($password)) {
        $message = "Please enter your identifier and password.";
        $type = "error";
    } else {
        $authenticated = false;
        $target_redirect = !empty($redirect) ? $redirect : '';

        // Check 1: Facilitator by institutional email
        if (!$authenticated && (strpos($credential, '@') !== false || true)) {
            $stmt = $conn->prepare("SELECT *, CONCAT(lastname, ', ', firstname, ' ', COALESCE(middlename,'')) AS fullname FROM facilitator_list WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $credential);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res && $res->num_rows > 0) {
                $fac = $res->fetch_assoc();
                if (empty($fac['password'])) {
                    $message = "Your facilitator account is not activated yet. Please complete account activation first.";
                    $type = "error";
                    $authenticated = 'blocked';
                } elseif (password_verify($password, $fac['password']) || md5($password) === $fac['password']) {
                    if ($fac['status'] == 1) {
                        $_settings->clear_student_session();
                        foreach ($fac as $k => $v) {
                            if (!is_numeric($k) && $k !== 'password') {
                                $_settings->set_userdata($k, $v);
                            }
                        }
                        $_settings->set_userdata('login_type', 2);

                        // Transparent MD5 hash upgrade
                        if (password_needs_rehash($fac['password'], PASSWORD_BCRYPT) || md5($password) === $fac['password']) {
                            $new_hash = password_hash($password, PASSWORD_BCRYPT);
                            $conn->query("UPDATE `facilitator_list` SET `password` = '{$new_hash}' WHERE `id` = '{$fac['id']}'");
                        }

                        $authenticated = true;
                        $dest = 'facilitator/index.php?page=home';
                        $message = "Welcome, " . htmlspecialchars($fac['fullname']) . "! Redirecting to Facilitator Dashboard...";
                        $type = "success";
                        echo "<script>setTimeout(() => { window.location.href = " . json_encode(base_url . $dest) . "; }, 1000);</script>";
                    } else {
                        $message = "Your facilitator account is pending activation. Please complete account activation.";
                        $type = "error";
                        $authenticated = 'blocked';
                    }
                }
            }
            $stmt->close();
        }

        // Check 2: Student by Student Number (master_list)
        if (!$authenticated) {
            $stmt = $conn->prepare("SELECT * FROM master_list WHERE student_number = ? LIMIT 1");
            $stmt->bind_param("s", $credential);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res && $res->num_rows > 0) {
                $student = $res->fetch_assoc();
                if (password_verify($password, $student['password']) || md5($password) === $student['password']) {
                    if ($student['status'] == 1) {
                        $_settings->clear_staff_session();
                        $_SESSION['user_id'] = $student['id'];
                        $_SESSION['student_number'] = $student['student_number'];
                        $_SESSION['username'] = trim($student['firstname'] . ' ' . $student['lastname']);
                        $_SESSION['course'] = $student['course'];
                        $_SESSION['user_logged_in'] = true;

                        // Transparent MD5 hash upgrade
                        if (password_needs_rehash($student['password'], PASSWORD_BCRYPT) || md5($password) === $student['password']) {
                            $new_hash = password_hash($password, PASSWORD_BCRYPT);
                            $conn->query("UPDATE `master_list` SET `password` = '{$new_hash}' WHERE `id` = '{$student['id']}'");
                        }

                        $authenticated = true;
                        $dest = !empty($target_redirect) ? $target_redirect : 'index.php?page=home';
                        $message = "Welcome, " . htmlspecialchars($_SESSION['username']) . "! Redirecting to Academic Repository...";
                        $type = "success";
                        echo "<script>setTimeout(() => { window.location.href = " . json_encode(base_url . $dest) . "; }, 1000);</script>";
                    } else {
                        $message = "Your student account is not activated yet. Please complete account activation first.";
                        $type = "error";
                        $authenticated = 'blocked';
                    }
                }
            }
            $stmt->close();
        }

        // Check 3: Staff / Admin / Evaluator (users table)
        if (!$authenticated) {
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
            $stmt->bind_param("s", $credential);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res && $res->num_rows > 0) {
                $user = $res->fetch_assoc();
                if (password_verify($password, $user['password']) || md5($password) === $user['password']) {
                    $u_status = $user['status'] ?? 1;
                    if ($u_status == 1 || $u_status === 'active') {
                        $_settings->clear_student_session();
                        if (!isset($user['type'])) {
                            $user['type'] = ($user['role'] === 'evaluator') ? 2 : 1;
                        }
                        foreach ($user as $k => $v) {
                            if (!is_numeric($k) && $k !== 'password') {
                                $_settings->set_userdata($k, $v);
                            }
                        }
                        $_settings->set_userdata('login_type', 1);
                        $conn->query("UPDATE users SET last_login = NOW() WHERE id = '{$user['id']}'");

                        $authenticated = true;
                        $dest = 'admin/index.php?page=home';
                        $role_label = ($user['type'] == 2 || ($user['role'] ?? '') === 'evaluator') ? 'Evaluator' : 'Administrator';
                        $message = "Welcome, {$role_label}! Redirecting to dashboard...";
                        $type = "success";
                        echo "<script>setTimeout(() => { window.location.href = " . json_encode(base_url . $dest) . "; }, 1000);</script>";
                    } else {
                        $message = "Your staff account has been deactivated. Please contact the administrator.";
                        $type = "error";
                        $authenticated = 'blocked';
                    }
                }
            }
            $stmt->close();
        }

        if (!$authenticated) {
            $message = "Invalid identifier or password. Please verify your Student ID, Email/Username, or Staff credentials.";
            $type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 antialiased">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Institutional Portal Sign In | <?php echo htmlspecialchars($_settings->info('name')) ?></title>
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

  <!-- Main Unified Split Card -->
  <div class="max-w-4xl w-full bg-white rounded-3xl shadow-xl border border-slate-200/90 overflow-hidden grid grid-cols-1 md:grid-cols-2">
    
    <!-- Left Hero Brand Column -->
    <div class="bg-gradient-to-br from-slate-900 via-brand-950 to-brand-900 p-8 sm:p-12 text-white flex flex-col justify-between relative overflow-hidden">
      <div class="absolute -top-24 -left-24 w-60 h-60 bg-brand-500/10 rounded-full blur-3xl pointer-events-none"></div>
      
      <!-- Top Branding -->
      <div>
        <a href="<?php echo base_url ?>" class="inline-flex items-center gap-2.5 group">
          <div class="w-10 h-10 rounded-xl bg-brand-700 flex items-center justify-center p-2 text-white shadow-md" title="VVNOTCAS">
            <?php if (is_file(base_app . 'uploads/logo.png')): ?>
              <img src="<?php echo base_url ?>uploads/logo.png" alt="VVNOTCAS Logo" class="w-full h-full object-contain filter brightness-125">
            <?php else: ?>
              <i class="fa fa-vault text-base"></i>
            <?php endif; ?>
          </div>
          <?php if (is_file(base_app . 'uploads/school_logo.png')): ?>
            <div class="w-10 h-10 rounded-xl bg-white border border-white/20 flex items-center justify-center p-1 shadow-md" title="Clarendon College">
              <img src="<?php echo base_url ?>uploads/school_logo.png" alt="Clarendon College" class="w-full h-full object-contain">
            </div>
          <?php endif; ?>
          <div>
            <span class="font-extrabold text-white text-base tracking-tight">Virtual Vault Nexus</span>
            <span class="block text-[10px] text-brand-300 font-semibold tracking-wider uppercase">Online Thesis and Capstone Archiving System</span>
          </div>
        </a>
      </div>

      <!-- Mid Content -->
      <div class="my-8">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-brand-200 backdrop-blur-sm mb-4">
          <i class="fa fa-graduation-cap text-[10px]"></i>
          <span>Clarendon College Academic Repository</span>
        </span>
        <h2 class="text-2xl sm:text-3xl font-extrabold leading-tight tracking-tight mb-3">
          Welcome to Virtual Vault Nexus.
        </h2>
        <p class="text-xs text-slate-300 leading-relaxed">
          Virtual Vault Nexus (VVN OTCAS) is Clarendon College's official digital repository dedicated to preserving, organizing, and showcasing institutional theses and capstone projects. It provides a secure, streamlined platform to safeguard academic intellectual property and foster collaborative scholarly research.
        </p>
      </div>

      <!-- Bottom Info -->
      <div class="pt-6 border-t border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-400">
        <p>&copy; <?php echo date('Y') ?> <?php echo htmlspecialchars($_settings->info('name') ?: 'Virtual Vault Nexus') ?> &bull;. All rights reserved.</p>
        <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold bg-brand-500/20 text-brand-300 rounded border border-brand-500/30">Version 2.0</span>
      </div>
    </div>

    <!-- Right Login Form Column -->
    <div class="p-8 sm:p-12 flex flex-col justify-between">
      <div>
        <div class="mb-6">
          <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Sign In</h1>
          <p class="text-xs text-slate-500 mt-1">
            Please enter your account credentials to access Virtual Vault Nexus.
          </p>
        </div>

        <?php if (!empty($message)): ?>
          <div class="mb-5 p-3.5 rounded-2xl text-xs font-semibold flex items-center gap-3 <?php echo $type === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
            <i class="fa <?php echo $type === 'success' ? 'fa-check-circle text-emerald-600' : 'fa-circle-exclamation text-rose-600' ?> text-sm flex-shrink-0"></i>
            <span><?php echo htmlspecialchars($message) ?></span>
          </div>
        <?php endif; ?>

        <form action="login.php<?php echo !empty($redirect) ? '?redirect=' . urlencode($redirect) : '' ?>" method="POST" class="space-y-4">
          <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect) ?>">
          
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
              Account Identifier
            </label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
                <i class="fa fa-user"></i>
              </span>
              <input type="text" name="credential" required 
                     value="<?php echo htmlspecialchars($_POST['credential'] ?? '') ?>"
                     placeholder="Enter your ID, username, or email" 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-3.5 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500 focus:outline-none transition-all">
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Password</label>
            </div>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
                <i class="fa fa-lock"></i>
              </span>
              <input type="password" id="loginPassword" name="password" required placeholder="••••••••" 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-10 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500 focus:outline-none transition-all">
              <button type="button" id="togglePasswordBtn" 
                      class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 text-xs transition-colors"
                      title="Show / Hide Password">
                <i class="fa fa-eye" id="togglePasswordIcon"></i>
              </button>
            </div>
          </div>

          <!-- Captcha Widget -->
          <?php echo Captcha::render('login') ?>

          <button type="submit" 
                  class="w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs tracking-wider uppercase shadow-md transition-all flex items-center justify-center gap-2 mt-3">
            <span>Sign In</span>
            <i class="fa fa-arrow-right text-[11px]"></i>
          </button>
        </form>

        <!-- Account Registration & Activation Options -->
        <div class="mt-8 pt-5 border-t border-slate-100 space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-center">
            <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80">
              <span class="text-[11px] text-slate-500 block">First time student?</span>
              <a href="<?php echo base_url ?>student_register.php" class="text-xs font-bold text-brand-600 hover:text-brand-800 transition-colors mt-0.5 inline-flex items-center gap-1">
                <i class="fa fa-user-graduate text-[11px]"></i> Activate Student &rarr;
              </a>
            </div>
            <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80">
              <span class="text-[11px] text-slate-500 block">First time facilitator?</span>
              <a href="<?php echo base_url ?>facilitator_register.php" class="text-xs font-bold text-brand-600 hover:text-brand-800 transition-colors mt-0.5 inline-flex items-center gap-1">
                <i class="fa fa-chalkboard-user text-[11px]"></i> Activate Facilitator &rarr;
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Institutional Footer Note -->
      <div class="mt-8 pt-4 border-t border-slate-100 text-center text-[11px] text-slate-400">
        <span>Clarendon College Inc.</span>
      </div>

    </div>

  </div>

  <!-- Persistent Interactive Demo Floating Controller on Login Page -->
  <?php if ($is_demo_active): ?>
    <?php
      $m_names = [
        '1' => 'Option 1: Hybrid Teaser', 
        '2' => 'Option 2: Blurred Preview', 
        '3' => 'Option 3: Strict Direct Gate', 
        '4' => 'Option 4: Complete Site Wall',
        '5' => 'Option 5: Full Open Access'
      ];
    ?>
    <div class="fixed bottom-4 left-1/2 -translate-x-1/2 sm:left-auto sm:right-6 sm:translate-x-0 z-50 flex flex-col sm:flex-row items-center gap-2 sm:gap-3 p-3 bg-slate-900/95 text-white rounded-2xl shadow-2xl border border-slate-700/80 text-xs backdrop-blur-md max-w-lg w-auto">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center font-bold text-sm shadow-sm flex-shrink-0">
          <i class="fa fa-flask"></i>
        </div>
        <div>
          <div class="font-extrabold flex items-center gap-1.5 text-slate-100">
            <span>Demo Mode:</span>
            <span class="text-amber-400 font-bold"><?php echo htmlspecialchars($m_names[$security_mode] ?? 'Option ' . $security_mode) ?></span>
          </div>
          <span class="text-[10px] text-slate-300 font-medium block">Simulating visitor experience</span>
        </div>
      </div>

      <div class="flex items-center gap-1 pt-2 sm:pt-0 border-t sm:border-t-0 sm:border-l border-slate-700 sm:pl-3">
        <a href="<?php echo base_url ?>index.php?demo_mode=1" 
           title="Switch to Option 1: Hybrid Teaser"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '1' ? 'bg-brand-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 1
        </a>
        <a href="<?php echo base_url ?>index.php?demo_mode=2" 
           title="Switch to Option 2: Blurred Content Preview"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '2' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 2
        </a>
        <a href="<?php echo base_url ?>index.php?demo_mode=3" 
           title="Switch to Option 3: Strict Direct Gatekeeper"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '3' ? 'bg-amber-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 3
        </a>
        <a href="<?php echo base_url ?>login.php?demo_mode=4" 
           title="Switch to Option 4: Complete Site Wall"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '4' ? 'bg-rose-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 4
        </a>
        <a href="<?php echo base_url ?>index.php?demo_mode=5" 
           title="Switch to Option 5: Full Open Access"
           class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors <?php echo $security_mode === '5' ? 'bg-emerald-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' ?>">
          Opt 5
        </a>
        <a href="<?php echo base_url ?>login.php?exit_demo=1" 
           title="Exit Demo and return to real database settings"
           class="ml-1.5 px-2.5 py-1 bg-white/10 hover:bg-white/20 rounded-lg text-[10px] font-bold text-slate-200 transition-colors border border-white/10 whitespace-nowrap">
          <i class="fa fa-times text-[9px] mr-1"></i>Exit
        </a>
      </div>
    </div>
  <?php endif; ?>

  <script>
    // Password Visibility Toggle
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const pwdInput = document.getElementById('loginPassword');
    const icon = document.getElementById('togglePasswordIcon');
    if (toggleBtn && pwdInput && icon) {
      toggleBtn.addEventListener('click', function() {
        if (pwdInput.type === 'password') {
          pwdInput.type = 'text';
          icon.classList.remove('fa-eye');
          icon.classList.add('fa-eye-slash');
        } else {
          pwdInput.type = 'password';
          icon.classList.remove('fa-eye-slash');
          icon.classList.add('fa-eye');
        }
      });
    }
  </script>

</body>
</html>
