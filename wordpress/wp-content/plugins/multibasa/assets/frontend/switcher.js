(function () {
  'use strict';
  function closeAll(except) {
    document.querySelectorAll('.mlbs-switcher.is-open').forEach(function (el) {
      if (el !== except) {
        el.classList.remove('is-open');
        var btn = el.querySelector('.mlbs-switcher-btn');
        if (btn) btn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.mlbs-switcher-btn');
    if (btn) {
      e.preventDefault();
      var root = btn.closest('.mlbs-switcher');
      if (!root) return;
      var willOpen = !root.classList.contains('is-open');
      closeAll(root);
      root.classList.toggle('is-open', willOpen);
      btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      return;
    }
    if (!e.target.closest('.mlbs-switcher')) {
      closeAll(null);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeAll(null);
    }
  });
})();
