<?php
$titulo = 'Consultas';
$todas = consultas_todas();
$cfg = config();
$s = null;
foreach ($todas as $c) if ((int) $c['id'] === id_get()) $s = $c;
$historial = $s ? filas('SELECT * FROM crm_actividad WHERE consulta_id = ? ORDER BY cuando DESC, id DESC', [$s['id']]) : [];
$pedidosCli = $s ? filas('SELECT id, estado, fecha_entrega FROM crm_pedidos WHERE cliente_id = ? ORDER BY id DESC LIMIT 5', [$s['cliente_id']]) : [];
$h = hoy();
$TONO_PUNTO = ['blue' => 't-blue', 'amber' => 't-amber', 'berry' => 't-berry', 'teal' => 't-teal', 'gray' => 't-gray'];
?>
<header class="page-head">
  <div class="stack g6">
    <span class="eyebrow">Tocá una ficha para ver el detalle, o arrastrala a otra columna para cambiarle el estado</span>
    <h1>Consultas</h1>
  </div>
  <a href="<?= h(url('/consultas/nueva')) ?>" class="btn btn-primary">+ Cargar consulta</a>
</header>

<div class="aviso err" role="alert" data-tablero-error hidden></div>

<div class="tablero" data-tablero data-accion="<?= h(url('/accion/mover-consulta')) ?>" data-que="la consulta" aria-label="Tablero de consultas">
  <?php foreach (ESTADO_CONSULTA as $col => [$lab, $plural, $tono]):
    $lista = array_values(array_filter($todas, fn($c) => $c['estado'] === $col)); ?>
    <section class="columna" data-columna="<?= h($col) ?>" data-label="<?= h($lab) ?>" aria-label="<?= h($plural) ?>">
      <header class="columna-head">
        <span class="columna-punto <?= $TONO_PUNTO[$tono] ?? 't-gray' ?>" aria-hidden="true"></span>
        <b><?= h($plural) ?></b>
        <span class="columna-cant" data-cant><?= count($lista) ?></span>
      </header>
      <div class="columna-lista" data-lista>
        <div class="columna-vacia" data-vacia<?= $lista ? ' hidden' : '' ?>>Sin consultas</div>
        <?php foreach ($lista as $c):
          $abierta = in_array($c['estado'], ACTIVAS, true);
          $sinResponder = $c['estado'] === 'nueva';
          $atrasada = $abierta && ($sinResponder || ($c['ultimo_contacto'] ? dias_entre(fecha_de_ts($c['ultimo_contacto']), $h) >= 3 : true));
          $detalle = implode(' · ', array_filter([$c['interes'], $c['cliente']['tipo_negocio'], $c['cliente']['localidad']])); ?>
          <a href="<?= h(url('/consultas', ['id' => $c['id']])) ?>" class="ficha<?= $s && (int) $s['id'] === (int) $c['id'] ? ' abierta' : '' ?>"
            data-ficha="<?= (int) $c['id'] ?>" draggable="false">
            <b class="ficha-nombre"><?= h($c['cliente']['nombre']) ?></b>
            <?php if ($detalle !== ''): ?><span class="ficha-detalle"><?= h($detalle) ?></span><?php endif ?>
            <?php if ($abierta && $c['proxima_accion']): ?><span class="ficha-proxima">→ <?= h($c['proxima_accion']) ?></span><?php endif ?>
            <span class="ficha-pie">
              <span><?= h(origen_txt($c['origen'])) ?></span>
              <span<?= $atrasada ? ' class="ficha-atrasada"' : '' ?>><?= h($sinResponder ? hace_cuanto($c['created_at']) . ', sin responder' : ($c['ultimo_contacto'] ? hace_cuanto($c['ultimo_contacto']) : 'Sin contacto')) ?></span>
            </span>
          </a>
        <?php endforeach ?>
      </div>
    </section>
  <?php endforeach ?>
</div>

<?php if ($s): [$lab, , $tono] = estado_c($s['estado']); $cl = $s['cliente']; ?>
<dialog class="panel-lateral" data-panel data-volver="<?= h(url('/consultas')) ?>" aria-label="<?= h('Consulta de ' . $cl['nombre']) ?>">
  <div class="panel-cuerpo stack g20">
    <button type="button" class="btn btn-sm panel-cerrar" data-cerrar aria-label="Cerrar">✕</button>
  <div class="stack g8">
    <div class="row between start g10" style="flex-wrap: nowrap">
      <h2 style="font-size: 26px"><?= h($cl['nombre']) ?></h2>
      <span class="<?= chip($tono) ?>"><?= h($lab) ?></span>
    </div>
    <span class="muted"><?= h(implode(' · ', array_filter([$cl['contacto'], $cl['telefono'], $cl['mail']]))) ?></span>
    <a href="<?= h(url('/clientes', ['id' => $s['cliente_id']])) ?>" class="link" style="font-size: 14px">Abrir ficha del cliente</a>
  </div>
  <div class="grid-auto" style="--min: 140px; --gap: 16px 20px">
    <div class="kv"><span>Le interesa</span><span><?= h($s['interes'] ?: 'Sin definir') ?></span></div>
    <div class="kv"><span>Tipo de negocio</span><span><?= h($cl['tipo_negocio'] ?: 'Sin definir') ?></span></div>
    <div class="kv"><span>Ubicación</span><span><?php $mapa = link_mapa($cl); ?><?= $mapa ? '<a class="link" href="' . h($mapa) . '" target="_blank" rel="noreferrer">' . h(direccion_corta($cl)) . '</a>' : 'Sin cargar' ?></span></div>
    <div class="kv"><span>Llegó por</span><span><?= h(origen_txt($s['origen'])) ?></span></div>
    <?php if (!empty($s['pagina'])): ?><div class="kv"><span>Página</span><span><?= h($s['pagina']) ?></span></div><?php endif ?>
    <?php if (!empty($s['campania'])): ?><div class="kv"><span>Campaña</span><span><?= h($s['campania']) ?></span></div><?php endif ?>
  </div>
  <?php if ($s['estado'] === 'perdida' && $s['motivo_perdida']): ?><div class="aviso">Se perdió: <?= h($s['motivo_perdida']) ?></div><?php endif ?>
  <details class="plegable">
    <summary>Corregir datos de la consulta</summary>
    <?= form_accion('editar-consulta', ' class="stack g12" style="padding-top: 8px"') ?>
      <?= oculto('consulta_id', $s['id']) ?>
      <div class="grid-auto" style="--min: 150px">
        <?= campo_lista_otro('e-t', 'interes', 'Le interesa', $cfg['intereses'], $s['interes'], 'Ej.: energizantes') ?>
        <div class="field"><label for="e-o">Llegó por</label><select id="e-o" name="origen"><?= opciones_origen($s['origen']) ?></select></div>
      </div>
      <div class="field"><label for="e-m">Mensaje o notas</label><textarea id="e-m" name="mensaje" rows="3"><?= h($s['mensaje']) ?></textarea></div>
      <button class="btn">Guardar</button>
    </form>
  </details>
  <?php if ($s['mensaje']): ?>
    <div class="stack g8">
      <h3>Mensaje</h3>
      <p style="margin: 0; line-height: 1.55; background: var(--bg); border-radius: 12px; padding: 16px 18px; white-space: pre-wrap"><?= h($s['mensaje']) ?></p>
    </div>
  <?php endif ?>
  <div class="stack g10">
    <h3>Historial</h3>
    <?php if (!$historial): ?><span class="muted">Sin movimientos.</span><?php endif ?>
    <?php foreach ($historial as $x): ?>
      <div class="row g12" style="flex-wrap: nowrap; align-items: baseline">
        <b class="muted" style="flex: 0 0 92px; font-weight: 600"><?= h(cuando_corto($x['cuando'])) ?></b><span><?= h($x['texto']) ?></span>
      </div>
    <?php endforeach ?>
  </div>
  <?php if ($s['proxima_accion']): ?><div class="aviso">Próxima acción<?= $s['proxima_fecha'] ? ' (' . h(fecha_corta($s['proxima_fecha'], false)) . ')' : '' ?>: <?= h($s['proxima_accion']) ?></div><?php endif ?>
  <div class="row g10">
    <?php if ($cl['telefono']): ?>
      <a class="btn btn-wa" style="flex: 1 1 140px" href="https://wa.me/<?= h(wa_numero($cl['telefono'])) ?>" target="_blank" rel="noreferrer">WhatsApp</a>
      <a class="btn" style="flex: 1 1 100px" href="tel:<?= h(preg_replace('/[^\d+]/', '', $cl['telefono'])) ?>">Llamar</a>
    <?php endif ?>
    <?php if ($cl['mail']): ?><a class="btn" style="flex: 1 1 100px" href="mailto:<?= h($cl['mail']) ?>">Mail</a><?php endif ?>
  </div>

  <?= form_accion('registrar-contacto', ' class="stack g12" style="border-top: 1px solid #ececee; padding-top: 18px"') ?>
    <h3>Registrar contacto</h3>
    <?= oculto('consulta_id', $s['id']) ?>
    <div class="field"><label for="r-t">Qué pasó</label><input id="r-t" name="texto" placeholder="Ej.: le pasé la lista por WhatsApp, quedó en hacer el pedido el lunes"></div>
    <div class="grid-auto" style="--min: 150px">
      <div class="field"><label for="r-e">Estado</label>
        <select id="r-e" name="estado" data-estado-consulta>
          <?php $def = $s['estado'] === 'nueva' ? 'contactada' : $s['estado'];
          foreach (ESTADO_CONSULTA as $k => [$l]): ?><option value="<?= $k ?>"<?= sel($k === $def) ?>><?= h($l) ?></option><?php endforeach ?>
        </select></div>
      <div class="field" data-motivo<?= $s['estado'] === 'perdida' ? '' : ' hidden' ?>><label for="r-mp">Por qué se perdió</label><input id="r-mp" name="motivo_perdida" value="<?= h($s['motivo_perdida']) ?>" placeholder="Ej.: le compra a otro distribuidor"></div>
      <div class="field"><label for="r-f">Próximo contacto</label><input id="r-f" name="proxima_fecha" type="date" value="<?= h($s['proxima_fecha']) ?>"></div>
    </div>
    <div class="field"><label for="r-a">Próxima acción</label><input id="r-a" name="proxima_accion" value="<?= h($s['proxima_accion']) ?>"></div>
    <button class="btn btn-dark">Guardar</button>
  </form>

  <a href="<?= h(url('/pedidos/nuevo', ['consulta' => $s['id']])) ?>" class="btn btn-primary btn-block" style="min-height: 50px">Cargar pedido</a>
  <?php if ($pedidosCli): ?>
    <div class="stack g6">
      <h3>Pedidos de este cliente</h3>
      <?php foreach ($pedidosCli as $pc): [$pl, , $pt] = estado_p($pc['estado']); ?>
        <a href="<?= h(url('/pedidos', ['id' => $pc['id']])) ?>" class="row between center g8" style="min-height: 36px"><b style="font-weight: 600">Pedido <?= h(pedido_nro((int) $pc['id'])) ?></b><span class="row center g8"><span class="muted" style="font-size: 13px"><?= h(fecha_corta($pc['fecha_entrega'], false)) ?></span><span class="<?= chip($pt) ?>"><?= h($pl) ?></span></span></a>
      <?php endforeach ?>
    </div>
  <?php endif ?>
  <?php if (es_admin()): ?>
  <?= form_accion('borrar-consulta', ' style="align-self: center" data-confirmar="¿Borrar la consulta de ' . h($cl['nombre']) . '? Se borra con su historial y no se puede deshacer."') ?>
    <?= oculto('consulta_id', $s['id']) ?>
    <button class="btn btn-sm btn-peligro">Borrar consulta</button>
  </form><?php endif ?>
  </div>
</dialog>
<?php endif ?>
