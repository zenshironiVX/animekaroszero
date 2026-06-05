(function () {
  const row = document.getElementById('liveRow');
  if (!row || !window.LIVE_AJAX_URL) return;

  const sec = Math.max(30, Number(window.LIVE_POLL_SEC) || 45);
  const page = new URLSearchParams(location.search).get('page') || '1';

  async function pull() {
    try {
      const res = await fetch(
        LIVE_AJAX_URL + '?action=home&page=' + encodeURIComponent(page) + '&_=' + Date.now(),
        { credentials: 'same-origin', cache: 'no-store' }
      );
      const json = await res.json();
      if (!json.ok) throw new Error();
      const grid = row.querySelector('[data-live-grid]');
      if (grid && json.html) grid.innerHTML = json.html;
    } catch (_) { /* noop */ }
  }

  setInterval(pull, sec * 1000);
})();
