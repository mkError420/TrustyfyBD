(function () {
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.menu-toggle').forEach((button) => {
      button.addEventListener('click', function () {
        const nav = document.querySelector('.main-nav');
        const isOpen = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!isOpen));
        nav.classList.toggle('nav-open', !isOpen);
      });
    });
    document.addEventListener('click', function (event) {
      const button = event.target.closest('.add-to-cart');
      if (!button) return;
      const item = {
        id: button.dataset.id, name: button.dataset.name, price: button.dataset.price,
        image: button.dataset.image, stock: button.dataset.stock,
        variant_id: button.dataset.variantId || null, variant_name: button.dataset.variantName || ''
      };
      const quantityInput = document.querySelector('#product-quantity');
      const quantity = quantityInput ? Math.max(1, Number(quantityInput.value) || 1) : 1;
      if (Number(item.stock) < 1) return;
      TrustifyCart.add(item, quantity);
      const original = button.textContent;
      button.textContent = 'Added to cart ✓';
      window.setTimeout(() => { button.textContent = original; }, 1400);
    });
    const contact = document.querySelector('#contact-form');
    if (contact) contact.addEventListener('submit', async function (event) {
      event.preventDefault();
      const target = document.querySelector('#contact-message');
      const button = contact.querySelector('[type=submit]');
      button.disabled = true;
      target.textContent = '';
      try {
        const payload = Object.fromEntries(new FormData(contact).entries());
        const result = await TrustifyApi.post(window.TRUSTIFY.contactApi, payload);
        target.textContent = result.message;
        target.className = 'form-message success-message';
        contact.reset();
      } catch (error) {
        target.textContent = error.message;
        target.className = 'form-message error-message';
      } finally { button.disabled = false; }
    });
    const track = document.querySelector('#track-form');
    if (track) track.addEventListener('submit', async function (event) {
      event.preventDefault();
      const output = document.querySelector('#track-result');
      const data = new FormData(track);
      output.textContent = 'Looking up your order…';
      output.className = 'track-result is-loading';
      try {
        const url = window.TRUSTIFY.trackApi + '?' + new URLSearchParams(data).toString();
        const result = await TrustifyApi.get(url);
        output.innerHTML = '<div class="order-status"><span>Order ' + escapeHtml(result.order.order_code) + '</span><strong>' + escapeHtml(result.order.status) + '</strong><small>Placed ' + escapeHtml(result.order.created_at) + ' · ৳' + Number(result.order.total).toLocaleString() + '</small></div>';
        output.className = 'track-result is-success';
      } catch (error) {
        output.textContent = error.message;
        output.className = 'track-result is-error';
      }
    });
  });
  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
  }
})();
