<?php
$titulo = 'Nuevo pedido';
$cfg = config();
$consulta = id_get('consulta') ? fila('SELECT * FROM crm_consultas WHERE id = ?', [id_get('consulta')]) : null;
$clienteId = $consulta ? (int) $consulta['cliente_id'] : id_get('cliente');
$inicial = $clienteId ? fila('SELECT * FROM crm_clientes WHERE id = ?', [$clienteId]) : null;
$volver = $consulta ? url('/consultas', ['id' => $consulta['id']]) : ($inicial ? url('/clientes', ['id' => $inicial['id']]) : url('/pedidos'));
?>
<header class="page-head">
  <div class="stack g6">
    <a href="<?= h($volver) ?>" class="eyebrow">← <?= $consulta ? 'Consulta' : ($inicial ? 'Cliente' : 'Pedidos') ?></a>
    <h1>Nuevo pedido</h1>
  </div>
</header>
<?php if ($consulta): ?><div class="aviso" style="max-width: 860px">Viene de la consulta de <?= h($inicial['nombre'] ?? '') ?><?= $consulta['interes'] ? ' (' . h(lower($consulta['interes'])) . ')' : '' ?>. Al guardar, la consulta pasa a “ganada”.</div><?php endif ?>
<?= form_accion('crear-pedido', ' class="stack g20" style="max-width: 860px"') ?>
  <?= $consulta ? oculto('consulta_id', $consulta['id']) : '' ?>
  <section class="card pad-lg stack g16">
    <h2>Cliente</h2>
    <?= buscador_cliente($inicial, !$consulta) ?>
  </section>
  <section class="card pad-lg stack g16">
    <h2>Qué lleva</h2>
    <div class="field"><label for="detalle">Productos y cantidades</label>
      <textarea id="detalle" name="detalle" rows="6" required placeholder="Ej.:&#10;10 packs Coca-Cola 2,25 L&#10;5 cajones Quilmes 1 L&#10;3 packs agua 500 ml"></textarea>
      <span class="muted" style="font-size: 13px">Un producto por línea. Los precios y descuentos siguen en el sistema de facturación.</span></div>
  </section>
  <section class="card pad-lg stack g16">
    <h2>Entrega</h2>
    <div class="grid-auto">
      <div class="field"><label for="fecha_entrega">Fecha</label><input id="fecha_entrega" name="fecha_entrega" type="date" value="<?= h(sumar_dias(hoy(), 1)) ?>"></div>
      <div class="field"><label for="franja">Franja</label><select id="franja" name="franja"><option value="">Sin definir</option><?php foreach (FRANJAS as $f): ?><option><?= h($f) ?></option><?php endforeach ?></select></div>
      <?= campo_repartidor('repartidor', $cfg['repartidores']) ?>
    </div>
    <div class="field"><label for="direccion_entrega">Dirección de entrega</label><input id="direccion_entrega" name="direccion_entrega" placeholder="Dejala vacía si es la dirección del cliente"></div>
    <div class="field"><label for="notas">Notas para el reparto</label><textarea id="notas" name="notas" rows="2" placeholder="Ej.: entrar por el portón de atrás, cobrar en efectivo"></textarea></div>
  </section>
  <div class="row g12"><button class="btn btn-primary">Guardar pedido</button><a href="<?= h($volver) ?>" class="btn">Cancelar</a></div>
</form>
