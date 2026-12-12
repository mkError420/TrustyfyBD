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
    return result.products.map((product) => {
      const saved = cart.find((item) => Number(item.id) === Number(product.id)) || {};
      return Object.assign({}, product, { quantity: Math.min(Number(saved.quantity || 1), Number(product.stock)) });
    }).filter((product) => product.quantity > 0);
  }
  function updateBadge() {
    document.querySelectorAll('[data-cart-count]').forEach((badge) => { badge.textContent = count(); });
  }
  function add(item, quantity) {
    const cart = read();
    const existing = cart.find((entry) => Number(entry.id) === Number(item.id));
    if (existing) existing.quantity = Math.min(Number(item.stock), Number(existing.quantity) + quantity);
    else cart.push({
      id: Number(item.id), name: item.name, price: Number(item.price), image: item.image,
      stock: Number(item.stock), quantity: Math.min(Number(item.stock), quantity)
    });
    write(cart.filter((entry) => entry.quantity > 0));
  }
  function setQuantity(id, quantity) {
    const cart = read();
    const item = cart.find((entry) => Number(entry.id) === Number(id));
    if (!item) return;
    item.quantity = Math.max(0, Math.min(Number(item.stock), Number(quantity)));
    write(cart.filter((entry) => entry.quantity > 0));
  }
  function remove(id) { write(read().filter((item) => Number(item.id) !== Number(id))); }
  window.TrustifyCart = { read, write, count, products, add, setQuantity, remove, updateBadge };
  document.addEventListener('DOMContentLoaded', updateBadge);
  window.addEventListener('trustify:cart-updated', updateBadge);
})();
