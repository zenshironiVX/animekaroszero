<?php
ob_start();
if (!empty($error)):
?>
<?= render_waku_alert($error) ?>
<?php else: ?>
<?= render_anime_detail($anime) ?>
<?php if (!empty($anime['related'])): ?>
<?= render_section('ที่เกี่ยวข้อง', $anime['related']) ?>
<?php endif; ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
$title = $anime['title'] ?? 'รายละเอียด';
$active = '';
require __DIR__ . '/layout.php';
