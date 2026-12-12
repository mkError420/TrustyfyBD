(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const quantity = document.querySelector('#product-quantity');
    if (quantity) quantity.addEventListener('change', function () {
      const min = Number(quantity.min) || 1;
      const max = Number(quantity.max) || 20;
      quantity.value = String(Math.max(min, Math.min(max, Number(quantity.value) || min)));
    });
  });
})();
