/**
 * Virtual Vault Nexus (VVNOTCAS)
 * Unified Interactive Confirmation Modal System
 * 
 * Provides accessible, beautifully animated confirmation dialogs
 * replacing raw browser confirm() dialogs across administrative,
 * facilitator, and public repository interfaces.
 */

(function () {
  'use strict';

  let activeModalPromise = null;

  function createModalDOM() {
    if (document.getElementById('appConfirmModal')) return;

    const modalHTML = `
      <div id="appConfirmModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm transition-opacity duration-200 opacity-0 pointer-events-none" aria-hidden="true" role="dialog" aria-modal="true">
        <div id="appConfirmModalBox" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 transform scale-95 transition-transform duration-200 relative overflow-hidden">
          
          <!-- Close (X) button -->
          <button type="button" id="appConfirmModalCloseBtn" class="absolute top-5 right-5 w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors">
            <i class="fa fa-times text-xs"></i>
          </button>

          <div class="flex items-start gap-4">
            <!-- Icon Avatar -->
            <div id="appConfirmModalIconWrapper" class="w-12 h-12 rounded-2xl flex-shrink-0 flex items-center justify-center text-lg">
              <i id="appConfirmModalIcon" class="fa fa-question"></i>
            </div>

            <!-- Content Area -->
            <div class="flex-grow pt-0.5 min-w-0 pr-6">
              <h3 id="appConfirmModalTitle" class="text-base sm:text-lg font-bold text-slate-900 tracking-tight leading-snug">
                Confirm Action
              </h3>
              <div id="appConfirmModalMessage" class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed break-words space-y-2">
              </div>
            </div>
          </div>

          <!-- Optional Highlight / Callout box -->
          <div id="appConfirmModalCallout" class="hidden mt-4 p-3 rounded-2xl text-xs border leading-relaxed break-words"></div>

          <!-- Buttons -->
          <div class="flex items-center justify-end gap-2.5 mt-6 pt-4 border-t border-slate-100">
            <button type="button" id="appConfirmModalCancelBtn" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition-all">
              Cancel
            </button>
            <button type="button" id="appConfirmModalConfirmBtn" class="px-5 py-2.5 rounded-xl text-white text-xs font-bold uppercase tracking-wider shadow-md transition-all inline-flex items-center gap-2">
              <span id="appConfirmModalConfirmBtnText">Confirm</span>
            </button>
          </div>

        </div>
      </div>
    `;

    const placeholder = document.createElement('div');
    placeholder.innerHTML = modalHTML.trim();
    document.body.appendChild(placeholder.firstChild);

    // Event listeners for close / cancel
    const modal = document.getElementById('appConfirmModal');
    const closeBtn = document.getElementById('appConfirmModalCloseBtn');
    const cancelBtn = document.getElementById('appConfirmModalCancelBtn');
    const confirmBtn = document.getElementById('appConfirmModalConfirmBtn');

    function handleCancel() {
      if (activeModalPromise) {
        const { resolve, onCancel } = activeModalPromise;
        closeModal();
        if (typeof onCancel === 'function') onCancel();
        resolve(false);
      }
    }

    function handleConfirm() {
      if (activeModalPromise) {
        const { resolve, onConfirm } = activeModalPromise;
        closeModal();
        if (typeof onConfirm === 'function') onConfirm();
        resolve(true);
      }
    }

    closeBtn.addEventListener('click', handleCancel);
    cancelBtn.addEventListener('click', handleCancel);
    confirmBtn.addEventListener('click', handleConfirm);

    // Close on backdrop click (click outside modal box)
    modal.addEventListener('click', function (e) {
      if (e.target === modal) {
        handleCancel();
      }
    });

    // Keyboard controls (Escape to cancel, Enter to confirm)
    document.addEventListener('keydown', function (e) {
      if (!modal.classList.contains('pointer-events-none')) {
        if (e.key === 'Escape') {
          e.preventDefault();
          handleCancel();
        } else if (e.key === 'Enter' && !['TEXTAREA'].includes(document.activeElement.tagName)) {
          // If focus is not specifically on cancel, confirm
          if (document.activeElement === cancelBtn || document.activeElement === closeBtn) return;
          e.preventDefault();
          handleConfirm();
        }
      }
    });
  }

  function closeModal() {
    const modal = document.getElementById('appConfirmModal');
    const modalBox = document.getElementById('appConfirmModalBox');
    if (!modal || !modalBox) return;

    modal.classList.add('opacity-0', 'pointer-events-none');
    modalBox.classList.add('scale-95');
    activeModalPromise = null;
  }

  /**
   * Main confirmation modal invocation
   * @param {Object} options Configuration options
   * @returns {Promise<boolean>}
   */
  window.confirm_modal = function (options = {}) {
    createModalDOM();

    const modal = document.getElementById('appConfirmModal');
    const modalBox = document.getElementById('appConfirmModalBox');
    const iconWrapper = document.getElementById('appConfirmModalIconWrapper');
    const icon = document.getElementById('appConfirmModalIcon');
    const titleEl = document.getElementById('appConfirmModalTitle');
    const msgEl = document.getElementById('appConfirmModalMessage');
    const calloutEl = document.getElementById('appConfirmModalCallout');
    const cancelBtn = document.getElementById('appConfirmModalCancelBtn');
    const confirmBtn = document.getElementById('appConfirmModalConfirmBtn');
    const confirmBtnText = document.getElementById('appConfirmModalConfirmBtnText');

    const type = (options.type || 'primary').toLowerCase();
    const title = options.title || (
      type === 'danger' || type === 'delete' ? 'Confirm Deletion' :
      type === 'warning' || type === 'trash' ? 'Warning / Action Required' :
      type === 'success' || type === 'restore' || type === 'verify' ? 'Confirm Action' :
      'Confirm Operation'
    );

    // Styling config based on type
    const themeConfigs = {
      danger: {
        wrapper: 'bg-rose-100 text-rose-600',
        icon: options.icon || 'fa-trash-can',
        btn: 'bg-rose-600 hover:bg-rose-700 text-white shadow-rose-200'
      },
      delete: {
        wrapper: 'bg-rose-100 text-rose-600',
        icon: options.icon || 'fa-trash-can',
        btn: 'bg-rose-600 hover:bg-rose-700 text-white shadow-rose-200'
      },
      warning: {
        wrapper: 'bg-amber-100 text-amber-700',
        icon: options.icon || 'fa-triangle-exclamation',
        btn: 'bg-amber-600 hover:bg-amber-700 text-white shadow-amber-200'
      },
      trash: {
        wrapper: 'bg-amber-100 text-amber-700',
        icon: options.icon || 'fa-box-archive',
        btn: 'bg-amber-600 hover:bg-amber-700 text-white shadow-amber-200'
      },
      success: {
        wrapper: 'bg-emerald-100 text-emerald-700',
        icon: options.icon || 'fa-circle-check',
        btn: 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-emerald-200'
      },
      restore: {
        wrapper: 'bg-emerald-100 text-emerald-700',
        icon: options.icon || 'fa-rotate-left',
        btn: 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-emerald-200'
      },
      verify: {
        wrapper: 'bg-emerald-100 text-emerald-700',
        icon: options.icon || 'fa-user-check',
        btn: 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-emerald-200'
      },
      info: {
        wrapper: 'bg-sky-100 text-sky-700',
        icon: options.icon || 'fa-circle-info',
        btn: 'bg-sky-700 hover:bg-sky-800 text-white shadow-sky-200'
      },
      primary: {
        wrapper: 'bg-brand-100 text-brand-700',
        icon: options.icon || 'fa-floppy-disk',
        btn: 'bg-slate-900 hover:bg-slate-800 text-white shadow-slate-200'
      },
      update: {
        wrapper: 'bg-brand-100 text-brand-700',
        icon: options.icon || 'fa-floppy-disk',
        btn: 'bg-slate-900 hover:bg-slate-800 text-white shadow-slate-200'
      }
    };

    const currentTheme = themeConfigs[type] || themeConfigs.primary;

    // Apply icon wrapper classes
    iconWrapper.className = `w-12 h-12 rounded-2xl flex-shrink-0 flex items-center justify-center text-lg ${currentTheme.wrapper}`;
    icon.className = `fa ${currentTheme.icon}`;

    // Titles and Buttons text
    titleEl.textContent = title;
    confirmBtnText.textContent = options.confirmText || (
      type === 'danger' || type === 'delete' ? 'Yes, Delete' :
      type === 'trash' ? 'Move to Trash' :
      type === 'restore' ? 'Yes, Restore' :
      type === 'verify' ? 'Yes, Verify' :
      type === 'update' ? 'Save Changes' :
      'Confirm'
    );
    cancelBtn.textContent = options.cancelText || 'Cancel';

    // Apply button styling
    confirmBtn.className = `px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider shadow-md transition-all inline-flex items-center gap-2 ${currentTheme.btn}`;

    // Format message
    const rawMsg = options.message || 'Are you sure you want to proceed with this action?';
    if (typeof rawMsg === 'string') {
      const parts = rawMsg.split(/\n\s*\n/);
      msgEl.innerHTML = parts.map(p => {
        const line = p.trim().replace(/\n/g, '<br>');
        return `<p>${line}</p>`;
      }).join('');
    } else {
      msgEl.innerHTML = rawMsg;
    }

    // Callout box if subtext or warning provided
    if (options.callout || options.subtext) {
      calloutEl.classList.remove('hidden');
      if (type === 'danger' || type === 'delete') {
        calloutEl.className = 'mt-3 p-3 rounded-2xl text-xs bg-rose-50 border border-rose-100 text-rose-800 leading-relaxed';
      } else if (type === 'warning' || type === 'trash') {
        calloutEl.className = 'mt-3 p-3 rounded-2xl text-xs bg-amber-50 border border-amber-100 text-amber-900 leading-relaxed';
      } else {
        calloutEl.className = 'mt-3 p-3 rounded-2xl text-xs bg-slate-50 border border-slate-200 text-slate-700 leading-relaxed';
      }
      calloutEl.innerHTML = options.callout || options.subtext;
    } else {
      calloutEl.classList.add('hidden');
      calloutEl.innerHTML = '';
    }

    // Display modal
    modal.classList.remove('pointer-events-none');
    setTimeout(() => {
      modal.classList.remove('opacity-0');
      modalBox.classList.remove('scale-95');
      confirmBtn.focus();
    }, 10);

    return new Promise((resolve) => {
      activeModalPromise = {
        resolve,
        onConfirm: options.onConfirm,
        onCancel: options.onCancel
      };
    });
  };

  // Automatic binding for forms decorated with data-confirm
  document.addEventListener('DOMContentLoaded', () => {
    document.body.addEventListener('submit', function (e) {
      const form = e.target;
      if (!form || !form.hasAttribute('data-confirm')) return;

      if (form.getAttribute('data-confirmed') === 'true') {
        form.removeAttribute('data-confirmed');
        return;
      }

      e.preventDefault();
      const message = form.getAttribute('data-confirm');
      const title = form.getAttribute('data-confirm-title') || 'Confirm Submission';
      const type = form.getAttribute('data-confirm-type') || 'primary';
      const confirmText = form.getAttribute('data-confirm-btn') || 'Proceed';

      window.confirm_modal({
        title,
        message,
        type,
        confirmText,
        onConfirm: () => {
          form.setAttribute('data-confirmed', 'true');
          if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
          } else {
            form.submit();
          }
        }
      });
    }, true);
  });

  // Global redesigned toast notification
  window.alert_toast = function(msg = '', bg = 'success', duration = 4000) {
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
  };

})();
