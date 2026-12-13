(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const quantity = document.querySelector('#product-quantity');
    if (quantity) quantity.addEventListener('change', function () {
      const min = Number(quantity.min) || 1;
      const max = Number(quantity.max) || 20;
      quantity.value = String(Math.max(min, Math.min(max, Number(quantity.value) || min)));
    });
    const imageStage = document.querySelector('.product-main-image');
    const zoomButton = document.querySelector('#product-image-zoom');
    if (imageStage && zoomButton) {
      imageStage.addEventListener('pointermove', function (event) {
        if (event.pointerType === 'touch') return;
        const bounds = imageStage.getBoundingClientRect();
        const x = Math.max(0, Math.min(100, ((event.clientX - bounds.left) / bounds.width) * 100));
        const y = Math.max(0, Math.min(100, ((event.clientY - bounds.top) / bounds.height) * 100));
        imageStage.style.setProperty('--zoom-origin', x + '% ' + y + '%');
      });
      imageStage.addEventListener('pointerleave', function () {
        if (!imageStage.classList.contains('is-zoomed')) {
          imageStage.style.setProperty('--zoom-origin', 'center');
        }
      });
      zoomButton.addEventListener('click', function () {
        const zoomed = imageStage.classList.toggle('is-zoomed');
        zoomButton.setAttribute('aria-pressed', String(zoomed));
        zoomButton.setAttribute('aria-label', (zoomed ? 'Zoom out' : 'Zoom') + ' product image');
      });
    }
    document.addEventListener('click', function (event) {
      const imageThumb = event.target.closest('[data-gallery-image]');
      const videoThumb = event.target.closest('[data-gallery-video]');
      const thumbnail = imageThumb || videoThumb;
      if (!thumbnail) return;
      const mainImage = document.querySelector('#product-gallery-main');
      const mainVideo = document.querySelector('#product-gallery-video');
      if (imageThumb) {
        if (mainVideo) {
          mainVideo.pause();
          mainVideo.hidden = true;
        }
        if (zoomButton) zoomButton.hidden = false;
        if (mainImage) mainImage.src = imageThumb.dataset.galleryImage;
        if (imageStage && zoomButton) {
          imageStage.classList.remove('is-zoomed');
          imageStage.style.setProperty('--zoom-origin', 'center');
          zoomButton.setAttribute('aria-pressed', 'false');
          zoomButton.setAttribute('aria-label', 'Zoom product image');
        }
      } else if (videoThumb && mainVideo) {
        if (imageStage && zoomButton) {
          imageStage.classList.remove('is-zoomed');
          zoomButton.hidden = true;
        }
        mainVideo.hidden = false;
        if (mainVideo.getAttribute('src') !== videoThumb.dataset.galleryVideo) {
          mainVideo.src = videoThumb.dataset.galleryVideo;
        }
        mainVideo.play().catch(function () {});
      }
      document.querySelectorAll('.product-thumbnail').forEach((button) => {
        const selected = button === thumbnail;
        button.classList.toggle('is-selected', selected);
        button.setAttribute('aria-pressed', String(selected));
      });
    });
    document.querySelectorAll('input[name="product_variant"]').forEach((variantInput) => variantInput.addEventListener('change', function () {
      if (!variantInput.checked) return;
      const price = Number(variantInput.dataset.price);
      const stock = Number(variantInput.dataset.stock);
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
        button.dataset.variantId = variantInput.value;
        button.dataset.variantName = variantInput.dataset.name;
        button.dataset.price = String(price);
        button.dataset.stock = String(stock);
        button.disabled = stock < 1;
        button.textContent = stock > 0 ? 'Add to bag' : 'Sold out';
      }
    }));
  });
})();
