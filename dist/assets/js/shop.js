(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.shop-toolbar');
    if (!form) return;
    let timer;
    function debounceSubmit() {
      window.clearTimeout(timer);
      timer = window.setTimeout(() => form.requestSubmit(), 350);
    }
    form.querySelector('input[name=q]').addEventListener('input', debounceSubmit);
    form.querySelectorAll('select').forEach((field) => field.addEventListener('change', () => form.requestSubmit()));
  });
})();
