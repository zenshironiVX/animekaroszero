(function () {
  const video = document.getElementById('appPlayer');
  const src = window.APP_STREAM;
  const iframeSrc = window.APP_PLAYER_IFRAME;
  if (!video || !src) return;

  function showIframe() {
    if (!iframeSrc) {
      fail('เล่นไม่ได้');
      return;
    }
    const box = video.closest('.app-watch__player');
    if (!box) return;
    box.innerHTML =
      '<iframe src="' +
      iframeSrc.replace(/"/g, '&quot;') +
      '" allowfullscreen allow="autoplay; encrypted-media"></iframe>';
  }

  function fail(msg) {
    const box = video.closest('.app-watch__player');
    if (box) {
      box.innerHTML = '<div class="app-watch__empty">' + msg + '</div>';
    }
  }

  function startHls() {
    if (!window.Hls || !Hls.isSupported()) {
      if (video.canPlayType('application/vnd.apple.mpegurl')) {
        video.src = src;
        video.addEventListener('error', showIframe, { once: true });
        return;
      }
      showIframe();
      return;
    }

    const hls = new Hls({
      enableWorker: true,
      xhrSetup: function (xhr) {
        xhr.withCredentials = false;
      },
    });
    hls.loadSource(src);
    hls.attachMedia(video);
    hls.on(Hls.Events.ERROR, function (_e, data) {
      if (!data.fatal) return;
      hls.destroy();
      showIframe();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startHls);
  } else {
    startHls();
  }
})();
