(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const cartItems = document.querySelector('#cart-items');
    if (cartItems) renderCart();
    const checkoutItems = document.querySelector('#checkout-items');
    if (checkoutItems) initCheckout();

    async function renderCart() {
      try {
        const items = await TrustifyCart.products();
        if (!items.length) {
          cartItems.innerHTML = '<div class="empty-state"><span>◈</span><h2>Your cart is waiting for a good find</h2><p>Browse the shop and add something you love.</p><a class="button button-primary" href="shop.php">Explore the shop</a></div>';
          document.querySelector('#cart-checkout').classList.add('is-disabled');
          return;
        }
        cartItems.innerHTML = items.map((item) => '<article class="cart-item"><img src="' + escapeHtml(imageUrl(item.image_url)) + '" alt=""><div class="cart-item-main"><a href="product.php?slug=' + encodeURIComponent(item.slug) + '"><strong>' + escapeHtml(item.name) + '</strong></a>' + (item.variant_name ? '<small>' + escapeHtml(item.variant_name) + '</small>' : '') + '<span>৳' + Number(item.price).toLocaleString() + '</span><div class="quantity-control"><button type="button" data-qty="' + item.id + '" data-variant-id="' + (item.variant_id || '') + '" data-change="-1" aria-label="Decrease quantity">−</button><span>' + item.quantity + '</span><button type="button" data-qty="' + item.id + '" data-variant-id="' + (item.variant_id || '') + '" data-change="1" aria-label="Increase quantity">+</button></div></div><strong>৳' + (Number(item.price) * item.quantity).toLocaleString() + '</strong><button class="remove-item" type="button" data-remove="' + item.id + '" data-variant-id="' + (item.variant_id || '') + '">Remove</button></article>').join('');
        document.querySelector('#cart-subtotal').textContent = money(items.reduce((sum, item) => sum + Number(item.price) * item.quantity, 0));
      } catch (error) {
        cartItems.innerHTML = '<p class="error-message">' + escapeHtml(error.message) + '</p>';
      }
    }

    async function initCheckout() {
      const form = document.querySelector('#checkout-form');
      const message = document.querySelector('#checkout-message');
      let items = [];
      async function refresh() {
        try {
          items = await TrustifyCart.products();
          const checkoutNode = document.querySelector('#checkout-items');
          if (!items.length) {
            checkoutNode.innerHTML = '<p>Your cart is empty. <a href="shop.php">Browse the shop</a>.</p>';
            form.querySelector('[type=submit]').disabled = true;
          } else {
            checkoutNode.innerHTML = items.map((item) => '<div class="checkout-item"><img src="' + escapeHtml(imageUrl(item.image_url)) + '" alt=""><span class="checkout-item-name">' + escapeHtml(item.name) + (item.variant_name ? ' · ' + escapeHtml(item.variant_name) : '') + ' × ' + item.quantity + '</span><strong>৳' + (Number(item.price) * item.quantity).toLocaleString() + '</strong></div>').join('');
            form.querySelector('[type=submit]').disabled = false;
          }
          updateTotals();
        } catch (error) {
          message.textContent = error.message;
          message.className = 'form-message error-message';
        }
      }
      function updateTotals() {
        const subtotal = items.reduce((sum, item) => sum + Number(item.price) * item.quantity, 0);
        const fee = Number(window.TRUSTIFY.delivery[document.querySelector('#delivery-zone').value]);
        document.querySelector('#checkout-subtotal').textContent = money(subtotal);
        document.querySelector('#checkout-delivery').textContent = money(fee);
        document.querySelector('#checkout-total').textContent = money(subtotal + fee);
      }
      document.querySelector('#delivery-zone').addEventListener('change', updateTotals);
      window.addEventListener('trustify:cart-updated', refresh);
      form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!items.length) return;
        const button = form.querySelector('[type=submit]');
        button.disabled = true;
        message.textContent = '';
        try {
          const payload = Object.fromEntries(new FormData(form).entries());
          payload.items = items.map((item) => ({ id: item.id, variant_id: item.variant_id, quantity: item.quantity }));
          const result = await TrustifyApi.post(window.TRUSTIFY.ordersApi, payload);
          TrustifyCart.write([]);
          document.querySelector('#success-code').textContent = result.order_code;
          document.querySelector('#order-success').hidden = false;
        } catch (error) {
          message.textContent = error.message;
          message.className = 'form-message error-message';
        } finally { button.disabled = false; }
      });
      await refresh();
    }
    document.addEventListener('click', function (event) {
      const quantityButton = event.target.closest('[data-qty]');
      if (quantityButton) {
        const item = TrustifyCart.read().find((entry) => Number(entry.id) === Number(quantityButton.dataset.qty) && Number(entry.variant_id || 0) === Number(quantityButton.dataset.variantId || 0));
        if (item) TrustifyCart.setQuantity(item.id, Number(item.quantity) + Number(quantityButton.dataset.change), item.variant_id);
        renderCart();
      }
      const removeButton = event.target.closest('[data-remove]');
      if (removeButton) {
        TrustifyCart.remove(removeButton.dataset.remove, removeButton.dataset.variantId);
        renderCart();
      }
    });
    function imageUrl(path) {
      if (!path) return 'assets/images/placeholder.svg';
      return path.indexOf('frontend/assets/') === 0 ? path.replace('frontend/assets/', 'assets/') : path;
    }
    function money(value) { return '৳' + Number(value).toLocaleString(); }
    function escapeHtml(value) {
      return String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
    }
  });
})();
