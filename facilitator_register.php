<?php
require_once(__DIR__ . '/config.php');

$message = '';
$type = '';
$step = 1;
$validated_facilitator = null;

// Fetch active degree programs for the verification dropdown
$courses_qry = $conn->query("SELECT id, name FROM course_list WHERE status = 1 ORDER BY name ASC");
$course_options = [];
if ($courses_qry && $courses_qry->num_rows > 0) {
    while ($c = $courses_qry->fetch_assoc()) {
        $course_options[] = $c;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['validate'])) {
        $captcha_err = '';
        if (!Captcha::verify('fac_reg_1', $captcha_err)) {
            $message = $captcha_err;
            $type = "error";
        } else {
            // Step 1: Validate against facilitator roster records
            $email = trim($_POST['email'] ?? '');
            $firstname = trim($_POST['firstname'] ?? '');
            $middlename = trim($_POST['middle_name'] ?? '');
            $lastname = trim($_POST['lastname'] ?? '');
            $course_id = intval($_POST['course_id'] ?? 0);

            if (empty($email) || empty($firstname) || empty($lastname)) {
                $message = "Please complete all required fields.";
                $type = "error";
            } else {
                $stmt = $conn->prepare("SELECT f.*, c.name as course_name, d.name as department_name 
                    FROM facilitator_list f 
                    LEFT JOIN course_list c ON f.course_id = c.id 
                    LEFT JOIN department_list d ON f.department_id = d.id 
                    WHERE LOWER(TRIM(f.email)) = LOWER(?) AND LOWER(TRIM(f.firstname)) = LOWER(?) AND LOWER(TRIM(f.lastname)) = LOWER(?)");
                $stmt->bind_param("sss", $email, $firstname, $lastname);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result && $result->num_rows > 0) {
                    $matched_user = null;
                    while ($row = $result->fetch_assoc()) {
                        // If course was selected and record has course_id, verify program match
                        if ($course_id > 0 && $row['course_id'] > 0 && $row['course_id'] != $course_id) {
                            continue;
                        }
                        $matched_user = $row;
                        break;
                    }

                    if (!$matched_user) {
                        $message = "Your name and identifier matched, but the selected degree program does not match institutional records.";
                        $type = "error";
                    } elseif ($matched_user['status'] == 1 && !empty($matched_user['password'])) {
                        $message = "Your facilitator account has already been activated! Please log in.";
                        $type = "error";
                    } else {
                        $step = 2;
                        $validated_facilitator = $matched_user;
                    }
                } else {
                    $message = "The provided details do not match Clarendon College faculty records. Please check your spelling and institutional email/username.";
                    $type = "error";
                }
                $stmt->close();
            }
        }

    } elseif (isset($_POST['register'])) {
        $captcha_err = '';
        if (!Captcha::verify('fac_reg_2', $captcha_err)) {
            $message = $captcha_err;
            $type = "error";
            $step = 2;
        } else {
            // Step 2: Validate unique strong password and activate account
            $fac_id = intval($_POST['facilitator_id'] ?? 0);
            $email = trim($_POST['email'] ?? '');
            $firstname = trim($_POST['firstname'] ?? '');
            $lastname = trim($_POST['lastname'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

        // Re-hydrate validated_facilitator in case of errors
        $chk_fac = $conn->query("SELECT f.*, c.name as course_name, d.name as department_name 
            FROM facilitator_list f 
            LEFT JOIN course_list c ON f.course_id = c.id 
            LEFT JOIN department_list d ON f.department_id = d.id 
            WHERE f.id = '{$fac_id}'");
        if ($chk_fac && $chk_fac->num_rows > 0) {
            $validated_facilitator = $chk_fac->fetch_assoc();
            $email = $validated_facilitator['email'];
            $firstname = $validated_facilitator['firstname'];
            $lastname = $validated_facilitator['lastname'];
        }

        // Validate strong password requirements
        $pw_error = '';
        if (strlen($password) < 8) {
            $pw_error = "Password must be at least 8 characters long.";
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $pw_error = "Password must include at least one uppercase letter (A-Z).";
        } elseif (!preg_match('/[a-z]/', $password)) {
            $pw_error = "Password must include at least one lowercase letter (a-z).";
        } elseif (!preg_match('/[0-9]/', $password)) {
            $pw_error = "Password must include at least one numeric number (0-9).";
        } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            $pw_error = "Password must include at least one special character (e.g. !@#$%^&*).";
        } elseif ($password !== $confirm_password) {
            $pw_error = "Passwords do not match. Please verify.";
        } else {
            // Uniqueness validation: must not contain personal identifier or names
            $pw_lower = strtolower($password);
            $email_prefix = (strpos($email, '@') !== false) ? explode('@', $email)[0] : '';
            $check_terms = [
                'email/username' => strtolower($email),
                'username prefix' => strtolower($email_prefix),
                'first name' => strtolower($firstname),
                'last name' => strtolower($lastname)
            ];
            foreach ($check_terms as $label => $term) {
                $term_clean = trim($term);
                if (strlen($term_clean) >= 3 && strpos($pw_lower, $term_clean) !== false) {
                    $pw_error = "Password must be unique and cannot contain your {$label}.";
                    break;
                }
            }

            // Also disallow commonly known trivial passwords
            $common = ['password123!', 'admin123!', 'clarc2025!', 'clarc2026!'];
            if (in_array($pw_lower, $common)) {
                $pw_error = "Please choose a more unique, secure password.";
            }
        }

        if (!empty($pw_error)) {
            $message = $pw_error;
            $type = "error";
            $step = 2;
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE facilitator_list SET status = 1, password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed, $fac_id);
            $stmt->execute();

            if ($stmt->affected_rows >= 0) {
                $message = "Facilitator account successfully activated! Redirecting to login portal...";
                $type = "success";
                echo "<script>setTimeout(() => { window.location.href = 'login.php'; }, 1500);</script>";
            } else {
                $message = "An error occurred during account activation. Please try again.";
                $type = "error";
                $step = 2;
            }
            $stmt->close();
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 antialiased">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facilitator Account Activation | <?php echo htmlspecialchars($_settings->info('name')) ?></title>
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

  <div class="max-w-2xl w-full bg-white rounded-3xl shadow-xl border border-slate-200/90 overflow-hidden">
    
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-brand-950 to-brand-900 p-8 text-white relative">
      <div class="flex items-center justify-between mb-4">
        <a href="<?php echo base_url ?>" class="inline-flex items-center gap-2">
          <div class="w-9 h-9 rounded-xl bg-brand-700 flex items-center justify-center p-1.5 shadow-sm" title="VVNOTCAS">
            <?php if (is_file(base_app . 'uploads/logo.png')): ?>
              <img src="<?php echo base_url ?>uploads/logo.png" alt="VVNOTCAS Logo" class="w-full h-full object-contain filter brightness-125">
            <?php else: ?>
              <i class="fa fa-vault text-sm"></i>
            <?php endif; ?>
          </div>
          <?php if (is_file(base_app . 'uploads/school_logo.png')): ?>
            <div class="w-9 h-9 rounded-xl bg-white border border-white/20 flex items-center justify-center p-1 shadow-sm" title="Clarendon College">
              <img src="<?php echo base_url ?>uploads/school_logo.png" alt="Clarendon College" class="w-full h-full object-contain">
            </div>
          <?php endif; ?>
          <span class="font-extrabold text-sm tracking-tight">Virtual Vault Nexus</span>
        </a>
        <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-white/10 text-brand-200">
          <?php echo $step === 1 ? 'Step 1 of 2' : 'Step 2 of 2' ?>
        </span>
      </div>

      <h1 class="text-2xl font-black tracking-tight">Facilitator Identity Activation</h1>
      <p class="text-xs text-slate-300 mt-1">
        <?php echo $step === 1 ? 'Verify your appointment against the Clarendon College Faculty Roster.' : 'Create a unique, secure password to complete activation.' ?>
      </p>
    </div>

    <!-- Body Area -->
    <div class="p-8 sm:p-10">
      
      <?php if (!empty($message)): ?>
        <div class="mb-6 p-4 rounded-xl text-xs font-semibold flex items-center gap-3 <?php echo $type === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
          <i class="fa <?php echo $type === 'success' ? 'fa-check-circle text-emerald-600' : 'fa-circle-exclamation text-rose-600' ?>"></i>
          <span><?php echo htmlspecialchars($message) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($step === 1): ?>
        <!-- Step 1 Form: Identity Verification -->
        <form action="facilitator_register.php" method="POST" class="space-y-4">
          <input type="hidden" name="validate" value="1">

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Institutional Email / Username *</label>
            <input type="text" name="email" required placeholder="e.g. bsis@clarc.com or bsis" 
                   value="<?php echo htmlspecialchars($_POST['email'] ?? '') ?>"
                   class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">First Name *</label>
              <input type="text" name="firstname" required placeholder="e.g. Roderick" 
                     value="<?php echo htmlspecialchars($_POST['firstname'] ?? '') ?>"
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Middle Name</label>
              <input type="text" name="middle_name" placeholder="e.g. F." 
                     value="<?php echo htmlspecialchars($_POST['middle_name'] ?? '') ?>"
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Last Name *</label>
              <input type="text" name="lastname" required placeholder="e.g. Mayo" 
                     value="<?php echo htmlspecialchars($_POST['lastname'] ?? '') ?>"
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Assigned Degree Program / Course *</label>
            <select name="course_id" required 
                    class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-3 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
              <option value="">-- Select Degree Program --</option>
              <?php foreach ($course_options as $co): ?>
                <option value="<?php echo $co['id'] ?>" <?php echo (isset($_POST['course_id']) && $_POST['course_id'] == $co['id']) ? 'selected' : '' ?>>
                  <?php echo htmlspecialchars($co['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Captcha Widget -->
          <?php echo Captcha::render('fac_reg_1') ?>

          <button type="submit" 
                  class="w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs tracking-wider uppercase shadow-md transition-all mt-4 flex items-center justify-center gap-2">
            <span>Verify Faculty Appointment</span>
            <i class="fa fa-arrow-right text-[11px]"></i>
          </button>
        </form>

      <?php else: ?>
        <!-- Step 2 Form: Unique Strong Password Creation -->
        <div class="mb-6 p-4 rounded-2xl bg-brand-50 border border-brand-200 flex items-center justify-between text-xs">
          <div>
            <span class="text-brand-900 font-bold block">
              Verified Faculty: <?php echo htmlspecialchars(($validated_facilitator['firstname'] ?? '') . ' ' . ($validated_facilitator['lastname'] ?? '')) ?>
            </span>
            <span class="text-brand-700 font-medium block mt-0.5">
              Program: <?php echo htmlspecialchars($validated_facilitator['course_name'] ?: 'Adviser Program') ?> 
              <?php if (!empty($validated_facilitator['department_name'])): ?>
                &bull; <?php echo htmlspecialchars($validated_facilitator['department_name']) ?>
              <?php endif; ?>
            </span>
          </div>
          <span class="w-8 h-8 rounded-full bg-brand-600 text-white flex items-center justify-center font-bold flex-shrink-0">
            <i class="fa fa-check text-xs"></i>
          </span>
        </div>

        <form action="facilitator_register.php" method="POST" id="activationForm" class="space-y-4">
          <input type="hidden" name="register" value="1">
          <input type="hidden" name="facilitator_id" value="<?php echo $validated_facilitator['id'] ?>">
          <input type="hidden" name="email" id="userEmail" value="<?php echo htmlspecialchars($validated_facilitator['email']) ?>">
          <input type="hidden" name="firstname" id="userFn" value="<?php echo htmlspecialchars($validated_facilitator['firstname']) ?>">
          <input type="hidden" name="lastname" id="userLn" value="<?php echo htmlspecialchars($validated_facilitator['lastname']) ?>">

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Set New Password</label>
            <div class="relative">
              <input type="password" name="password" id="password" required placeholder="Enter strong password" 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-3 pr-10 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
              <button type="button" onclick="togglePassword('password', 'pwIcon1')" 
                      class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                <i class="fa fa-eye text-xs" id="pwIcon1"></i>
              </button>
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Confirm New Password</label>
            <div class="relative">
              <input type="password" name="confirm_password" id="confirm_password" required placeholder="Re-type password" 
                     class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-3 pr-10 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none transition-all">
              <button type="button" onclick="togglePassword('confirm_password', 'pwIcon2')" 
                      class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                <i class="fa fa-eye text-xs" id="pwIcon2"></i>
              </button>
            </div>
          </div>

          <!-- Real-Time Password Checklist -->
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-2">
            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider block">Password Security Requirements</span>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] pt-1">
              <div id="req-len" class="flex items-center gap-2 text-slate-400 transition-colors">
                <i class="fa fa-circle-xmark text-rose-500 req-icon"></i>
                <span>At least 8 characters</span>
              </div>
              <div id="req-upper" class="flex items-center gap-2 text-slate-400 transition-colors">
                <i class="fa fa-circle-xmark text-rose-500 req-icon"></i>
                <span>Uppercase letter (A-Z)</span>
              </div>
              <div id="req-lower" class="flex items-center gap-2 text-slate-400 transition-colors">
                <i class="fa fa-circle-xmark text-rose-500 req-icon"></i>
                <span>Lowercase letter (a-z)</span>
              </div>
              <div id="req-num" class="flex items-center gap-2 text-slate-400 transition-colors">
                <i class="fa fa-circle-xmark text-rose-500 req-icon"></i>
                <span>Numeric number (0-9)</span>
              </div>
              <div id="req-spec" class="flex items-center gap-2 text-slate-400 transition-colors">
                <i class="fa fa-circle-xmark text-rose-500 req-icon"></i>
                <span>Special character (!@#$%^&*)</span>
              </div>
              <div id="req-uniq" class="flex items-center gap-2 text-slate-400 transition-colors">
                <i class="fa fa-circle-xmark text-rose-500 req-icon"></i>
                <span>Unique (not your name/email)</span>
              </div>
            </div>

            <div id="req-match" class="flex items-center gap-2 text-slate-400 text-[11px] pt-1 border-t border-slate-200/60">
              <i class="fa fa-circle-xmark text-rose-500 req-icon"></i>
              <span>Passwords match</span>
            </div>
          </div>

          <!-- Captcha Widget -->
          <?php echo Captcha::render('fac_reg_2') ?>

          <button type="submit" id="submitBtn" 
                  class="w-full py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs tracking-wider uppercase shadow-md transition-all mt-4 flex items-center justify-center gap-2">
            <span>Complete Activation & Sign In</span>
            <i class="fa fa-check text-xs"></i>
          </button>
        </form>

        <script>
        function togglePassword(inputId, iconId) {
          const inp = document.getElementById(inputId);
          const ico = document.getElementById(iconId);
          if (inp.type === 'password') {
            inp.type = 'text';
            ico.classList.replace('fa-eye', 'fa-eye-slash');
          } else {
            inp.type = 'password';
            ico.classList.replace('fa-eye-slash', 'fa-eye');
          }
        }

        const pwInput = document.getElementById('password');
        const confirmPwInput = document.getElementById('confirm_password');
        const userEmail = (document.getElementById('userEmail')?.value || '').toLowerCase();
        const userFn = (document.getElementById('userFn')?.value || '').toLowerCase();
        const userLn = (document.getElementById('userLn')?.value || '').toLowerCase();

        function updateChecklist() {
          const val = pwInput.value;
          const conf = confirmPwInput.value;

          const hasLen = val.length >= 8;
          const hasUpper = /[A-Z]/.test(val);
          const hasLower = /[a-z]/.test(val);
          const hasNum = /[0-9]/.test(val);
          const hasSpec = /[^a-zA-Z0-9]/.test(val);

          const lowerVal = val.toLowerCase();
          const emailPrefix = userEmail.includes('@') ? userEmail.split('@')[0] : '';
          let isUnique = true;
          if (val.length > 0) {
            if (userEmail.length >= 3 && lowerVal.includes(userEmail)) isUnique = false;
            if (emailPrefix.length >= 3 && lowerVal.includes(emailPrefix)) isUnique = false;
            if (userFn.length >= 3 && lowerVal.includes(userFn)) isUnique = false;
            if (userLn.length >= 3 && lowerVal.includes(userLn)) isUnique = false;
          } else {
            isUnique = false;
          }

          const isMatch = val.length > 0 && val === conf;

          setReq('req-len', hasLen);
          setReq('req-upper', hasUpper);
          setReq('req-lower', hasLower);
          setReq('req-num', hasNum);
          setReq('req-spec', hasSpec);
          setReq('req-uniq', isUnique);
          setReq('req-match', isMatch);
        }

        function setReq(id, valid) {
          const el = document.getElementById(id);
          if (!el) return;
          const icon = el.querySelector('.req-icon');
          if (valid) {
            el.classList.remove('text-slate-400');
            el.classList.add('text-emerald-700', 'font-semibold');
            icon.classList.remove('fa-circle-xmark', 'text-rose-500');
            icon.classList.add('fa-circle-check', 'text-emerald-600');
          } else {
            el.classList.remove('text-emerald-700', 'font-semibold');
            el.classList.add('text-slate-400');
            icon.classList.remove('fa-circle-check', 'text-emerald-600');
            icon.classList.add('fa-circle-xmark', 'text-rose-500');
          }
        }

        pwInput?.addEventListener('input', updateChecklist);
        confirmPwInput?.addEventListener('input', updateChecklist);
        updateChecklist();
        </script>
      <?php endif; ?>

      <!-- Return link -->
      <div class="mt-6 pt-6 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
        <a href="login.php" class="font-semibold text-brand-600 hover:underline">&larr; Return to Sign In</a>
        <span>Clarendon College VVN OTCAS</span>
      </div>

    </div>

  </div>

</body>
</html>
