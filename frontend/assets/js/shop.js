(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('#shop-filter-form');
    if (!form) return;

    let timer;
    function debounceSubmit() {
      window.clearTimeout(timer);
      timer = window.setTimeout(() => form.requestSubmit(), 350);
    }

    const searchInput = form.querySelector('input[name="q"]');
    if (searchInput) {
      searchInput.addEventListener('input', debounceSubmit);
    }

    form.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach((field) => {
      field.addEventListener('change', () => form.requestSubmit());
    });

    const sortSelect = document.querySelector('#filter-sort');
    const sortHidden = document.querySelector('#sidebar-sort-input');
    if (sortSelect && sortHidden) {
      sortSelect.addEventListener('change', function () {
        sortHidden.value = sortSelect.value;
        form.requestSubmit();
      });
    }

    const minInput = document.querySelector('#filter-min');
    const maxInput = document.querySelector('#filter-max');
    form.querySelectorAll('.preset-chip').forEach((chip) => {
      chip.addEventListener('click', function () {
        if (minInput) minInput.value = chip.dataset.min || '';
        if (maxInput) maxInput.value = chip.dataset.max || '';
        form.requestSubmit();
      });
    });

    const sidebar = document.querySelector('#shop-sidebar');
    const backdrop = document.querySelector('#shop-sidebar-backdrop');
    const toggleBtn = document.querySelector('.sidebar-toggle');
    const closeBtn = document.querySelector('.sidebar-close');

    function setDrawer(open) {
      if (!sidebar) return;
      sidebar.classList.toggle('is-open', open);
      if (backdrop) backdrop.hidden = !open;
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', String(open));
      document.body.style.overflow = open ? 'hidden' : '';
    }

    if (toggleBtn) toggleBtn.addEventListener('click', () => setDrawer(true));
    if (closeBtn) closeBtn.addEventListener('click', () => setDrawer(false));
    if (backdrop) backdrop.addEventListener('click', () => setDrawer(false));
  });
})();
