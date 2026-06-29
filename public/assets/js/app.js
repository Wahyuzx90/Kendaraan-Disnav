document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-import-backup]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm('Impor backup akan mengganti data aktif di database. Lanjutkan?')) event.preventDefault();
    });
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-auto-total]').forEach((field) => {
    field.addEventListener('input', () => {
      const form = field.closest('form');
      if (!form) return;
      let total = 0;
      form.querySelectorAll('[data-price]').forEach((input) => total += Number(input.value || 0));
      const target = form.querySelector('[name="total_cost"]');
      if (target) target.value = total;
    });
  });

  const bell = document.querySelector('[data-toggle-notifications]');
  const dropdown = document.getElementById('notifications-dropdown-menu');
  if (bell && dropdown) {
    bell.addEventListener('click', (event) => {
      event.stopPropagation();
      dropdown.classList.toggle('hidden');
    });
    document.addEventListener('click', (event) => {
      if (!dropdown.contains(event.target) && event.target !== bell) dropdown.classList.add('hidden');
    });
  }


  const updateFormFocusMode = () => {
    const hasOpenFormDrawer = Boolean(document.querySelector('.modal-layer.align-right:not(.hidden)'));
    document.body.classList.toggle('form-modal-open', hasOpenFormDrawer);
  };

  document.querySelectorAll('[data-open-modal]').forEach((button) => {
    button.addEventListener('click', () => {
      const target = document.querySelector(button.getAttribute('data-open-modal'));
      if (target) {
        target.classList.remove('hidden');
        updateFormFocusMode();
      }
    });
  });
  document.querySelectorAll('[data-close-modal]').forEach((button) => {
    button.addEventListener('click', () => {
      const target = button.closest('.modal-layer');
      if (target) {
        target.classList.add('hidden');
        updateFormFocusMode();
      }
    });
  });
  document.querySelectorAll('.modal-layer[data-click-away]').forEach((layer) => {
    layer.addEventListener('click', (event) => {
      if (event.target === layer) {
        layer.classList.add('hidden');
        updateFormFocusMode();
      }
    });
  });
  updateFormFocusMode();

  const applyClientFilters = (scope) => {
    const query = (scope.querySelector('[data-card-search]')?.value || '').toLowerCase();
    const category = scope.querySelector('[data-filter-category]')?.value || 'Semua';
    const status = scope.querySelector('[data-filter-status]')?.value || 'Semua';
    const type = scope.querySelector('[data-filter-type]')?.value || 'Semua';
    const year = scope.querySelector('[data-filter-year]')?.value || 'Semua';
    scope.querySelectorAll('[data-card-item]').forEach((card) => {
      const text = (card.getAttribute('data-card-text') || '').toLowerCase();
      const cardCategory = card.getAttribute('data-card-category') || '';
      const cardStatus = card.getAttribute('data-card-status') || '';
      const cardType = card.getAttribute('data-card-type') || '';
      const cardYear = card.getAttribute('data-card-year') || '';
      const visible = (!query || text.includes(query))
        && (category === 'Semua' || category === cardCategory)
        && (status === 'Semua' || status === cardStatus)
        && (type === 'Semua' || type === cardType)
        && (year === 'Semua' || year === cardYear);
      card.style.display = visible ? '' : 'none';
    });
  };
  document.querySelectorAll('[data-client-filter-scope]').forEach((scope) => {
    scope.querySelectorAll('[data-card-search],[data-filter-category],[data-filter-status],[data-filter-type],[data-filter-year]').forEach((el) => {
      el.addEventListener('input', () => applyClientFilters(scope));
      el.addEventListener('change', () => applyClientFilters(scope));
    });
  });
});

/* Revisi robust mode form fokus */
(function(){
  const refreshFocusMode = () => {
    const openDrawer = document.querySelector('.modal-layer.align-right:not(.hidden)');
    document.body.classList.toggle('form-modal-open', Boolean(openDrawer));
  };
  document.addEventListener('click', function(event){
    const opener = event.target.closest('[data-open-modal]');
    if (opener) setTimeout(refreshFocusMode, 0);
    if (event.target.closest('[data-close-modal]')) setTimeout(refreshFocusMode, 0);
    if (event.target.classList && event.target.classList.contains('modal-layer')) setTimeout(refreshFocusMode, 0);
  });
  document.addEventListener('DOMContentLoaded', () => {
    refreshFocusMode();
    const observer = new MutationObserver(refreshFocusMode);
    document.querySelectorAll('.modal-layer.align-right').forEach(el => observer.observe(el, {attributes:true, attributeFilter:['class']}));
  });
})();
