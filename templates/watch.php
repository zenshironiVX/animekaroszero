<?php
ob_start();
if (!empty($error)):
?>
<?= render_waku_alert($error) ?>
<?php else: ?>
<?= render_watch_page($ep, $animeId) ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
$title = $ep['title'] ?? 'รับชม';
$active = '';
$enableWatchPlayer = !empty($ep['stream_url']);
$watchStreamProxy = $enableWatchPlayer && !empty($ep['stream_url'])
    ? stream_proxy_url($ep['stream_url'], $ep['embed_url'] ?? $ep['player_url'] ?? null)
    : null;
$watchPlayerIframe = $ep['player_url'] ?? null;
require __DIR__ . '/layout.php';
