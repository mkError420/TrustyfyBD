(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const quantity = document.querySelector('#product-quantity');
    if (quantity) quantity.addEventListener('change', function () {
      const min = Number(quantity.min) || 1;
      const max = Number(quantity.max) || 20;
      quantity.value = String(Math.max(min, Math.min(max, Number(quantity.value) || min)));
    });
    document.addEventListener('click', function (event) {
      const thumbnail = event.target.closest('[data-gallery-image]');
      if (!thumbnail) return;
      const mainImage = document.querySelector('#product-gallery-main');
      if (mainImage) mainImage.src = thumbnail.dataset.galleryImage;
      document.querySelectorAll('.product-thumbnail').forEach((button) => {
        const selected = button === thumbnail;
        button.classList.toggle('is-selected', selected);
        button.setAttribute('aria-pressed', String(selected));
      });
    });
    const variantSelect = document.querySelector('#product-variant');
    if (variantSelect) variantSelect.addEventListener('change', function () {
      const option = variantSelect.selectedOptions[0];
      const price = Number(option.dataset.price);
      const stock = Number(option.dataset.stock);
      const button = document.querySelector('.add-to-cart[data-id]');
      const priceNode = document.querySelector('#product-price');
      const stockNode = document.querySelector('#product-stock');
      const saveBadge = document.querySelector('.save-badge');
      if (priceNode) priceNode.textContent = '৳' + price.toLocaleString();
      if (saveBadge && priceNode) {
        const compareAt = Number(priceNode.dataset.compareAt);
        saveBadge.hidden = compareAt <= price;
        if (compareAt > price) saveBadge.textContent = 'Save ৳' + (compareAt - price).toLocaleString();
      }
      if (stockNode) {
        stockNode.className = stock > 0 ? 'stock-available' : 'stock-empty';
        stockNode.textContent = stock > 0 ? '✓ In stock (' + stock + ' available) — ready to ship' : 'Currently out of stock';
      }
      if (quantity) {
        quantity.max = String(Math.max(1, Math.min(20, stock)));
        quantity.value = String(Math.min(Number(quantity.value) || 1, Number(quantity.max)));
      }
      if (button) {
        button.dataset.variantId = option.value;
        button.dataset.variantName = option.dataset.name;
        button.dataset.price = String(price);
        button.dataset.stock = String(stock);
        button.disabled = stock < 1;
        button.textContent = stock > 0 ? 'Add to bag' : 'Sold out';
      }
    });
  });
})();
