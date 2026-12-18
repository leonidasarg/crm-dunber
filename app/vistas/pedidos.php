<?php
$titulo = 'Pedidos';
$todos = pedidos_tablero(14);
$cfg = config();
$h = hoy();
$s = null;
if (id_get()) {
    foreach ($todos as $p) if ((int) $p['id'] === id_get()) $s = $p;
    if (!$s) $s = pedido(id_get()); // uno viejo, que ya no está en el tablero
}
$historial = $s ? filas('SELECT * FROM crm_actividad WHERE pedido_id = ? ORDER BY cuando DESC, id DESC', [$s['id']]) : [];
$TONO_PUNTO = ['blue' => 't-blue', 'amber' => 't-amber', 'berry' => 't-berry', 'teal' => 't-teal', 'gray' => 't-gray'];
?>
<header class="page-head">
  <div class="stack g6">
    <span class="eyebrow">Tocá un pedido para ver el detalle, o arrastralo a otra columna. Entregados y cancelados se ven 14 días.</span>
    <h1>Pedidos</h1>
  </div>
  <a href="<?= h(url('/pedidos/nuevo')) ?>" class="btn btn-primary">+ Nuevo pedido</a>
</header>

<div class="aviso err" role="alert" data-tablero-error hidden></div>

<div class="tablero" data-tablero data-accion="<?= h(url('/accion/mover-pedido')) ?>" data-que="el pedido" aria-label="Tablero de pedidos">
  <?php foreach (ESTADO_PEDIDO as $col => [$lab, $plural, $tono]):
    $lista = array_values(array_filter($todos, fn($p) => $p['estado'] === $col)); ?>
    <section class="columna" data-columna="<?= h($col) ?>" data-label="<?= h($lab) ?>" aria-label="<?= h($plural) ?>">
      <header class="columna-head">
        <span class="columna-punto <?= $TONO_PUNTO[$tono] ?? 't-gray' ?>" aria-hidden="true"></span>
        <b><?= h($plural) ?></b>
        <span class="columna-cant" data-cant><?= count($lista) ?></span>
      </header>
      <div class="columna-lista" data-lista>
        <div class="columna-vacia" data-vacia<?= $lista ? ' hidden' : '' ?>>Sin pedidos</div>
        <?php foreach ($lista as $p):
          $pend = in_array($p['estado'], PENDIENTES, true);
          $atrasado = $pend && $p['fecha_entrega'] && $p['fecha_entrega'] < $h;
          $cuando = $p['fecha_entrega'] ? ($pend ? cuando_relativo($p['fecha_entrega'], $h) : fecha_corta($p['fecha_entrega'], false)) : 'Sin fecha';
          if ($p['estado'] === 'entregado' && $p['entregado_at']) $cuando = 'Entregado ' . lower(cuando_corto($p['entregado_at'])); ?>
          <a href="<?= h(url('/pedidos', ['id' => $p['id']])) ?>" class="ficha<?= $s && (int) $s['id'] === (int) $p['id'] ? ' abierta' : '' ?>" data-ficha="<?= (int) $p['id'] ?>" draggable="false">
            <b class="ficha-nombre"><?= h($p['cliente']['nombre']) ?></b>
            <span class="ficha-detalle"><?= h(mb_strimwidth(preg_replace('/\s+/u', ' ', $p['detalle']) ?? '', 0, 90, '…')) ?></span>
            <?php if (destino($p) !== ''): ?><span class="ficha-proxima"><?= h(destino($p)) ?></span><?php endif ?>
            <span class="ficha-pie">
              <span><?= h(pedido_nro((int) $p['id'])) ?></span>
              <span<?= $atrasado ? ' class="ficha-atrasada"' : '' ?>><?= h(($atrasado ? 'Atrasado · ' : '') . $cuando . ($pend && $p['franja'] ? ' · ' . lower($p['franja']) : '')) ?></span>
            </span>
          </a>
        <?php endforeach ?>
      </div>
    </section>
  <?php endforeach ?>
</div>

<?php if ($s): [$lab, , $tono] = estado_p($s['estado']); $cl = $s['cliente']; $sig = SIGUIENTE_PEDIDO[$s['estado']] ?? null; $mapa = link_mapa($cl); ?>
<dialog class="panel-lateral" data-panel data-volver="<?= h(url('/pedidos')) ?>" aria-label="<?= h('Pedido ' . pedido_nro((int) $s['id']) . ' de ' . $cl['nombre']) ?>">
  <div class="panel-cuerpo stack g20">
    <button type="button" class="btn btn-sm panel-cerrar" data-cerrar aria-label="Cerrar">✕</button>
    <div class="stack g8">
      <span class="eyebrow">Pedido <?= h(pedido_nro((int) $s['id'])) ?> · cargado <?= h(lower(cuando_corto($s['created_at']))) ?><?= $s['creado_por'] ? ' por ' . h($s['creado_por']) : '' ?></span>
      <div class="row between start g10" style="flex-wrap: nowrap">
        <h2 style="font-size: 26px"><?= h($cl['nombre']) ?></h2>
        <span class="<?= chip($tono) ?>"><?= h($lab) ?></span>
      </div>
      <span class="muted"><?= h(implode(' · ', array_filter([$cl['contacto'], $cl['telefono']]))) ?></span>
      <a href="<?= h(url('/clientes', ['id' => $cl['id']])) ?>" class="link" style="font-size: 14px">Abrir ficha del cliente</a>
    </div>

    <?php if ($sig): ?>
      <?= form_accion('estado-pedido') ?><?= oculto('pedido_id', $s['id']) . oculto('estado', $sig[0]) ?>
        <button class="btn btn-primary btn-block" style="min-height: 52px; font-size: 16px"><?= h($sig[1]) ?></button>
      </form>
    <?php elseif ($s['estado'] === 'entregado'): ?>
      <div class="aviso ok">Entregado <?= h(lower(cuando_corto((string) $s['entregado_at']))) ?>.</div>
    <?php endif ?>

    <div class="grid-auto" style="--min: 140px; --gap: 16px 20px">
      <div class="kv"><span>Entrega</span><span><?= h(fecha_corta($s['fecha_entrega'], false)) ?><?= $s['franja'] ? ' · ' . h(lower($s['franja'])) : '' ?></span></div>
      <div class="kv"><span>Reparte</span><span><?= h($s['repartidor'] ?: 'Sin asignar') ?></span></div>
      <div class="kv" style="grid-column: 1 / -1"><span>Dónde</span><span><?= h(destino($s) ?: 'Sin dirección cargada') ?><?php if ($mapa && !$s['direccion_entrega']): ?> · <a class="link" href="<?= h($mapa) ?>" target="_blank" rel="noreferrer">Ver en el mapa</a><?php endif ?></span></div>
    </div>
    <div class="stack g8">
      <h3>Qué lleva</h3>
      <p class="caja-texto"><?= h($s['detalle']) ?></p>
    </div>
    <?php if ($s['notas']): ?><div class="stack g8"><h3>Notas</h3><p class="caja-texto"><?= h($s['notas']) ?></p></div><?php endif ?>

    <div class="row g10">
      <?php if ($cl['telefono']): ?>
        <a class="btn btn-wa" style="flex: 1 1 140px" href="https://wa.me/<?= h(wa_numero($cl['telefono'])) ?>" target="_blank" rel="noreferrer">WhatsApp</a>
        <a class="btn" style="flex: 1 1 100px" href="tel:<?= h(preg_replace('/[^\d+]/', '', $cl['telefono'])) ?>">Llamar</a>
      <?php endif ?>
    </div>

    <details class="plegable">
      <summary>Corregir el pedido</summary>
      <?= form_accion('editar-pedido', ' class="stack g12" style="padding-top: 8px"') ?>
        <?= oculto('pedido_id', $s['id']) ?>
        <div class="field"><label for="p-d">Qué lleva</label><textarea id="p-d" name="detalle" rows="5" required><?= h($s['detalle']) ?></textarea></div>
        <div class="grid-auto" style="--min: 150px">
          <div class="field"><label for="p-f">Fecha de entrega</label><input id="p-f" name="fecha_entrega" type="date" value="<?= h($s['fecha_entrega']) ?>"></div>
          <div class="field"><label for="p-fr">Franja</label><select id="p-fr" name="franja"><option value="">Sin definir</option><?php foreach (FRANJAS as $f): ?><option<?= sel($f === $s['franja']) ?>><?= h($f) ?></option><?php endforeach ?></select></div>
          <?= campo_repartidor('p-r', $cfg['repartidores'], $s['repartidor']) ?>
        </div>
        <div class="field"><label for="p-de">Dirección de entrega (si no es la del cliente)</label><input id="p-de" name="direccion_entrega" value="<?= h($s['direccion_entrega']) ?>" placeholder="<?= h(direccion_corta($cl)) ?>"></div>
        <div class="field"><label for="p-n">Notas</label><textarea id="p-n" name="notas" rows="2"><?= h($s['notas']) ?></textarea></div>
        <button class="btn">Guardar cambios</button>
      </form>
    </details>

    <div class="stack g10">
      <h3>Historial</h3>
      <?php if (!$historial): ?><span class="muted">Sin movimientos.</span><?php endif ?>
      <?php foreach ($historial as $x): ?>
        <div class="row g12" style="flex-wrap: nowrap; align-items: baseline">
          <b class="muted" style="flex: 0 0 92px; font-weight: 600"><?= h(cuando_corto($x['cuando'])) ?></b><span><?= h($x['texto']) ?></span>
        </div>
      <?php endforeach ?>
    </div>

    <div class="row g10 center" style="justify-content: center; border-top: 1px solid var(--line); padding-top: 16px">
      <?php if ($s['estado'] === 'cancelado' || $s['estado'] === 'entregado'): ?>
        <?= form_accion('estado-pedido') ?><?= oculto('pedido_id', $s['id']) . oculto('estado', 'nuevo') ?><button class="btn btn-sm">Volver a abrir</button></form>
      <?php else: ?>
        <?= form_accion('estado-pedido', ' data-confirmar="¿Cancelar el pedido ' . h(pedido_nro((int) $s['id'])) . '?"') ?><?= oculto('pedido_id', $s['id']) . oculto('estado', 'cancelado') ?><button class="btn btn-sm">Cancelar pedido</button></form>
      <?php endif ?>
      <?php if (es_admin()): ?>
        <?= form_accion('borrar-pedido', ' data-confirmar="¿Borrar el pedido ' . h(pedido_nro((int) $s['id'])) . '? Se borra con su historial y no se puede deshacer."') ?><?= oculto('pedido_id', $s['id']) ?><button class="btn btn-sm btn-peligro">Borrar</button></form>
      <?php endif ?>
    </div>
  </div>
</dialog>
<?php endif ?>
