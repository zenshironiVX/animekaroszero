<?php
$titles = [1 => 'ซับไทย', 2 => 'พากย์ไทย', 3 => 'Movie'];
$pg = $data['pagination'] ?? [];
$heading = $titles[$type] ?? 'หมวดหมู่';

ob_start();
?>

<div class="module">
  <header><h1><?= e($heading) ?></h1></header>
  <div class="content full_width_layout">
    <?php if (!empty($error)): ?>
    <?= render_waku_alert($error) ?>
    <?php else: ?>
    <?= render_result_count($pg) ?>
    <div class="items"><?= render_grid($data['items'] ?? []) ?></div>
    <?php endif; ?>
  </div>
</div>

<?= render_pagination($pg, 'browse', ['type' => $type, 'page' => (int) ($pg['current_page'] ?? 1)]) ?>

<?php
$content = ob_get_clean();
$title = $heading;
$active = 'browse';
$browseType = $type;
require __DIR__ . '/layout.php';
