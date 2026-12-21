<?php
/* Solo administradores: qué hay en la base (para revisar sin phpMyAdmin). No muestra contenido, solo nombres y cantidades. */
$titulo = 'Diagnóstico';
$tablas = [];
foreach (db()->query('SHOW TABLE STATUS')->fetchAll() as $t) {
    $n = (int) valor('SELECT COUNT(*) FROM `' . str_replace('`', '', $t['Name']) . '`');
    $tablas[] = ['nombre' => $t['Name'], 'filas' => $n, 'creada' => $t['Create_time'] ?? '', 'propia' => str_starts_with($t['Name'], 'crm_')];
}
$version = (string) valor('SELECT VERSION()');
$envios = filas('SELECT id, pagina, resultado, detalle, consulta_id, created_at FROM crm_leads_web ORDER BY id DESC LIMIT 20');
$resTono = ['ok' => 'teal', 'spam' => 'gray', 'limite' => 'amber', 'incompleto' => 'amber', 'error' => 'berry', 'recibido' => 'berry'];
$resTxt = ['ok' => 'Cargada', 'spam' => 'Robot', 'limite' => 'Muchos seguidos', 'incompleto' => 'Incompleta', 'error' => 'Error', 'recibido' => 'Sin terminar'];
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
<div class="card pad-lg stack g12" style="max-width: 760px; margin-top: 20px">
  <h2>Últimos envíos del formulario de la web</h2>
  <span class="muted">Cada envío de dunber.com.ar queda guardado acá aunque no se haya podido cargar como consulta.</span>
  <?php if (!$envios): ?><span class="muted">Todavía no llegó ninguno.</span><?php endif ?>
  <?php foreach ($envios as $e): ?>
    <div class="row between center g10" style="min-height: 40px; border-bottom: 1px solid var(--line)">
      <span class="stack g6"><b style="font-weight: 600"><?= h(cuando_corto($e['created_at'])) ?> · <?= h($e['pagina'] ?: 'sin página') ?></b><?php if ($e['detalle']): ?><span class="muted" style="font-size: 13px"><?= h($e['detalle']) ?></span><?php endif ?></span>
      <span class="row center g8">
        <?php if ($e['consulta_id']): ?><a class="link" style="font-size: 13px" href="<?= h(url('/consultas', ['id' => $e['consulta_id']])) ?>">Ver consulta</a><?php endif ?>
        <span class="<?= chip($resTono[$e['resultado']] ?? 'gray') ?>"><?= h($resTxt[$e['resultado']] ?? $e['resultado']) ?></span>
      </span>
    </div>
  <?php endforeach ?>
</div>
