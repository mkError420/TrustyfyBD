(function () {
  const images = document.querySelectorAll('img:not([loading])');
  images.forEach((image) => image.setAttribute('loading', 'lazy'));
})();
