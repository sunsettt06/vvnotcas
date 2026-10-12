/**
 * Reusable Minimalist Data Table Pagination & Search Component
 * Supports: Live Search, Entries per page (10, 50, 100, 1000), Pagination with Page Numbers
 */
function makeDataTable(tableElementOrId, customOptions = {}) {
  const table = typeof tableElementOrId === 'string' ? document.getElementById(tableElementOrId) : tableElementOrId;
  if (!table) return;
  if (table.dataset.dtInitialized === 'true') return;

  const tbody = table.querySelector('tbody');
  if (!tbody) return;

  // Filter out any initial "empty" or placeholder row with colspan
  const originalRows = Array.from(tbody.querySelectorAll('tr')).filter(tr => {
    return !tr.classList.contains('no-datatable-skip') && !tr.querySelector('td[colspan]');
  });
  if (originalRows.length === 0) return;

  table.dataset.dtInitialized = 'true';

  const options = Object.assign({
    defaultPageSize: 10,
    pageSizes: [10, 50, 100, 1000],
    placeholder: 'Search records...'
  }, customOptions);

  let currentPage = 1;
  let pageSize = options.defaultPageSize;
  let searchTerm = '';
  let filteredRows = [...originalRows];
  let noMatchRow = null;

  // Create Controls Wrapper (Top Bar)
  const topControls = document.createElement('div');
  topControls.className = 'p-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3';
  topControls.innerHTML = `
    <div class="flex items-center gap-2 text-xs text-slate-600">
      <span class="font-medium">Show</span>
      <select class="dt-page-size text-xs font-semibold rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-brand-500 shadow-sm cursor-pointer">
        ${options.pageSizes.map(size => `<option value="${size}" ${size === pageSize ? 'selected' : ''}>${size}</option>`).join('')}
      </select>
      <span class="font-medium">entries</span>
    </div>
    <div class="relative w-full sm:w-64">
      <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
        <i class="fa fa-search"></i>
      </span>
      <input type="text" placeholder="${options.placeholder}" 
             class="dt-search-input w-full text-xs rounded-xl border border-slate-200 bg-white pl-9 pr-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all shadow-sm">
    </div>
  `;

  // Create Bottom Pagination Bar
  const bottomControls = document.createElement('div');
  bottomControls.className = 'p-4 border-t border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-600';
  bottomControls.innerHTML = `
    <div class="dt-info font-medium text-slate-500"></div>
    <div class="dt-pagination flex items-center gap-1.5 self-center sm:self-auto flex-wrap"></div>
  `;

  // Insert before and after table wrapper cleanly outside the horizontal scroll box if present
  const overflowWrapper = table.closest('.overflow-x-auto');
  if (overflowWrapper && overflowWrapper.parentElement) {
    overflowWrapper.parentElement.insertBefore(topControls, overflowWrapper);
    overflowWrapper.after(bottomControls);
  } else if (table.parentElement) {
    table.parentElement.insertBefore(topControls, table);
    table.after(bottomControls);
  }

  const searchInput = topControls.querySelector('.dt-search-input');
  const sizeSelect = topControls.querySelector('.dt-page-size');
  const infoEl = bottomControls.querySelector('.dt-info');
  const paginationEl = bottomControls.querySelector('.dt-pagination');

  function filterData() {
    const term = searchTerm.toLowerCase().trim();
    if (!term) {
      filteredRows = [...originalRows];
    } else {
      filteredRows = originalRows.filter(row => {
        return row.textContent.toLowerCase().includes(term);
      });
    }
    currentPage = 1;
    render();
  }

  function render() {
    const total = filteredRows.length;
    const totalPages = Math.max(1, Math.ceil(total / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;

    const startIdx = (currentPage - 1) * pageSize;
    const endIdx = startIdx + pageSize;

    // Hide all original rows
    originalRows.forEach(row => {
      row.style.display = 'none';
    });

    if (total === 0) {
      if (!noMatchRow) {
        noMatchRow = document.createElement('tr');
        noMatchRow.className = 'dt-no-match';
        const colCount = table.querySelectorAll('thead th').length || 6;
        noMatchRow.innerHTML = `
          <td colspan="${colCount}" class="py-12 text-center text-slate-400 font-medium">
            <div class="flex flex-col items-center justify-center gap-2">
              <i class="fa fa-search text-slate-300 text-2xl mb-1"></i>
              <span>No matching records found${searchTerm ? ' for "<span class="text-slate-600 font-semibold">' + searchTerm + '</span>"' : ''}</span>
            </div>
          </td>
        `;
      }
      tbody.appendChild(noMatchRow);
    } else {
      if (noMatchRow && noMatchRow.parentElement) {
        noMatchRow.remove();
      }
      const pageRows = filteredRows.slice(startIdx, endIdx);
      pageRows.forEach(row => {
        row.style.display = '';
      });
    }

    // Update info text
    const displayStart = total > 0 ? startIdx + 1 : 0;
    const displayEnd = Math.min(endIdx, total);
    let infoText = `Showing <strong class="text-slate-800">${displayStart}</strong> to <strong class="text-slate-800">${displayEnd}</strong> of <strong class="text-slate-800">${total}</strong> entries`;
    if (total < originalRows.length) {
      infoText += ` (filtered from ${originalRows.length} total entries)`;
    }
    infoEl.innerHTML = infoText;

    // Render Pagination Buttons
    let pagHtml = '';
    
    // Prev Button
    pagHtml += `
      <button type="button" class="dt-prev-btn px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold ${currentPage === 1 || total === 0 ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400' : 'bg-white hover:bg-slate-50 text-slate-700 shadow-sm cursor-pointer transition-colors'}">
        <i class="fa fa-chevron-left text-[10px]"></i>
      </button>
    `;

    // Numeric Pages with ellipsis logic
    const delta = 2;
    const left = currentPage - delta;
    const right = currentPage + delta + 1;
    let range = [];
    let l;

    for (let i = 1; i <= totalPages; i++) {
      if (i === 1 || i === totalPages || (i >= left && i < right)) {
        range.push(i);
      }
    }

    range.forEach(i => {
      if (l) {
        if (i - l === 2) {
          range.push(l + 1);
        } else if (i - l !== 1) {
          pagHtml += `<span class="px-1 text-slate-400 select-none">...</span>`;
        }
      }
      pagHtml += `
        <button type="button" data-page="${i}" class="dt-page-btn min-w-[32px] h-8 px-2 rounded-lg text-xs font-bold transition-all ${i === currentPage ? 'bg-brand-700 text-white shadow-sm ring-1 ring-brand-600' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 cursor-pointer'}">
          ${i}
        </button>
      `;
      l = i;
    });

    // Next Button
    pagHtml += `
      <button type="button" class="dt-next-btn px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold ${currentPage === totalPages || total === 0 ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400' : 'bg-white hover:bg-slate-50 text-slate-700 shadow-sm cursor-pointer transition-colors'}">
        <i class="fa fa-chevron-right text-[10px]"></i>
      </button>
    `;

    paginationEl.innerHTML = pagHtml;

    // Attach pagination events
    const prevBtn = paginationEl.querySelector('.dt-prev-btn');
    const nextBtn = paginationEl.querySelector('.dt-next-btn');

    if (prevBtn && currentPage > 1 && total > 0) {
      prevBtn.addEventListener('click', () => {
        currentPage--;
        render();
      });
    }

    if (nextBtn && currentPage < totalPages && total > 0) {
      nextBtn.addEventListener('click', () => {
        currentPage++;
        render();
      });
    }

    paginationEl.querySelectorAll('.dt-page-btn').forEach(btn => {
      btn.addEventListener('click', function() {
        const p = parseInt(this.getAttribute('data-page'));
        if (p && p !== currentPage) {
          currentPage = p;
          render();
        }
      });
    });
  }

  // Events
  searchInput.addEventListener('input', function() {
    searchTerm = this.value;
    filterData();
  });

  sizeSelect.addEventListener('change', function() {
    pageSize = parseInt(this.value);
    currentPage = 1;
    render();
  });

  render();
}

// Auto initialize on elements with class .datatable
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('table.datatable').forEach(table => {
    makeDataTable(table);
  });
});
