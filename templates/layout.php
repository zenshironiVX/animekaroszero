<?php
$config ??= require dirname(__DIR__) . '/config.php';
$site = $config['site_name'];
$pageTitle = ($title ?? 'หน้าหลัก') . ' — ' . $site;
$active = $active ?? 'home';
$browseType = $browseType ?? (int) ($_GET['type'] ?? 0);
$interval = (int) ($config['live_interval_sec'] ?? 45);
$base = base_url();
$tagline = $config['tagline'] ?? 'รวมอนิเมะซับไทย พากย์ไทย ไว้ในที่เดียว';
$searchQ = $searchQ ?? trim((string) ($_GET['q'] ?? ''));

$navLinks = [
    ['href' => url('home'), 'label' => 'หน้าหลัก', 'active' => $active === 'home'],
    ['href' => url('browse', ['type' => 1]), 'label' => 'ซับไทย', 'active' => $active === 'browse' && $browseType === 1],
    ['href' => url('browse', ['type' => 2]), 'label' => 'พากย์ไทย', 'active' => $active === 'browse' && $browseType === 2],
    ['href' => url('browse', ['type' => 3]), 'label' => 'Movie', 'active' => $active === 'browse' && $browseType === 3],
    ['href' => url('search'), 'label' => 'ค้นหา', 'active' => $active === 'search'],
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($tagline) ?>">
  <meta name="theme-color" content="#202020">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(waku_css('front.icons.css')) ?>">
  <link rel="stylesheet" href="<?= e(waku_css('front.style.css')) ?>">
  <link rel="stylesheet" href="<?= e(waku_css('colors.dark.css')) ?>">
  <link rel="stylesheet" href="<?= e(waku_css('custom.css')) ?>">
  <link rel="stylesheet" href="<?= e(waku_css('front.mobile.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div id="dt_contenedor">
  <?= render_waku_header($navLinks, $site, $searchQ) ?>

  <div id="contenedor">
    <?= $content ?? '' ?>
  </div>

  <?= render_waku_footer(e($tagline)) ?>
</div>

<script src="<?= e(asset('js/nav.js')) ?>" defer></script>
<?php if (!empty($enableLive)): ?>
<script>
  window.LIVE_POLL_SEC = <?= (int) $interval ?>;
  window.LIVE_AJAX_URL = <?= json_encode($base . '/ajax.php', JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= e(asset('js/live.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($enableWatchPlayer) && !empty($watchStreamProxy)): ?>
<script>
  window.APP_STREAM = <?= json_encode($watchStreamProxy, JSON_UNESCAPED_SLASHES) ?>;
  window.APP_PLAYER_IFRAME = <?= json_encode($watchPlayerIframe ?? null, JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js" defer></script>
<script src="<?= e(asset('js/watch-player.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
