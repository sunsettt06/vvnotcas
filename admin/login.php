<?php
require_once(dirname(__DIR__) . '/config.php');

if (isset($_SESSION['userdata']['login_type']) && $_SESSION['userdata']['login_type'] == 1) {
    redirect('admin/index.php?page=home');
    exit;
}

// Seamlessly route GET requests to the Centralized Institutional Login Portal
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php?redirect=' . urlencode('admin/index.php?page=home'));
    exit;
}

$message = '';
$type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $captcha_err = '';
    if (!Captcha::verify('admin_login', $captcha_err)) {
        $message = $captcha_err;
        $type = 'error';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $is_valid = false;
        if (password_verify($password, $user['password']) || md5($password) === $user['password']) {
            $is_valid = true;
        }

        if ($is_valid) {
            $u_status = $user['status'] ?? 1;
            if ($u_status == 1 || $u_status === 'active') {
                if (!isset($user['type'])) {
                    $user['type'] = ($user['role'] === 'evaluator') ? 2 : 1;
                }
                // Clear any active student session to ensure strictly one active role per browser session
                $_settings->clear_student_session();

                foreach ($user as $k => $v) {
                    if (!is_numeric($k) && $k !== 'password') {
                        $_settings->set_userdata($k, $v);
                    }
                }
                $_settings->set_userdata('login_type', 1);

                $message = "Authentication successful! Redirecting to dashboard...";
                $type = "success";
                echo "<script>setTimeout(() => { window.location.href = '" . base_url . "admin/index.php?page=home'; }, 1000);</script>";
            } else {
                $message = "Your staff account has been deactivated.";
                $type = "error";
            }
        } else {
            $message = "Invalid password.";
            $type = "error";
        }
    } else {
        $message = "Staff username not found.";
        $type = "error";
    }
    $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900 antialiased">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administrative Portal | <?php echo htmlspecialchars($_settings->info('name')) ?></title>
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
<body class="min-h-full flex items-center justify-center p-4 sm:p-6 lg:p-8 font-sans bg-slate-950">

  <div class="max-w-md w-full bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 p-8 sm:p-10 text-white relative">
    
    <div class="text-center mb-8">
      <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-brand-700 to-brand-500 flex items-center justify-center p-3 text-white shadow-lg mx-auto mb-4">
        <i class="fa fa-shield-halved text-2xl"></i>
      </div>
      <h1 class="text-xl font-black tracking-tight text-white">Administrative Portal</h1>
      <p class="text-xs text-slate-400 mt-1">Virtual Vault Nexus &bull; Clarendon College</p>
    </div>

    <?php if (!empty($message)): ?>
      <div class="mb-6 p-4 rounded-xl text-xs font-semibold flex items-center gap-3 <?php echo $type === 'success' ? 'bg-emerald-950/80 text-emerald-300 border border-emerald-800' : 'bg-rose-950/80 text-rose-300 border border-rose-800' ?>">
        <i class="fa <?php echo $type === 'success' ? 'fa-check-circle text-emerald-400' : 'fa-circle-exclamation text-rose-400' ?>"></i>
        <span><?php echo htmlspecialchars($message) ?></span>
      </div>
    <?php endif; ?>

    <form action="login.php" method="POST" class="space-y-4">
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Staff Username</label>
        <div class="relative">
          <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
            <i class="fa fa-user-shield"></i>
          </span>
          <input type="text" name="username" required placeholder="admin" autofocus 
                 class="w-full text-xs rounded-xl border border-slate-700 bg-slate-800/80 text-white pl-10 pr-3.5 py-3 focus:bg-slate-800 focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Password</label>
        <div class="relative">
          <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-xs">
            <i class="fa fa-lock"></i>
          </span>
          <input type="password" name="password" required placeholder="••••••••" 
                 class="w-full text-xs rounded-xl border border-slate-700 bg-slate-800/80 text-white pl-10 pr-3.5 py-3 focus:bg-slate-800 focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
        </div>
      </div>

      <!-- Captcha Widget -->
      <?php echo Captcha::render('admin_login') ?>

      <button type="submit" 
              class="w-full py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-500 text-white font-bold text-xs uppercase tracking-wider shadow-lg transition-all mt-4">
        Authenticate & Enter Console
      </button>
    </form>

    <div class="mt-8 pt-6 border-t border-slate-800 text-center flex items-center justify-between text-xs text-slate-500">
      <a href="<?php echo base_url ?>" class="hover:text-slate-300">&larr; Back to Public Catalog</a>
      <a href="<?php echo base_url ?>facilitator/login.php" class="hover:text-slate-300">Facilitator Login</a>
    </div>

  </div>

</body>
</html>
