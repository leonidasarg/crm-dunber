<?php
/* Solo administradores: qué hay en la base (para revisar sin phpMyAdmin). No muestra contenido, solo nombres y cantidades. */
$titulo = 'Diagnóstico';
$tablas = [];
foreach (db()->query('SHOW TABLE STATUS')->fetchAll() as $t) {
    $n = (int) valor('SELECT COUNT(*) FROM `' . str_replace('`', '', $t['Name']) . '`');
    $tablas[] = ['nombre' => $t['Name'], 'filas' => $n, 'creada' => $t['Create_time'] ?? '', 'propia' => str_starts_with($t['Name'], 'crm_')];
}
$version = (string) valor('SELECT VERSION()');
?>
<header class="page-head"><div class="stack g6"><span class="eyebrow">Base <?= h(crm_cfg_archivo()['db_name'] ?? '') ?> · MySQL <?= h($version) ?> · PHP <?= h(PHP_VERSION) ?></span><h1>Diagnóstico</h1></div></header>
<div class="card pad-lg stack g12" style="max-width: 760px">
  <h2>Tablas en la base</h2>
  <span class="muted">Las que empiezan con crm_ son del CRM. Las demás ya estaban y el CRM no las toca.</span>
  <?php foreach ($tablas as $t): ?>
    <div class="row between center g10" style="min-height: 40px; border-bottom: 1px solid var(--line)">
      <b style="font-weight: 600"><?= h($t['nombre']) ?></b>
      <span class="row center g8"><span class="muted" style="font-size: 13px"><?= $t['filas'] ?> filas</span><span class="<?= chip($t['propia'] ? 'teal' : 'gray') ?>"><?= $t['propia'] ? 'CRM' : 'Ya estaba' ?></span></span>
    </div>
  <?php endforeach ?>
</div>
