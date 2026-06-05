(function () {
  const menuBtn = document.getElementById('appMenuBtn');
  const searchBtn = document.getElementById('appSearchBtn');
  const menuPanel = document.getElementById('arch-menu');
  const searchPanel = document.getElementById('appSearchPanel');

  function closeAll() {
    if (menuPanel) {
      menuPanel.setAttribute('hidden', '');
      menuBtn?.classList.remove('active');
    }
    if (searchPanel) {
      searchPanel.setAttribute('hidden', '');
      searchBtn?.classList.remove('active');
    }
    document.body.classList.remove('nav-open');
  }

  if (menuBtn && menuPanel) {
    menuBtn.addEventListener('click', function (e) {
      e.preventDefault();
      const open = menuPanel.hasAttribute('hidden');
      closeAll();
      if (open) {
        menuPanel.removeAttribute('hidden');
        menuBtn.classList.add('active');
        document.body.classList.add('nav-open');
      }
    });
  }

  if (searchBtn && searchPanel) {
    searchBtn.addEventListener('click', function (e) {
      e.preventDefault();
      const open = searchPanel.hasAttribute('hidden');
      closeAll();
      if (open) {
        searchPanel.removeAttribute('hidden');
        searchBtn.classList.add('active');
        const input = searchPanel.querySelector('input[name="q"]');
        if (input) input.focus();
      }
    });
  }

  document.getElementById('top-page')?.addEventListener('click', function (e) {
    e.preventDefault();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
})();
