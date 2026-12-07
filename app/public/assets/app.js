(() => {
  const overlay = document.getElementById('loading-overlay');

  function showLoading() {
    if (!overlay) return;
    overlay.hidden = false;
    overlay.setAttribute('aria-hidden', 'false');
    document.body.classList.add('is-loading');
  }

  document.addEventListener('submit', (ev) => {
    const form = ev.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (!form.hasAttribute('data-loading')) return;
    showLoading();
  });

  document.addEventListener('click', (ev) => {
    const a = ev.target instanceof Element ? ev.target.closest('a[data-loading]') : null;
    if (!a) return;
    showLoading();
  });
})();
