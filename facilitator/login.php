<?php
require_once(dirname(__DIR__) . '/config.php');

if (isset($_SESSION['userdata']['login_type']) && $_SESSION['userdata']['login_type'] == 2) {
    redirect('facilitator/index.php?page=home');
    exit;
}

// Seamlessly route GET requests to the Centralized Institutional Login Portal
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php?redirect=' . urlencode('facilitator/index.php?page=home'));
    exit;
}

$message = '';
$type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $captcha_err = '';
    if (!Captcha::verify('fac_login', $captcha_err)) {
        $message = $captcha_err;
        $type = 'error';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT *, CONCAT(lastname, ', ', firstname, ' ', COALESCE(middlename,'')) AS fullname FROM facilitator_list WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $res = $result->fetch_assoc();
        if (empty($res['password'])) {
            $message = "Your facilitator account is not activated yet. Please complete account activation first.";
            $type = "error";
        } else {
            $is_valid = false;
            if (password_verify($password, $res['password']) || md5($password) === $res['password']) {
                $is_valid = true;
                // Transparently upgrade legacy MD5 hash to BCRYPT
                if (password_needs_rehash($res['password'], PASSWORD_BCRYPT) || md5($password) === $res['password']) {
                    $new_hash = password_hash($password, PASSWORD_BCRYPT);
                    $up_stmt = $conn->prepare("UPDATE `facilitator_list` SET `password` = ? WHERE `id` = ?");
                    $up_stmt->bind_param("si", $new_hash, $res['id']);
                    $up_stmt->execute();
                    $up_stmt->close();
                }
            }

            if ($is_valid) {
                if ($res['status'] == 1) {
                    // Clear any active student session to ensure strictly one active role per browser session
                    $_settings->clear_student_session();

                    foreach ($res as $k => $v) {
                        if (!is_numeric($k) && $k !== 'password') {
                            $_settings->set_userdata($k, $v);
                        }
                    }
                    $_settings->set_userdata('login_type', 2);
                    $message = "Login successful! Redirecting to workspace...";
                    $type = "success";
                    echo "<script>setTimeout(() => { window.location.href = '" . base_url . "facilitator/index.php?page=home'; }, 1000);</script>";
                } else {
                    $message = "Your facilitator account is pending activation. Please complete account activation.";
                    $type = "error";
                }
            } else {
                $message = "Invalid email/username or password.";
                $type = "error";
            }
        }
    } else {
        $message = "No facilitator account found matching that email or username.";
        $type = "error";
    }
    $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 antialiased">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facilitator Portal | <?php echo htmlspecialchars($_settings->info('name')) ?></title>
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

  <div class="max-w-4xl w-full bg-white rounded-3xl shadow-xl border border-slate-200/90 overflow-hidden grid grid-cols-1 md:grid-cols-2">
    
    <!-- Left Hero Column -->
    <div class="bg-gradient-to-br from-slate-900 via-brand-950 to-brand-900 p-8 sm:p-12 text-white flex flex-col justify-between relative overflow-hidden">
      <div>
        <a href="<?php echo base_url ?>" class="inline-flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-brand-700 flex items-center justify-center p-2 text-white shadow-md">
            <i class="fa fa-chalkboard-user text-base"></i>
          </div>
          <div>
            <span class="font-extrabold text-white text-base tracking-tight">Virtual Vault Nexus</span>
            <span class="block text-[10px] text-brand-300 font-semibold tracking-wider uppercase">Facilitator Workspace</span>
          </div>
        </a>
      </div>

      <div class="my-8">
        <span class="inline-block px-3 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-brand-200 backdrop-blur-sm mb-4">
          Academic Research Advisers
        </span>
        <h2 class="text-2xl sm:text-3xl font-extrabold leading-tight tracking-tight mb-3">
          Curate, evaluate, and publish student capstones.
        </h2>
        <p class="text-xs text-slate-300 leading-relaxed">
          Upload verified student theses, monitor consultation readership, and submit change requests for revised manuscripts.
        </p>
      </div>

      <div class="pt-6 border-t border-white/10 flex items-center justify-between text-xs text-slate-400">
        <span>Institutional Faculty Portal</span>
        <a href="<?php echo base_url ?>" class="text-brand-300 hover:text-white font-semibold flex items-center gap-1">
          <span>Main Site</span> <i class="fa fa-arrow-right text-[10px]"></i>
        </a>
      </div>
    </div>

    <!-- Right Login Form Column -->
    <div class="p-8 sm:p-12 flex flex-col justify-between">
      <div>
        <div class="mb-6">
          <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Facilitator Login</h1>
          <p class="text-xs text-slate-500 mt-1">Sign in with your facilitator email or username.</p>
        </div>

        <?php if (!empty($message)): ?>
          <div class="mb-5 p-4 rounded-xl text-xs font-semibold flex items-center gap-3 <?php echo $type === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
            <i class="fa <?php echo $type === 'success' ? 'fa-check-circle text-emerald-600' : 'fa-circle-exclamation text-rose-600' ?>"></i>
            <span><?php echo htmlspecialchars($message) ?></span>
          </div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email or Username</label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
                <i class="fa fa-user"></i>
              </span>
              <input type="text" name="email" required placeholder="name@example.com or username" 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-3.5 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password</label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
                <i class="fa fa-lock"></i>
              </span>
              <input type="password" name="password" required placeholder="••••••••" 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-3.5 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
            </div>
          </div>

          <!-- Captcha Widget -->
          <?php echo Captcha::render('fac_login') ?>

          <button type="submit" 
                  class="w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs tracking-wider uppercase shadow-md transition-all mt-2">
            Enter Facilitator Workspace
          </button>
        </form>

        <div class="mt-6 pt-6 border-t border-slate-100 text-center">
          <p class="text-xs text-slate-500">
            First time logging in as an academic facilitator?
          </p>
          <a href="<?php echo base_url ?>facilitator_register.php" class="inline-block mt-1 text-xs font-bold text-brand-600 hover:text-brand-800 transition-colors">
            Activate Facilitator Account &rarr;
          </a>
        </div>
      </div>

      <div class="mt-8 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
        <a href="<?php echo base_url ?>login.php" class="hover:text-slate-700">Central Login</a>
        <span>&bull;</span>
        <a href="<?php echo base_url ?>student_register.php" class="hover:text-slate-700">Student Activation</a>
        <span>&bull;</span>
        <a href="<?php echo base_url ?>admin/login.php" class="hover:text-slate-700">Staff Console</a>
      </div>

    </div>

  </div>

</body>
</html>
