(function () {
  async function request(url, options) {
    const response = await fetch(url, options || {});
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Something went wrong. Please try again.');
    return data;
  }
  window.TrustifyApi = {
    get: (url) => request(url, { headers: { Accept: 'application/json' } }),
    post: (url, payload) => request(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': window.TRUSTIFY.csrf },
      body: JSON.stringify(payload)
    })
  };
})();
