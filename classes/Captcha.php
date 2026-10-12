<?php
if (!defined('base_app')) {
    require_once(dirname(__DIR__) . '/config.php');
}

class Captcha {

    /**
     * Check if captcha is enabled globally and for the specific scope.
     * Scope can be 'login' or 'register' (or 'student_reg_1', 'student_reg_2', etc.)
     */
    public static function isEnabled($scope = 'login') {
        global $_settings;
        if (!isset($_settings)) {
            return true;
        }

        $master = $_settings->info('captcha_enabled');
        if ($master === '0' || $master === false || $master === 0) {
            return false;
        }

        if ($scope === 'login') {
            $login_setting = $_settings->info('captcha_login');
            return ($login_setting !== '0' && $login_setting !== 0);
        }

        // Registration scopes
        if ($scope === 'register' || strpos($scope, 'reg') !== false) {
            $reg_setting = $_settings->info('captcha_register');
            return ($reg_setting !== '0' && $reg_setting !== 0);
        }

        return true;
    }

    /**
     * Check if Google reCAPTCHA v2 is active and has valid keys.
     */
    public static function isRecaptcha() {
        global $_settings;
        if (!isset($_settings)) {
            return false;
        }
        $type = $_settings->info('captcha_type');
        $site_key = trim($_settings->info('recaptcha_site_key') ?? '');
        $secret_key = trim($_settings->info('recaptcha_secret_key') ?? '');
        return ($type === 'recaptcha' && !empty($site_key) && !empty($secret_key));
    }

    public static function getSiteKey() {
        global $_settings;
        return trim($_settings->info('recaptcha_site_key') ?? '');
    }

    public static function getSecretKey() {
        global $_settings;
        return trim($_settings->info('recaptcha_secret_key') ?? '');
    }

    /**
     * Generate a 5-character distinct alphanumeric code.
     */
    public static function generateCode($form_id = 'login') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Exclude ambiguous characters: 0, O, 1, I, L
        $chars = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        $len = strlen($chars);
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $chars[random_int(0, $len - 1)];
        }
        $_SESSION['captcha_' . $form_id] = $code;
        return $code;
    }

    /**
     * Generate phonetic spelling for text-to-speech accessibility.
     */
    public static function getPhoneticSpell($code) {
        $map = [
            '2' => 'Number 2', '3' => 'Number 3', '4' => 'Number 4', '5' => 'Number 5',
            '6' => 'Number 6', '7' => 'Number 7', '8' => 'Number 8', '9' => 'Number 9',
            'A' => 'Capital A', 'B' => 'Capital B', 'C' => 'Capital C', 'D' => 'Capital D',
            'E' => 'Capital E', 'F' => 'Capital F', 'G' => 'Capital G', 'H' => 'Capital H',
            'J' => 'Capital J', 'K' => 'Capital K', 'M' => 'Capital M', 'N' => 'Capital N',
            'P' => 'Capital P', 'Q' => 'Capital Q', 'R' => 'Capital R', 'S' => 'Capital S',
            'T' => 'Capital T', 'U' => 'Capital U', 'V' => 'Capital V', 'W' => 'Capital W',
            'X' => 'Capital X', 'Y' => 'Capital Y', 'Z' => 'Capital Z'
        ];
        $parts = [];
        $chars = str_split($code);
        foreach ($chars as $c) {
            $parts[] = $map[$c] ?? $c;
        }
        return implode(', ', $parts);
    }

    /**
     * Generate an SVG image representing the CAPTCHA code.
     */
    public static function generateSVG($code) {
        $width = 140;
        $height = 44;
        
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'" style="display:block;border-radius:10px;user-select:none;">';
        $svg .= '<defs>';
        $svg .= '<linearGradient id="cGrad" x1="0%" y1="0%" x2="100%" y2="100%">';
        $svg .= '<stop offset="0%" stop-color="#f8fafc"/>';
        $svg .= '<stop offset="60%" stop-color="#f1f5f9"/>';
        $svg .= '<stop offset="100%" stop-color="#e2e8f0"/>';
        $svg .= '</linearGradient>';
        $svg .= '<pattern id="cDots" x="0" y="0" width="8" height="8" patternUnits="userSpaceOnUse">';
        $svg .= '<circle cx="2" cy="2" r="0.75" fill="#94a3b8" opacity="0.35"/>';
        $svg .= '</pattern>';
        $svg .= '</defs>';
        
        // Background
        $svg .= '<rect width="'.$width.'" height="'.$height.'" fill="url(#cGrad)"/>';
        $svg .= '<rect width="'.$width.'" height="'.$height.'" fill="url(#cDots)"/>';
        
        // Anti-OCR wavy curves
        $waveColors = ['#881337', '#2563eb', '#059669', '#7c3aed', '#64748b'];
        for ($i = 0; $i < 3; $i++) {
            $x1 = 0;
            $y1 = rand(8, $height - 8);
            $cx1 = rand(30, 60);
            $cy1 = rand(5, $height - 5);
            $cx2 = rand(80, 110);
            $cy2 = rand(5, $height - 5);
            $x2 = $width;
            $y2 = rand(8, $height - 8);
            $stroke = $waveColors[array_rand($waveColors)];
            $strokeWidth = rand(12, 17) / 10;
            $opacity = rand(25, 45) / 100;
            $svg .= '<path d="M '.$x1.','.$y1.' C '.$cx1.','.$cy1.' '.$cx2.','.$cy2.' '.$x2.','.$y2.'" fill="none" stroke="'.$stroke.'" stroke-width="'.$strokeWidth.'" opacity="'.$opacity.'"/>';
        }
        
        // Stylized characters
        $chars = str_split($code);
        $charCount = count($chars);
        $charColors = ['#881337', '#0f172a', '#1e293b', '#991b1b', '#1e3a8a', '#3730a3', '#065f46'];
        $spacing = ($width - 32) / max(1, $charCount);
        
        for ($i = 0; $i < $charCount; $i++) {
            $char = $chars[$i];
            $x = 16 + ($i * $spacing) + rand(-2, 2);
            $y = rand(29, 33);
            $rot = rand(-14, 14);
            $color = $charColors[array_rand($charColors)];
            $fontSize = rand(21, 24);
            
            $svg .= '<text x="'.$x.'" y="'.$y.'" fill="'.$color.'" font-size="'.$fontSize.'" font-weight="900" font-family="Courier New, Consolas, Monaco, monospace" transform="rotate('.$rot.' '.$x.' '.$y.')" letter-spacing="1">'.$char.'</text>';
        }
        
        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Render the CAPTCHA widget for forms.
     */
    public static function render($form_id = 'login') {
        if (!self::isEnabled($form_id)) {
            return '';
        }

        if (self::isRecaptcha()) {
            $site_key = self::getSiteKey();
            ob_start();
            ?>
            <div class="space-y-1.5 recaptcha-wrapper pt-1">
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                <i class="fa fa-shield-halved text-brand-600 mr-1"></i>Security Verification
              </label>
              <div class="g-recaptcha" data-sitekey="<?php echo htmlspecialchars($site_key) ?>"></div>
              <script src="https://www.google.com/recaptcha/api.js" async defer></script>
            </div>
            <?php
            return ob_get_clean();
        }

        // Built-in Visual SVG CAPTCHA
        $code = self::generateCode($form_id);
        $svg = self::generateSVG($code);

        ob_start();
        ?>
        <div class="space-y-2 captcha-wrapper pt-1" id="captcha_wrap_<?php echo $form_id ?>">
          <div class="flex items-center justify-between">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
              <i class="fa fa-shield-halved text-brand-600 mr-1"></i>Security Verification
            </label>
            <span class="text-[10px] text-slate-400 font-semibold tracking-wide">Enter the 5 characters</span>
          </div>

          <div class="flex items-center gap-2">
            <!-- Visual SVG Container -->
            <div class="relative flex-shrink-0 bg-slate-100 border border-slate-200/90 rounded-2xl overflow-hidden shadow-inner flex items-center justify-center p-0.5 cursor-pointer hover:border-brand-300 transition-colors" 
                 id="captcha_box_<?php echo $form_id ?>" 
                 title="Click to generate a new verification code"
                 onclick="refreshCaptcha('<?php echo $form_id ?>')">
              <div id="captcha_svg_<?php echo $form_id ?>" class="w-full h-full flex items-center justify-center select-none">
                <?php echo $svg ?>
              </div>
            </div>

            <!-- Reload Button -->
            <button type="button" 
                    id="captcha_btn_refresh_<?php echo $form_id ?>"
                    onclick="refreshCaptcha('<?php echo $form_id ?>')" 
                    class="h-11 w-11 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-brand-700 flex items-center justify-center transition-all shadow-sm active:scale-95 flex-shrink-0" 
                    title="Change verification code">
              <i class="fa fa-rotate-right text-xs transition-transform" id="captcha_icon_refresh_<?php echo $form_id ?>"></i>
            </button>

            <!-- Audio/Listen Button -->
            <button type="button" 
                    id="captcha_btn_audio_<?php echo $form_id ?>"
                    onclick="playCaptchaAudio('<?php echo $form_id ?>')" 
                    class="h-11 w-11 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-brand-700 flex items-center justify-center transition-all shadow-sm active:scale-95 flex-shrink-0" 
                    title="Listen to code (Audio Assistance)">
              <i class="fa fa-volume-high text-xs" id="captcha_icon_audio_<?php echo $form_id ?>"></i>
            </button>
          </div>

          <!-- Input Field -->
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
              <i class="fa fa-key"></i>
            </span>
            <input type="text" 
                   name="captcha_code" 
                   id="captcha_input_<?php echo $form_id ?>" 
                   required 
                   maxlength="6"
                   placeholder="Verification Code" 
                   autocomplete="off"
                   autocorrect="off"
                   autocapitalize="characters"
                   spellcheck="false"
                   class="w-full text-xs font-mono font-bold tracking-widest uppercase rounded-xl border border-slate-200 bg-slate-50/50 pl-10 pr-3.5 py-2.5 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500 focus:outline-none transition-all">
          </div>
        </div>

        <script>
        if (typeof window.refreshCaptcha !== 'function') {
          window.refreshCaptcha = function(formId) {
            const icon = document.getElementById('captcha_icon_refresh_' + formId);
            if (icon) icon.classList.add('fa-spin');
            
            const targetUrl = '<?php echo base_url ?>classes/Captcha.php?action=refresh&form=' + encodeURIComponent(formId) + '&t=' + Date.now();
            fetch(targetUrl)
              .then(res => res.json())
              .then(data => {
                if (data.status === 'success' && data.svg) {
                  const svgBox = document.getElementById('captcha_svg_' + formId);
                  if (svgBox) {
                    svgBox.innerHTML = data.svg;
                  }
                  const inp = document.getElementById('captcha_input_' + formId);
                  if (inp) {
                    inp.value = '';
                    inp.focus();
                  }
                }
              })
              .catch(err => {
                console.error('Failed to refresh CAPTCHA:', err);
              })
              .finally(() => {
                if (icon) setTimeout(() => icon.classList.remove('fa-spin'), 300);
              });
          };
        }

        if (typeof window.playCaptchaAudio !== 'function') {
          window.playCaptchaAudio = function(formId) {
            const icon = document.getElementById('captcha_icon_audio_' + formId);
            if (icon) icon.className = 'fa fa-spinner fa-spin text-xs text-brand-600';

            const targetUrl = '<?php echo base_url ?>classes/Captcha.php?action=spell&form=' + encodeURIComponent(formId) + '&t=' + Date.now();
            fetch(targetUrl)
              .then(res => res.json())
              .then(data => {
                if (data.status === 'success' && data.spell) {
                  if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                    const utter = new SpeechSynthesisUtterance("Verification code is: " + data.spell);
                    utter.rate = 0.82;
                    utter.pitch = 1.0;
                    utter.onend = () => {
                      if (icon) icon.className = 'fa fa-volume-high text-xs';
                    };
                    utter.onerror = () => {
                      if (icon) icon.className = 'fa fa-volume-high text-xs';
                    };
                    window.speechSynthesis.speak(utter);
                  } else {
                    alert("Audio playback: " + data.spell);
                    if (icon) icon.className = 'fa fa-volume-high text-xs';
                  }
                } else {
                  if (icon) icon.className = 'fa fa-volume-high text-xs';
                }
              })
              .catch(err => {
                console.error('Audio request error:', err);
                if (icon) icon.className = 'fa fa-volume-high text-xs';
              });
          };
        }
        </script>
        <?php
        return ob_get_clean();
    }

    /**
     * Verify the user's captcha response.
     */
    public static function verify($form_id = 'login', &$error_msg = null) {
        if (!self::isEnabled($form_id)) {
            return true;
        }

        if (self::isRecaptcha()) {
            $recaptcha_response = trim($_POST['g-recaptcha-response'] ?? '');
            if (empty($recaptcha_response)) {
                $error_msg = "Please verify the 'I am not a robot' reCAPTCHA.";
                return false;
            }

            $secret = self::getSecretKey();
            $remote_ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $verify_url = "https://www.google.com/recaptcha/api/siteverify";
            $post_data = http_build_query([
                'secret' => $secret,
                'response' => $recaptcha_response,
                'remoteip' => $remote_ip
            ]);

            $result = false;
            if (function_exists('curl_init')) {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $verify_url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                $result = curl_exec($ch);
                curl_close($ch);
            }

            if (!$result) {
                $opts = [
                    'http' => [
                        'method' => 'POST',
                        'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                        'content' => $post_data,
                        'timeout' => 6
                    ]
                ];
                $result = @file_get_contents($verify_url, false, stream_context_create($opts));
            }

            if ($result) {
                $resp = json_decode($result, true);
                if (!empty($resp['success'])) {
                    return true;
                }
            }

            $error_msg = "Google reCAPTCHA verification failed. Please try again.";
            return false;
        }

        // Built-in Visual Captcha Verification
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user_code = strtoupper(trim($_POST['captcha_code'] ?? ''));
        $expected_code = strtoupper(trim($_SESSION['captcha_' . $form_id] ?? ''));

        // Clear session code to prevent reuse
        unset($_SESSION['captcha_' . $form_id]);

        if (empty($user_code) || empty($expected_code) || $user_code !== $expected_code) {
            $error_msg = "Security verification code is incorrect. Please enter the new code shown.";
            return false;
        }

        return true;
    }

    /**
     * Handle AJAX requests for refreshing or spelling out the CAPTCHA.
     */
    public static function handleAjax() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $action = trim($_GET['action'] ?? '');
        $form_id = trim($_GET['form'] ?? 'login');

        header('Content-Type: application/json; charset=utf-8');

        if ($action === 'refresh') {
            $code = self::generateCode($form_id);
            $svg = self::generateSVG($code);
            echo json_encode([
                'status' => 'success',
                'svg' => $svg
            ]);
            exit;
        }

        if ($action === 'spell') {
            $code = $_SESSION['captcha_' . $form_id] ?? '';
            if (empty($code)) {
                $code = self::generateCode($form_id);
            }
            $spell = self::getPhoneticSpell($code);
            echo json_encode([
                'status' => 'success',
                'spell' => $spell
            ]);
            exit;
        }

        echo json_encode([
            'status' => 'error',
            'msg' => 'Invalid action'
        ]);
        exit;
    }
}

// Direct AJAX invoke handler
if (isset($_GET['action']) && in_array($_GET['action'], ['refresh', 'spell'])) {
    Captcha::handleAjax();
}
