(() => {
  const key = 'awi-gallery-theme';
  const system = matchMedia('(prefers-color-scheme: dark)');
  let preference;
  try {
    preference = localStorage.getItem(key);
  } catch {
    // Tema sistem tetap tersedia saat penyimpanan dinonaktifkan.
  }

  function theme() {
    return preference === 'light' || preference === 'dark' ? preference : system.matches ? 'dark' : 'light';
  }
  document.documentElement.dataset.theme = theme();

  document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-theme-toggle]');
    if (!button) return;
    const icon = button.querySelector('[data-theme-icon]');
    const label = button.querySelector('[data-theme-label]');

    function render() {
      const current = theme();
      document.documentElement.dataset.theme = current;
      button.setAttribute('aria-pressed', String(current === 'dark'));
      icon.textContent = current === 'dark' ? '☀' : '☾';
      label.textContent = current === 'dark' ? 'Terang' : 'Gelap';
    }

    button.addEventListener('click', () => {
      preference = theme() === 'dark' ? 'light' : 'dark';
      try {
        localStorage.setItem(key, preference);
      } catch {
        // Tombol tetap bekerja selama halaman ini terbuka.
      }
      render();
    });
    system.addEventListener('change', render);
    render();
    button.hidden = false;
  });
})();
