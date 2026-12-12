(function () {
  const consentCookie = 'trustifybd_cookie_consent';
  document.addEventListener('DOMContentLoaded', function () {
    const notice = document.querySelector('#cookie-notice');
    const accept = document.querySelector('#cookie-accept');
    const error = document.querySelector('#cookie-notice-error');
    const infoLink = document.querySelector('#cookie-info-link');
    if (!notice || !accept) return;

    function hasConsent() {
      return document.cookie.split(';').some((cookie) => cookie.trim() === consentCookie + '=accepted');
    }

    if (!hasConsent()) notice.hidden = false;
    if (infoLink) infoLink.addEventListener('click', function () {
      notice.hidden = false;
      accept.focus();
    });
    accept.addEventListener('click', function () {
      const secure = window.location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = consentCookie + '=accepted; Max-Age=31536000; Path=/; SameSite=Lax' + secure;
      if (!hasConsent()) {
        if (error) error.hidden = false;
        return;
      }
      notice.hidden = true;
    });
  });
})();
