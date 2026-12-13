(function () {
  const key = 'trustifybd_cart_v1';
  function read() {
    try {
      const cart = JSON.parse(localStorage.getItem(key) || '[]');
      return Array.isArray(cart) ? cart : [];
    } catch (error) {
      console.error('Unable to read the saved TrustifyBD cart.', error);
      return [];
    }
  }
  function write(cart) {
    localStorage.setItem(key, JSON.stringify(cart));
    window.dispatchEvent(new CustomEvent('trustify:cart-updated'));
  }
  function count() {
    return read().reduce((sum, item) => sum + Number(item.quantity || 0), 0);
  }
  async function products() {
    const cart = read();
    if (!cart.length) return [];
    const ids = cart.map((item) => Number(item.id)).filter((id) => id > 0);
    const result = await TrustifyApi.get(window.TRUSTIFY.productsApi + '?ids=' + ids.join(','));
    return cart.map((saved) => {
      const product = result.products.find((item) => Number(item.id) === Number(saved.id));
      if (!product) return null;
      const variants = product.variants || [];
      const variant = saved.variant_id
        ? variants.find((item) => Number(item.id) === Number(saved.variant_id))
        : null;
      if ((saved.variant_id && !variant) || (variants.length && !variant)) return null;
      const stock = Number(variant ? variant.stock : product.stock);
      const quantity = Math.min(Number(saved.quantity || 1), stock);
      if (quantity < 1) return null;
      return Object.assign({}, product, {
        variant_id: variant ? Number(variant.id) : null,
        variant_name: variant ? variant.name : '',
        price: Number(variant ? variant.price : product.price),
        stock: stock,
        quantity: quantity
      });
    }).filter(Boolean);
  }
  function updateBadge() {
    document.querySelectorAll('[data-cart-count]').forEach((badge) => { badge.textContent = count(); });
  }
  function add(item, quantity) {
    const cart = read();
    const existing = cart.find((entry) => Number(entry.id) === Number(item.id) && Number(entry.variant_id || 0) === Number(item.variant_id || 0));
    if (existing) existing.quantity = Math.min(Number(item.stock), Number(existing.quantity) + quantity);
    else cart.push({
      id: Number(item.id), variant_id: item.variant_id ? Number(item.variant_id) : null,
      variant_name: item.variant_name || '', name: item.name, price: Number(item.price), image: item.image,
      stock: Number(item.stock), quantity: Math.min(Number(item.stock), quantity)
    });
    write(cart.filter((entry) => entry.quantity > 0));
  }
  function setQuantity(id, quantity, variantId, availableStock) {
    const cart = read();
    const item = cart.find((entry) => Number(entry.id) === Number(id) && Number(entry.variant_id || 0) === Number(variantId || 0));
    if (!item) return;
    const stock = availableStock === undefined ? Number(item.stock) : Math.max(0, Number(availableStock));
    item.stock = stock;
    item.quantity = Math.max(0, Math.min(stock, Number(quantity)));
    write(cart.filter((entry) => entry.quantity > 0));
  }
  function remove(id, variantId) {
    write(read().filter((item) => Number(item.id) !== Number(id) || Number(item.variant_id || 0) !== Number(variantId || 0)));
  }
  window.TrustifyCart = { read, write, count, products, add, setQuantity, remove, updateBadge };
  document.addEventListener('DOMContentLoaded', updateBadge);
  window.addEventListener('trustify:cart-updated', updateBadge);
})();
