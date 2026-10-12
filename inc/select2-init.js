/**
 * Virtual Vault Nexus - Global Searchable Dropdown (Select2) Initializer
 * Automatically applies searchable Select2 to all relevant dropdowns.
 */

(function($) {
  'use strict';

  if (!$) {
    console.warn('Select2 initialization: jQuery not found.');
    return;
  }

  window.initSelect2 = function(container) {
    if (!$.fn.select2) {
      console.warn('Select2 plugin not loaded.');
      return;
    }

    const $root = container ? $(container) : $(document);

    $root.find('select:not(.no-select2):not([data-no-select2])').each(function() {
      const $select = $(this);

      // If already initialized, skip
      if ($select.hasClass('select2-hidden-accessible')) {
        return;
      }

      // Check if inside a modal or fixed overlay
      const $modalParent = $select.closest('[id$="Modal"], [id$="modal"], .modal');
      const dropdownParent = $modalParent.length ? $modalParent : $(document.body);

      // Placeholder detection
      const placeholder = $select.attr('placeholder') || 
                          $select.data('placeholder') || 
                          $select.find('option[value=""]').first().text() || 
                          'Search option...';

      const hasEmptyOption = $select.find('option[value=""]').length > 0;

      $select.select2({
        width: '100%',
        dropdownParent: dropdownParent,
        placeholder: placeholder,
        allowClear: hasEmptyOption,
        minimumResultsForSearch: 0 // Always show the search input in the dropdown
      });

      // Forward Select2 select/clear events to native 'change' so inline onchange handlers work
      $select.on('select2:select select2:clear', function(e) {
        this.dispatchEvent(new Event('change', { bubbles: true }));
      });

      // Handle HTML5 validation: open select2 when native required validation fails
      $select.on('invalid', function() {
        if ($(this).data('select2')) {
          $(this).select2('open');
        }
      });
    });
  };

  /**
   * Helper to set value and refresh Select2 display
   */
  window.updateSelect2 = function(selector, value) {
    const $el = $(selector);
    if ($el.length) {
      $el.val(value).trigger('change.select2');
      $el.each(function() {
        this.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }
  };

  // Run on DOM Ready
  $(function() {
    window.initSelect2();

    // Auto-sync Select2 dropdowns when forms are reset
    $(document).on('reset', 'form', function() {
      const form = this;
      setTimeout(() => {
        $(form).find('select.select2-hidden-accessible').each(function() {
          $(this).trigger('change.select2');
        });
      }, 20);
    });
  });

})(window.jQuery);
