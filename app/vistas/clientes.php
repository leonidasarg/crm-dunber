<?php
$titulo = 'Clientes';
$cfg = config();
$clientes = filas('SELECT * FROM crm_clientes ORDER BY nombre, id');
$ultPedido = [];
foreach (filas('SELECT cliente_id, MAX(created_at) ult, COUNT(*) n FROM crm_pedidos WHERE estado <> \'cancelado\' GROUP BY cliente_id') as $r) $ultPedido[$r['cliente_id']] = $r;
$ultConsulta = [];
foreach (filas('SELECT cliente_id, estado FROM crm_consultas ORDER BY created_at, id') as $r) $ultConsulta[$r['cliente_id']] = $r['estado'];
$localidades = array_values(array_unique(array_filter(array_map(fn($c) => trim($c['localidad']), $clientes))));
sort($localidades);
$qtxt = get('q');
$loc = get('localidad');
$tipo = get('tipo');
$qn = normalizar($qtxt);
$qd = preg_replace('/\D/', '', $qtxt);
$lista = [];
foreach ($clientes as $c) {
    if ($loc !== '' && trim($c['localidad']) !== $loc) continue;
    if ($tipo !== '' && $c['tipo_negocio'] !== $tipo) continue;
    if ($qn !== '' || $qd !== '') {
        $okTxt = $qn !== '' && (bool) array_filter([$c['nombre'], $c['contacto'], $c['mail'], $c['direccion'], $c['contacto2_nombre']], fn($x) => str_contains(normalizar($x), $qn));
        $okTel = strlen($qd) >= 3 && (bool) array_filter([$c['telefono'], $c['contacto2_telefono']], fn($x) => str_contains(preg_replace('/\D/', '', $x), $qd));
        if (!$okTxt && !$okTel) continue;
    }
    if (isset($ultPedido[$c['id']])) { $tag = 'Cliente'; $tono = 'teal'; }
    elseif (isset($ultConsulta[$c['id']])) { [$tag, , $tono] = estado_c($ultConsulta[$c['id']]); }
    else { $tag = 'Contacto'; $tono = 'gray'; }
    $lista[] = compact('c', 'tag', 'tono');
}

$selId = id_get() ?: (int) ($lista[0]['c']['id'] ?? 0);
$cli = $selId ? fila('SELECT * FROM crm_clientes WHERE id = ?', [$selId]) : null;
if ($cli) {
    $act = filas('SELECT * FROM crm_actividad WHERE cliente_id = ? ORDER BY cuando DESC, id DESC LIMIT 60', [$selId]);
    $peds = filas('SELECT * FROM crm_pedidos WHERE cliente_id = ? ORDER BY created_at DESC, id DESC', [$selId]);
    $cons = filas('SELECT * FROM crm_consultas WHERE cliente_id = ? ORDER BY created_at DESC, id DESC', [$selId]);
    $docs = filas('SELECT * FROM crm_documentos WHERE cliente_id = ? ORDER BY created_at DESC', [$selId]);
    $entregados = count(array_filter($peds, fn($p) => $p['estado'] === 'entregado'));
    $desde = fecha_de_ts($cli['created_at']);
    $mapa = link_mapa($cli);
    $embebido = mapa_embebido($cli);
}
$campo = fn($id, $name, $label, $value, $type = 'text', $extra = '') => '<div class="field"><label for="' . $id . '">' . h($label) . '</label><input id="' . $id . '" name="' . $name . '" type="' . $type . '" value="' . h($value) . '"' . $extra . '></div>';
$filtros = fn(array $cambios) => url('/clientes', array_merge(['q' => $qtxt, 'localidad' => $loc, 'tipo' => $tipo], $cambios));
?>
<header class="page-head">
  <div class="stack g6">
    <span class="eyebrow">Negocios, contactos, ubicación, pedidos e historial</span>
    <h1>Clientes</h1>
  </div>
  <a href="<?= h(url('/clientes/nuevo')) ?>" class="btn btn-primary">+ Nuevo cliente</a>
</header>
<div class="row g24 start">
  <section class="stack g12" style="flex: 1 1 320px; max-width: 400px; min-width: 0" aria-label="Lista de clientes">
    <form class="stack g10" action="<?= h(url('/clientes')) ?>">
      <div class="field"><label for="buscar">Buscar</label><input id="buscar" name="q" type="search" placeholder="Negocio, contacto, teléfono o calle" value="<?= h($qtxt) ?>"></div>
      <div class="grid-auto" style="--min: 140px; --gap: 10px">
        <div class="field"><label for="f-loc">Localidad</label><select id="f-loc" name="localidad" data-auto-enviar><option value="">Todas</option><?php foreach ($localidades as $l): ?><option<?= sel($l === $loc) ?>><?= h($l) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="f-tipo">Tipo</label><select id="f-tipo" name="tipo" data-auto-enviar><option value="">Todos</option><?php foreach ($cfg['tipos_negocio'] as $t): ?><option<?= sel($t === $tipo) ?>><?= h($t) ?></option><?php endforeach ?></select></div>
      </div>
      <noscript><button class="btn">Filtrar</button></noscript>
    </form>
    <?php if ($qtxt !== ''): ?>
      <a href="<?= h(url('/clientes/nuevo', [preg_match('/^[\d\s+()-]+$/', $qtxt) ? 'telefono' : 'nombre' => $qtxt])) ?>" class="card row center g10" style="padding: 12px 16px; border-radius: 14px; border-style: dashed; color: var(--berry); font-weight: 600">
        + Crear cliente nuevo “<?= h($qtxt) ?>”
      </a>
    <?php endif ?>
    <span class="muted" style="font-size: 13px"><?= count($lista) ?> de <?= count($clientes) ?> clientes</span>
    <?php if (!$lista): ?><div class="empty"><?= $qtxt !== '' || $loc !== '' || $tipo !== '' ? 'No hay clientes con ese filtro.' : 'Todavía no hay clientes.' ?></div><?php endif ?>
    <div class="stack g10 lista-clientes">
    <?php foreach ($lista as ['c' => $c, 'tag' => $tag, 'tono' => $tono]): $on = (int) $c['id'] === $selId; ?>
      <a href="<?= h($filtros(['id' => $c['id']])) ?>" class="card stack g6 cliente-item"<?= $on ? ' aria-current="true"' : '' ?>>
        <span class="row between center g8" style="flex-wrap: nowrap"><b style="font-size: 16px"><?= h($c['nombre']) ?></b><span class="<?= chip($tono) ?>"><?= h($tag) ?></span></span>
        <span class="muted" style="font-size: 13.5px"><?= h(implode(' · ', array_filter([$c['tipo_negocio'], $c['localidad'], $c['telefono']])) ?: 'Sin datos') ?></span>
      </a>
    <?php endforeach ?>
    </div>
  </section>

  <?php if ($cli): ?>
  <section class="stack g20" style="flex: 3 1 560px; min-width: 0" aria-label="Ficha del cliente">
    <?= form_accion('guardar-cliente', ' class="card pad-lg stack g24"') ?>
      <?= oculto('cliente_id', $cli['id']) ?>
      <div class="row between start g16">
        <div class="row center g16" style="flex-wrap: nowrap">
          <div class="avatar"><?= h(iniciales($cli['nombre'])) ?></div>
          <div class="stack" style="gap: 4px">
            <h2 style="font-size: 28px"><?= h($cli['nombre']) ?></h2>
            <span class="muted"><?= h(implode(' · ', array_filter([$cli['tipo_negocio'], $entregados ? $entregados . ($entregados === 1 ? ' pedido entregado' : ' pedidos entregados') : '', $desde ? 'cliente desde ' . MESES_LARGO[(int) substr($desde, 5, 2) - 1] . ' de ' . substr($desde, 0, 4) : '']))) ?></span>
          </div>
        </div>
        <div class="row g10">
          <?php if ($cli['telefono']): ?><a class="btn btn-wa" href="https://wa.me/<?= h(wa_numero($cli['telefono'])) ?>" target="_blank" rel="noreferrer">WhatsApp</a><?php endif ?>
          <a href="<?= h(url('/pedidos/nuevo', ['cliente' => $cli['id']])) ?>" class="btn btn-primary">+ Nuevo pedido</a>
        </div>
      </div>
      <?php if (get('guardado')): ?><div class="aviso ok">Cambios guardados.</div><?php endif ?>
      <div class="grid-auto" style="--min: 300px; --gap: 28px">
        <div class="stack g12">
          <h3>Negocio y contacto</h3>
          <?= $campo('p-nom', 'nombre', 'Nombre del negocio', $cli['nombre'], 'text', ' required') ?>
          <?= campo_lista_otro('p-tipo', 'tipo_negocio', 'Tipo de negocio', $cfg['tipos_negocio'], $cli['tipo_negocio'], 'Ej.: Club, Distribuidor') ?>
          <?= $campo('p-con', 'contacto', 'Persona de contacto', $cli['contacto']) ?>
          <?= $campo('p-tel', 'telefono', 'Teléfono', $cli['telefono'], 'tel') ?>
          <?= $campo('p-mail', 'mail', 'Mail', $cli['mail'], 'email') ?>
        </div>
        <div class="stack g12">
          <h3>Ubicación</h3>
          <?= $campo('p-dir', 'direccion', 'Dirección', $cli['direccion'], 'text', ' placeholder="Calle y número"') ?>
          <div class="grid-auto" style="--min: 140px; --gap: 12px">
            <?= $campo('p-loc', 'localidad', 'Localidad', $cli['localidad'], 'text', ' list="localidades"') ?>
            <?= $campo('p-prov', 'provincia', 'Provincia', $cli['provincia']) ?>
          </div>
          <?= $campo('p-map', 'mapa_url', 'Link de Google Maps (opcional)', $cli['mapa_url'], 'url', ' placeholder="https://maps.app.goo.gl/..."') ?>
          <?php if ($mapa): ?><a href="<?= h($mapa) ?>" target="_blank" rel="noreferrer" class="link" style="font-size: 14px">Abrir en Google Maps ↗</a><?php endif ?>
        </div>
      </div>
      <details class="plegable"<?= $cli['contacto2_nombre'] || $cli['contacto2_telefono'] ? ' open' : '' ?>>
        <summary>Otro contacto del negocio</summary>
        <div class="grid-auto" style="padding-top: 8px">
          <?= $campo('s-nom', 'contacto2_nombre', 'Nombre y rol', $cli['contacto2_nombre'], 'text', ' placeholder="Ej.: Juan, encargado"') ?>
          <?= $campo('s-tel', 'contacto2_telefono', 'Teléfono', $cli['contacto2_telefono'], 'tel') ?>
          <?= $campo('s-mail', 'contacto2_mail', 'Mail', $cli['contacto2_mail'], 'email') ?>
        </div>
      </details>
      <div class="field"><label for="notas">Notas sobre el cliente</label><textarea id="notas" name="notas" rows="3" placeholder="Horarios para recibir, qué marcas vende, cómo paga..."><?= h($cli['notas']) ?></textarea></div>
      <div class="row" style="justify-content: flex-end"><button class="btn btn-dark">Guardar cambios</button></div>
    </form>
    <datalist id="localidades"><?php foreach (array_unique([...$localidades, 'Chepes', 'Chamical', 'Villa Unión', 'Milagro']) as $l): ?><option value="<?= h($l) ?>"><?php endforeach ?></datalist>

    <?php if ($embebido): ?>
    <div class="card mapa" style="padding: 0; overflow: hidden">
      <iframe title="Mapa de <?= h($cli['nombre']) ?>" src="<?= h($embebido) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
    <?php endif ?>

    <div class="row g20 start">
      <div class="card pad-lg stack g16" style="flex: 1.3 1 360px; min-width: 0">
        <h2>Historial</h2>
        <?= form_accion('agregar-nota', ' class="row g10" style="flex-wrap: nowrap"') ?>
          <?= oculto('cliente_id', $cli['id']) ?>
          <input name="texto" placeholder="Agregar una nota o llamada" aria-label="Nueva nota">
          <button class="btn">Agregar</button>
        </form>
        <?php if (!$act): ?><span class="muted">Sin movimientos.</span><?php endif ?>
        <?php foreach ($act as $a): ?>
          <div class="row g12" style="flex-wrap: nowrap; align-items: baseline">
            <b class="muted" style="flex: 0 0 62px; font-weight: 600"><?= h(preg_replace('/^\S+ /u', '', fecha_corta(fecha_de_ts($a['cuando']), false))) ?></b><span style="line-height: 1.4"><?= h($a['texto']) ?></span>
          </div>
        <?php endforeach ?>
      </div>
      <div class="stack g20" style="flex: 1 1 280px; min-width: 0">
        <div class="card pad-lg stack g12">
          <h2>Pedidos</h2>
          <?php foreach (array_slice($peds, 0, 8) as $p): [$pl, , $pt] = estado_p($p['estado']); ?>
            <a href="<?= h(url('/pedidos', ['id' => $p['id']])) ?>" class="row between center g10" style="min-height: 40px; flex-wrap: nowrap"><b style="font-weight: 600"><?= h(pedido_nro((int) $p['id'])) ?></b><span class="row center g8"><span class="muted" style="font-size: 13px"><?= h(fecha_corta($p['fecha_entrega'], false)) ?></span><span class="<?= chip($pt) ?>"><?= h($pl) ?></span></span></a>
          <?php endforeach ?>
          <?php if (!$peds): ?><span class="muted">Todavía no hizo pedidos.</span><?php endif ?>
          <a href="<?= h(url('/pedidos/nuevo', ['cliente' => $cli['id']])) ?>" class="link" style="font-size: 14px">+ Cargar pedido</a>
        </div>
        <div class="card pad-lg stack g12">
          <h2>Consultas</h2>
          <?php foreach ($cons as $x): [$cl2, , $ct] = estado_c($x['estado']); ?>
            <a href="<?= h(url('/consultas', ['id' => $x['id']])) ?>" class="row between center g10" style="min-height: 40px; flex-wrap: nowrap"><span><?= h($x['interes'] ?: 'Consulta') ?> <span class="muted" style="font-size: 13px">· <?= h(ddmm($x['created_at'])) ?></span></span><span class="<?= chip($ct) ?>"><?= h($cl2) ?></span></a>
          <?php endforeach ?>
          <?php if (!$cons): ?><span class="muted">Sin consultas.</span><?php endif ?>
          <a href="<?= h(url('/consultas/nueva', ['cliente' => $cli['id']])) ?>" class="link" style="font-size: 14px">+ Cargar una consulta</a>
        </div>
        <div class="card pad-lg stack g12">
          <h2>Documentos</h2>
          <?php if (!$docs): ?><span class="muted">Sin documentos.</span><?php endif ?>
          <?php foreach ($docs as $d): ?>
            <div class="row between center g10" style="min-height: 44px; flex-wrap: nowrap">
              <a href="<?= h(url('/documentos/' . $d['id'])) ?>" target="_blank" rel="noreferrer" style="font-weight: 600"><?= h($d['nombre']) ?></a>
              <span class="row center g8"><span class="muted" style="font-size: 13px"><?= h(ddmm($d['created_at'])) ?></span>
                <?= form_accion('borrar-documento', ' data-confirmar="¿Borrar este documento?"') ?><?= oculto('documento_id', $d['id']) ?><button class="btn btn-sm" aria-label="Borrar <?= h($d['nombre']) ?>">✕</button></form></span>
            </div>
          <?php endforeach ?>
          <details class="plegable">
            <summary>Cargar documento</summary>
            <?= form_accion('subir-documento', ' class="stack g10" enctype="multipart/form-data"') ?>
              <?= oculto('cliente_id', $cli['id']) ?>
              <div class="field"><label for="cd-n">Nombre</label><input id="cd-n" name="nombre" placeholder="Ej.: Constancia de AFIP"></div>
              <div class="field"><label for="cd-a">Archivo</label><input id="cd-a" name="archivo" type="file" required style="padding-top: 10px"></div>
              <button class="btn">Subir</button>
            </form>
          </details>
        </div>
        <?php if (es_admin()): ?>
          <?= form_accion('borrar-cliente', ' style="align-self: center" data-confirmar="¿Borrar a ' . h($cli['nombre']) . '? Se borran también sus consultas, pedidos, documentos e historial, y no se puede deshacer."') ?>
            <?= oculto('cliente_id', $cli['id']) ?><button class="btn btn-sm btn-peligro">Borrar cliente</button>
          </form>
        <?php endif ?>
      </div>
    </div>
  </section>
  <?php else: ?><div class="empty" style="flex: 3 1 560px">Elegí un cliente de la lista o creá uno nuevo.</div><?php endif ?>
</div>
