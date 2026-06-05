<?php
$pg = $data['pagination'] ?? [];
$searchQ = $q;

ob_start();
?>

<div class="module">
  <header><h1>ค้นหา</h1></header>
  <div class="content full_width_layout">
    <?php if (!empty($error)): ?>
    <?= render_waku_alert($error) ?>
    <?php elseif ($q === ''): ?>
    <p class="app-empty">พิมพ์ชื่อแล้วกดค้นหา (หรือใช้ช่องค้นหาด้านบน)</p>
    <?php else: ?>
    <p class="app-hint">ผลลัพธ์ <strong><?= e($q) ?></strong><?php $t = (int) ($pg['total'] ?? 0); if ($t > 0): ?> · <?= $t ?> เรื่อง<?php endif; ?></p>
    <div class="items"><?= render_grid($data['items'] ?? []) ?></div>
    <?php endif; ?>
  </div>
</div>

<?php if ($q !== ''): ?>
<?= render_pagination($pg, 'search', ['q' => $q, 'page' => (int) ($pg['current_page'] ?? 1)]) ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
$title = $q !== '' ? 'ค้นหา: ' . $q : 'ค้นหา';
$active = 'search';
require __DIR__ . '/layout.php';
