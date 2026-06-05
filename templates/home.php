<?php
$latest = $data['latest'] ?? ['items' => [], 'pagination' => []];
$pg = $latest['pagination'];

ob_start();
?>

<?php if (!empty($error)): ?>
<?= render_waku_alert($error) ?>
<?php endif; ?>

<div id="liveRow">
  <?= render_section('อัปเดตล่าสุด', $latest['items'], null, true) ?>
</div>

<?= render_pagination($pg, 'home', ['page' => (int) ($pg['current_page'] ?? 1)]) ?>

<?php
$content = ob_get_clean();
$title = 'หน้าหลัก';
$active = 'home';
$enableLive = true;
require __DIR__ . '/layout.php';
