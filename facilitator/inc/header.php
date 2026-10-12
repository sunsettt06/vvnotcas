<?php
$page_title = $_settings->info('name') ?: 'Virtual Vault Nexus';
$logo_img = validate_image($_settings->info('logo'));
?>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facilitator Workspace | <?php echo htmlspecialchars($page_title) ?></title>
  <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($logo_img) ?>">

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
            },
            maroon: {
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

  <style>
    /* Collapsed sidebar transition */
    #facSidebar {
      transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .sidebar-collapsed {
      width: 5rem !important; /* 80px / w-20 */
    }
    .sidebar-collapsed .sidebar-text,
    .sidebar-collapsed .sidebar-badge {
      display: none !important;
    }
    .sidebar-collapsed .sidebar-icon-container {
      justify-content: center !important;
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    .sidebar-collapsed .sidebar-header-text {
      display: none !important;
    }
    .sidebar-collapsed .sidebar-profile-text {
      display: none !important;
    }
    .sidebar-collapsed .sidebar-group-title {
      display: none !important;
    }
    .sidebar-collapsed .sidebar-profile-full {
      display: none !important;
    }
    .sidebar-collapsed .sidebar-profile-collapsed {
      display: flex !important;
    }
    .sidebar-collapsed .sidebar-dot {
      display: block !important;
    }
    /* Custom scrollbar for sidebar nav */
    .sidebar-nav-scroll {
      scrollbar-width: thin;
      scrollbar-color: rgba(100, 116, 139, 0.4) transparent;
    }
    .sidebar-nav-scroll::-webkit-scrollbar {
      width: 5px;
    }
    .sidebar-nav-scroll::-webkit-scrollbar-track {
      background: transparent;
    }
    .sidebar-nav-scroll::-webkit-scrollbar-thumb {
      background: rgba(100, 116, 139, 0.4);
      border-radius: 9999px;
    }
    .sidebar-nav-scroll::-webkit-scrollbar-thumb:hover {
      background: rgba(148, 163, 184, 0.6);
    }
  </style>

  <script>
    const _base_url_ = "<?php echo base_url ?>";

    function alert_toast(msg = '', bg = 'success', duration = 4000) {
      let container = document.getElementById('appToastContainer');
      if (!container) {
        container = document.createElement('div');
        container.id = 'appToastContainer';
        container.className = 'fixed top-5 right-5 z-[99999] pointer-events-none flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)] sm:w-96';
        document.body.appendChild(container);
      }

      const type = (bg || 'success').toLowerCase();
      const themeMap = {
        success: {
          badgeBg: 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/20',
          icon: 'fa-circle-check',
          title: 'Success',
          titleColor: 'text-emerald-700',
          barColor: 'bg-emerald-500'
        },
        error: {
          badgeBg: 'bg-rose-50 text-rose-600 ring-1 ring-rose-500/20',
          icon: 'fa-circle-xmark',
          title: 'Action Failed',
          titleColor: 'text-rose-700',
          barColor: 'bg-rose-500'
        },
        danger: {
          badgeBg: 'bg-rose-50 text-rose-600 ring-1 ring-rose-500/20',
          icon: 'fa-circle-xmark',
          title: 'Action Failed',
          titleColor: 'text-rose-700',
          barColor: 'bg-rose-500'
        },
        warning: {
          badgeBg: 'bg-amber-50 text-amber-600 ring-1 ring-amber-500/20',
          icon: 'fa-triangle-exclamation',
          title: 'Attention',
          titleColor: 'text-amber-700',
          barColor: 'bg-amber-500'
        },
        info: {
          badgeBg: 'bg-sky-50 text-sky-600 ring-1 ring-sky-500/20',
          icon: 'fa-circle-info',
          title: 'Notification',
          titleColor: 'text-sky-700',
          barColor: 'bg-sky-500'
        }
      };

      const theme = themeMap[type] || themeMap.success;

      const toast = document.createElement('div');
      toast.className = 'pointer-events-auto bg-white/95 backdrop-blur-md rounded-2xl border border-slate-100 shadow-[0_12px_36px_-6px_rgba(0,0,0,0.12),0_4px_16px_-4px_rgba(0,0,0,0.06)] overflow-hidden transition-all duration-300 transform translate-x-8 opacity-0 scale-95 relative group';
      
      toast.innerHTML = `
        <div class="p-3.5 sm:p-4 flex items-start gap-3">
          <div class="w-9 h-9 rounded-xl flex-shrink-0 flex items-center justify-center text-base ${theme.badgeBg}">
            <i class="fa ${theme.icon}"></i>
          </div>
          <div class="flex-grow min-w-0 pt-0.5 pr-2">
            <div class="text-[11px] font-bold uppercase tracking-wider ${theme.titleColor} leading-none mb-1">
              ${theme.title}
            </div>
            <div class="text-xs text-slate-700 font-medium leading-relaxed break-words">
              ${msg}
            </div>
          </div>
          <button type="button" class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center flex-shrink-0 transition-colors">
            <i class="fa fa-times text-[11px]"></i>
          </button>
        </div>
        <div class="h-1 w-full bg-slate-100 overflow-hidden">
          <div class="toast-progress-bar h-full ${theme.barColor} transition-all ease-linear" style="width: 100%; transition-duration: ${duration}ms;"></div>
        </div>
      `;

      container.appendChild(toast);

      const closeBtn = toast.querySelector('button');
      const progressBar = toast.querySelector('.toast-progress-bar');

      let dismissTimer = null;
      let remainingTime = duration;
      let startTime = Date.now();
      let isPaused = false;

      function dismiss() {
        clearTimeout(dismissTimer);
        toast.classList.remove('translate-x-0', 'opacity-100', 'scale-100');
        toast.classList.add('translate-x-8', 'opacity-0', 'scale-95');
        setTimeout(() => {
          toast.remove();
          if (container && container.children.length === 0) {
            container.remove();
          }
        }, 300);
      }

      function startTimer() {
        startTime = Date.now();
        progressBar.style.transitionDuration = remainingTime + 'ms';
        progressBar.style.width = '0%';
        dismissTimer = setTimeout(dismiss, remainingTime);
      }

      function pauseTimer() {
        if (isPaused) return;
        isPaused = true;
        clearTimeout(dismissTimer);
        const elapsed = Date.now() - startTime;
        remainingTime = Math.max(0, remainingTime - elapsed);
        const computedWidth = (remainingTime / duration) * 100;
        progressBar.style.transitionDuration = '0ms';
        progressBar.style.width = computedWidth + '%';
      }

      function resumeTimer() {
        if (!isPaused) return;
        isPaused = false;
        startTimer();
      }

      closeBtn.addEventListener('click', dismiss);
      toast.addEventListener('mouseenter', pauseTimer);
      toast.addEventListener('mouseleave', resumeTimer);

      requestAnimationFrame(() => {
        toast.classList.remove('translate-x-8', 'opacity-0', 'scale-95');
        toast.classList.add('translate-x-0', 'opacity-100', 'scale-100');
        startTimer();
      });
    }
  </script>

  <!-- Reusable Table Search & Pagination Component -->
  <script src="<?php echo base_url ?>inc/data-table.js"></script>

  <!-- jQuery & Select2 (Searchable Dropdowns) -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="<?php echo base_url ?>inc/select2.min.css">
  <link rel="stylesheet" href="<?php echo base_url ?>inc/select2-custom.css">
  <script src="<?php echo base_url ?>inc/select2.min.js"></script>
  <script src="<?php echo base_url ?>inc/select2-init.js"></script>

  <!-- Interactive Confirmation Modal Component -->
  <script src="<?php echo base_url ?>inc/confirm-modal.js"></script>
</head>
