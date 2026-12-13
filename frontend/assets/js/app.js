(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const mainNav = document.querySelector('.main-nav');
    const navBackdrop = document.querySelector('[data-nav-backdrop]');
    const navToggles = document.querySelectorAll('.menu-toggle');
    const navClose = document.querySelector('.nav-drawer-close');
    let navBackdropTimer = null;

    function setMobileNavOpen(open) {
      if (!mainNav) return;
      if (navBackdropTimer) {
        window.clearTimeout(navBackdropTimer);
        navBackdropTimer = null;
      }
      navToggles.forEach((btn) => btn.setAttribute('aria-expanded', String(open)));
      mainNav.classList.toggle('nav-open', open);
      document.body.classList.toggle('nav-drawer-locked', open);
      if (navBackdrop) {
        if (open) {
          navBackdrop.hidden = false;
          window.requestAnimationFrame(() => navBackdrop.classList.add('is-open'));
        } else {
          navBackdrop.classList.remove('is-open');
          navBackdropTimer = window.setTimeout(() => {
            if (!mainNav.classList.contains('nav-open')) navBackdrop.hidden = true;
          }, 280);
        }
      }
    }

    navToggles.forEach((button) => {
      button.addEventListener('click', function (event) {
        event.stopPropagation();
        const isOpen = mainNav && mainNav.classList.contains('nav-open');
        setMobileNavOpen(!isOpen);
      });
    });

    if (navBackdrop) {
      navBackdrop.addEventListener('click', () => setMobileNavOpen(false));
    }
    if (navClose) {
      navClose.addEventListener('click', () => setMobileNavOpen(false));
    }
    if (mainNav) {
      mainNav.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setMobileNavOpen(false));
      });
    }
    document.addEventListener('click', function (event) {
      if (!mainNav || !mainNav.classList.contains('nav-open')) return;
      if (mainNav.contains(event.target)) return;
      if (event.target.closest('.menu-toggle')) return;
      setMobileNavOpen(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && mainNav && mainNav.classList.contains('nav-open')) {
        setMobileNavOpen(false);
      }
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 680 && mainNav && mainNav.classList.contains('nav-open')) {
        setMobileNavOpen(false);
      }
    });
    const cartDrawer = document.querySelector('#cart-drawer');
    const cartDrawerOverlay = document.querySelector('[data-cart-drawer-overlay]');
    const cartDrawerItems = document.querySelector('[data-cart-drawer-items]');
    const cartDrawerCount = document.querySelector('[data-cart-drawer-count]');
    const cartDrawerSubtotal = document.querySelector('[data-cart-drawer-subtotal]');
    const cartDrawerCheckout = document.querySelector('[data-cart-drawer-checkout]');
    const cartDrawerClose = document.querySelector('[data-cart-drawer-close]');
    let cartDrawerOpen = false;
    let cartDrawerTrigger = null;
    let cartDrawerRenderId = 0;
    let cartDrawerCloseTimer = null;

    function setCartDrawerCheckoutEnabled(enabled) {
      if (!cartDrawerCheckout) return;
      cartDrawerCheckout.classList.toggle('is-disabled', !enabled);
      cartDrawerCheckout.setAttribute('aria-disabled', String(!enabled));
      if (enabled) cartDrawerCheckout.removeAttribute('tabindex');
      else cartDrawerCheckout.setAttribute('tabindex', '-1');
    }

    function cartDrawerMoney(value) {
      return '৳' + Number(value).toLocaleString('en-US');
    }

    function renderCartDrawerItem(item) {
      const variantId = Number(item.variant_id || 0);
      const stock = Number(item.stock);
      const productHref = 'product.php?slug=' + encodeURIComponent(item.slug || '');
      const variant = item.variant_name
        ? '<small class="cart-drawer-item-variant">' + escapeHtml(item.variant_name) + '</small>'
        : '';
      return '<article class="cart-drawer-item">' +
        '<img src="' + escapeHtml(item.image_url || '') + '" alt="" loading="lazy">' +
        '<div class="cart-drawer-item-main">' +
        '<a class="cart-drawer-item-name" href="' + escapeHtml(productHref) + '">' + escapeHtml(item.name) + '</a>' +
        variant +
        '<span class="cart-drawer-item-price">' + cartDrawerMoney(item.price) + ' each</span>' +
        '<div class="cart-drawer-quantity">' +
        '<button type="button" data-cart-drawer-change="-1" data-id="' + Number(item.id) + '" data-variant-id="' + variantId + '" data-stock="' + stock + '" aria-label="Decrease quantity of ' + escapeHtml(item.name) + '">−</button>' +
        '<span data-cart-drawer-quantity aria-live="polite">' + Number(item.quantity) + '</span>' +
        '<button type="button" data-cart-drawer-change="1" data-id="' + Number(item.id) + '" data-variant-id="' + variantId + '" data-stock="' + stock + '" aria-label="Increase quantity of ' + escapeHtml(item.name) + '"' + (Number(item.quantity) >= stock ? ' disabled' : '') + '>+</button>' +
        '</div>' +
        '</div>' +
        '<button class="cart-drawer-remove" type="button" data-cart-drawer-remove data-id="' + Number(item.id) + '" data-variant-id="' + variantId + '" aria-label="Remove ' + escapeHtml(item.name) + ' from cart">×</button>' +
        '</article>';
    }

    function renderUnavailableCartItem(item) {
      const variant = item.variant_name
        ? '<small class="cart-drawer-item-variant">' + escapeHtml(item.variant_name) + '</small>'
        : '';
      return '<article class="cart-drawer-item cart-drawer-item-unavailable">' +
        '<img src="' + escapeHtml(item.image || '') + '" alt="" loading="lazy">' +
        '<div class="cart-drawer-item-main">' +
        '<strong class="cart-drawer-item-name">' + escapeHtml(item.name || 'Unavailable product') + '</strong>' +
        variant +
        '<span class="cart-drawer-item-price">Currently unavailable</span>' +
        '</div>' +
        '<button class="cart-drawer-remove" type="button" data-cart-drawer-remove data-id="' + Number(item.id) + '" data-variant-id="' + Number(item.variant_id || 0) + '" aria-label="Remove ' + escapeHtml(item.name || 'item') + ' from cart">×</button>' +
        '</article>';
    }

    async function refreshCartDrawer() {
      if (!cartDrawerOpen || !cartDrawer || !cartDrawerItems || !cartDrawerCount || !cartDrawerSubtotal) return;
      const renderId = ++cartDrawerRenderId;
      const savedItems = TrustifyCart.read();
      const savedCount = TrustifyCart.count();
      cartDrawerCount.textContent = '(' + savedCount + ')';
      cartDrawerSubtotal.textContent = cartDrawerMoney(0);
      setCartDrawerCheckoutEnabled(false);

      if (!savedCount) {
        cartDrawerItems.innerHTML = '<p class="cart-drawer-message">Your bag is empty. <a href="shop.php">Explore the shop</a>.</p>';
        return;
      }

      cartDrawerItems.innerHTML = '<p class="cart-drawer-loading" role="status">Updating your bag…</p>';
      try {
        const items = await TrustifyCart.products();
        if (renderId !== cartDrawerRenderId || !cartDrawerOpen) return;
        const availableKeys = new Set(items.map((item) => Number(item.id) + ':' + Number(item.variant_id || 0)));
        const unavailableItems = savedItems.filter((item) => !availableKeys.has(Number(item.id) + ':' + Number(item.variant_id || 0)));
        const availableCount = items.reduce((sum, item) => sum + Number(item.quantity), 0);
        const subtotal = items.reduce((sum, item) => sum + Number(item.price) * Number(item.quantity), 0);
        const notice = unavailableItems.length
          ? '<p class="cart-drawer-message">Some items are no longer available. Remove them to continue to checkout.</p>'
          : '';
        const availableMarkup = items.map(renderCartDrawerItem).join('');
        const unavailableMarkup = unavailableItems.map(renderUnavailableCartItem).join('');
        cartDrawerCount.textContent = '(' + savedCount + ')';
        cartDrawerSubtotal.textContent = cartDrawerMoney(subtotal);
        cartDrawerItems.innerHTML = notice + availableMarkup + unavailableMarkup;
        setCartDrawerCheckoutEnabled(availableCount > 0 && unavailableItems.length === 0);
      } catch (error) {
        if (renderId !== cartDrawerRenderId || !cartDrawerOpen) return;
        cartDrawerItems.innerHTML = '<p class="cart-drawer-message" role="alert">' + escapeHtml(error.message) + ' <a href="cart.php">Open the full cart</a>.</p>';
      }
    }

    function openCartDrawer(trigger) {
      if (!cartDrawer || !cartDrawerOverlay) return;
      cartDrawerTrigger = trigger;
      if (cartDrawerCloseTimer) window.clearTimeout(cartDrawerCloseTimer);
      cartDrawerOpen = true;
      cartDrawerOverlay.hidden = false;
      cartDrawer.inert = false;
      cartDrawer.setAttribute('aria-hidden', 'false');
      document.body.classList.add('cart-drawer-open');
      window.requestAnimationFrame(() => {
        if (!cartDrawerOpen) return;
        cartDrawerOverlay.classList.add('is-visible');
        cartDrawer.classList.add('is-open');
        if (cartDrawerClose) cartDrawerClose.focus({ preventScroll: true });
      });
      refreshCartDrawer();
    }

    function closeCartDrawer() {
      if (!cartDrawerOpen || !cartDrawer || !cartDrawerOverlay) return;
      cartDrawerOpen = false;
      cartDrawerRenderId++;
      cartDrawer.classList.remove('is-open');
      cartDrawerOverlay.classList.remove('is-visible');
      cartDrawer.setAttribute('aria-hidden', 'true');
      cartDrawer.inert = true;
      document.body.classList.remove('cart-drawer-open');
      cartDrawerCloseTimer = window.setTimeout(() => {
        if (!cartDrawerOpen) cartDrawerOverlay.hidden = true;
      }, 300);
      if (cartDrawerTrigger && cartDrawerTrigger.isConnected) {
        cartDrawerTrigger.focus({ preventScroll: true });
      }
    }

    if (cartDrawerClose) cartDrawerClose.addEventListener('click', closeCartDrawer);
    if (cartDrawerOverlay) cartDrawerOverlay.addEventListener('click', closeCartDrawer);
    if (cartDrawer) {
      cartDrawer.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-cart-drawer-remove]');
        if (removeButton) {
          TrustifyCart.remove(removeButton.dataset.id, removeButton.dataset.variantId);
          return;
        }
        const quantityButton = event.target.closest('[data-cart-drawer-change]');
        if (!quantityButton) return;
        const quantity = quantityButton.parentElement.querySelector('[data-cart-drawer-quantity]');
        if (!quantity) return;
        const nextQuantity = Number(quantity.textContent) + Number(quantityButton.dataset.cartDrawerChange);
        TrustifyCart.setQuantity(
          quantityButton.dataset.id,
          nextQuantity,
          quantityButton.dataset.variantId,
          quantityButton.dataset.stock
        );
      });
    }
    document.addEventListener('keydown', function (event) {
      if (!cartDrawerOpen) return;
      if (event.key === 'Escape') {
        closeCartDrawer();
        return;
      }
      if (event.key !== 'Tab' || !cartDrawer) return;
      const focusable = Array.from(cartDrawer.querySelectorAll('a[href]:not([tabindex="-1"]), button:not(:disabled)'));
      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });
    window.addEventListener('trustify:cart-updated', function () {
      if (cartDrawerOpen) refreshCartDrawer();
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
      openCartDrawer(button);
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

(function () {
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-hero-carousel]').forEach(function (carousel) {
      const track = carousel.querySelector('.hero-carousel-track');
      const slides = track ? Array.from(track.querySelectorAll('.hero-carousel-slide')) : [];
      if (!track || slides.length < 2) return;

      const count = slides.length;
      const autoplayMs = Math.max(1500, parseInt(carousel.dataset.autoplay || '4500', 10) || 4500);
      const dots = Array.from(carousel.querySelectorAll('[data-hero-dot]'));
      const prevBtn = carousel.querySelector('[data-hero-prev]');
      const nextBtn = carousel.querySelector('[data-hero-next]');

      const firstClone = slides[0].cloneNode(true);
      const lastClone = slides[count - 1].cloneNode(true);
      firstClone.setAttribute('aria-hidden', 'true');
      lastClone.setAttribute('aria-hidden', 'true');
      track.appendChild(firstClone);
      track.insertBefore(lastClone, slides[0]);

      let index = 1;
      let isAnimating = false;
      let timer = null;
      let touchStartX = 0;

      function updateDots() {
        const realIndex = ((index - 1) % count + count) % count;
        dots.forEach((dot, i) => dot.classList.toggle('is-active', i === realIndex));
      }

      function moveTo(nextIndex, animate) {
        if (animate && isAnimating) return;
        index = nextIndex;
        track.style.transition = animate ? 'transform 0.55s cubic-bezier(0.22, 1, 0.36, 1)' : 'none';
        track.style.transform = 'translateX(-' + (index * 100) + '%)';
        if (animate) isAnimating = true;
        updateDots();
      }

      track.addEventListener('transitionend', function () {
        isAnimating = false;
        if (index === 0) {
          moveTo(count, false);
        } else if (index === count + 1) {
          moveTo(1, false);
        }
      });

      function startAutoplay() {
        stopAutoplay();
        timer = window.setInterval(() => moveTo(index + 1, true), autoplayMs);
      }

      function stopAutoplay() {
        if (timer) {
          window.clearInterval(timer);
          timer = null;
        }
      }

      if (prevBtn) {
        prevBtn.addEventListener('click', function (event) {
          event.preventDefault();
          moveTo(index - 1, true);
          startAutoplay();
        });
      }

      if (nextBtn) {
        nextBtn.addEventListener('click', function (event) {
          event.preventDefault();
          moveTo(index + 1, true);
          startAutoplay();
        });
      }

      dots.forEach((dot, i) => {
        dot.addEventListener('click', function (event) {
          event.preventDefault();
          moveTo(i + 1, true);
          startAutoplay();
        });
      });

      carousel.addEventListener('mouseenter', stopAutoplay);
      carousel.addEventListener('mouseleave', startAutoplay);
      carousel.addEventListener('focusin', stopAutoplay);
      carousel.addEventListener('focusout', startAutoplay);

      carousel.addEventListener('touchstart', function (event) {
        touchStartX = event.changedTouches[0].clientX;
        stopAutoplay();
      }, { passive: true });

      carousel.addEventListener('touchend', function (event) {
        const delta = event.changedTouches[0].clientX - touchStartX;
        if (Math.abs(delta) > 40) {
          moveTo(delta < 0 ? index + 1 : index - 1, true);
        }
        startAutoplay();
      }, { passive: true });

      moveTo(1, false);
      startAutoplay();
    });
  });
})();

(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const searchForm = document.querySelector('.header-search');
    const searchInput = document.querySelector('#site-search');
    const resultsBox = document.querySelector('[data-search-results]');
    if (!searchForm || !searchInput || !resultsBox || !window.TRUSTIFY || !window.TRUSTIFY.productsApi) return;

    const shopUrl = searchForm.dataset.shopUrl || 'shop.php';
    let debounceTimer = null;
    let activeController = null;
    let highlightedIndex = -1;

    function escapeText(value) {
      return String(value ?? '').replace(/[&<>"']/g, function (ch) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
      });
    }

    function hideResults() {
      resultsBox.hidden = true;
      highlightedIndex = -1;
    }

    function updateHighlight() {
      const items = Array.from(resultsBox.querySelectorAll('.search-result-item'));
      items.forEach((item, idx) => item.classList.toggle('is-highlighted', idx === highlightedIndex));
    }

    function renderResults(query, products, total) {
      highlightedIndex = -1;
      if (!products.length) {
        resultsBox.innerHTML = '<div class="search-result-empty">No products found for “' + escapeText(query) + '”.</div>';
        resultsBox.hidden = false;
        return;
      }

      const itemsHtml = products.map(function (product) {
        const href = product.url || ('product.php?slug=' + encodeURIComponent(product.slug || ''));
        const category = product.category_name ? '<small>' + escapeText(product.category_name) + '</small>' : '';
        const price = '৳' + Number(product.price || 0).toLocaleString('en-US');
        return '<a class="search-result-item" role="option" href="' + escapeText(href) + '">' +
          '<img src="' + escapeText(product.image_url || '') + '" alt="" loading="lazy">' +
          '<span class="search-result-meta"><strong>' + escapeText(product.name) + '</strong>' + category + '</span>' +
          '<span class="search-result-price">' + price + '</span>' +
          '</a>';
      }).join('');

      const allHref = shopUrl + '?q=' + encodeURIComponent(query);
      const footerHtml = total > products.length
        ? '<a class="search-result-all" href="' + escapeText(allHref) + '">See all ' + Number(total) + ' results →</a>'
        : '<a class="search-result-all" href="' + escapeText(allHref) + '">Search in shop →</a>';

      resultsBox.innerHTML = itemsHtml + footerHtml;
      resultsBox.hidden = false;
    }

    async function performSearch(query) {
      if (activeController) activeController.abort();
      activeController = new AbortController();
      try {
        const url = window.TRUSTIFY.productsApi + '?q=' + encodeURIComponent(query) + '&limit=6';
        const response = await fetch(url, {
          headers: { Accept: 'application/json' },
          signal: activeController.signal
        });
        if (!response.ok) return;
        const data = await response.json();
        if (searchInput.value.trim() !== query) return;
        renderResults(query, Array.isArray(data.products) ? data.products : [], Number(data.total || 0));
      } catch (err) {
        if (err && err.name === 'AbortError') return;
      }
    }

    searchInput.addEventListener('input', function () {
      const query = searchInput.value.trim();
      if (debounceTimer) window.clearTimeout(debounceTimer);
      if (!query) {
        if (activeController) activeController.abort();
        resultsBox.innerHTML = '';
        hideResults();
        return;
      }
      debounceTimer = window.setTimeout(() => performSearch(query), 180);
    });

    searchInput.addEventListener('focus', function () {
      if (searchInput.value.trim() && resultsBox.innerHTML !== '') {
        resultsBox.hidden = false;
      }
    });

    searchInput.addEventListener('keydown', function (event) {
      if (resultsBox.hidden) return;
      const items = Array.from(resultsBox.querySelectorAll('.search-result-item'));
      if (!items.length) {
        if (event.key === 'Escape') hideResults();
        return;
      }
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        highlightedIndex = (highlightedIndex + 1) % items.length;
        updateHighlight();
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        highlightedIndex = highlightedIndex <= 0 ? items.length - 1 : highlightedIndex - 1;
        updateHighlight();
      } else if (event.key === 'Enter' && highlightedIndex >= 0 && items[highlightedIndex]) {
        event.preventDefault();
        window.location.href = items[highlightedIndex].href;
      } else if (event.key === 'Escape') {
        hideResults();
      }
    });

    document.addEventListener('click', function (event) {
      if (!searchForm.contains(event.target)) {
        hideResults();
      }
    });
  });
})();

(function () {
  document.addEventListener('click', function (event) {
    var btn = event.target.closest('[data-copy-coupon]');
    if (!btn) return;
    var code = btn.dataset.copyCoupon || '';
    if (!code) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(code).then(function () {
        var orig = btn.textContent;
        btn.textContent = 'Copied!';
        window.setTimeout(function () { btn.textContent = orig; }, 1600);
      });
    }
  });
})();
