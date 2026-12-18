<?php
$titulo = 'Inicio';
$h = hoy();
$manana = sumar_dias($h, 1);
$consultas = consultas_todas();
$pedidos = pedidos_tablero(0);
$alertas = calcular_alertas($consultas, $pedidos, $h);
$pendientes = array_values(array_filter($pedidos, fn($p) => in_array($p['estado'], PENDIENTES, true)));
$entregas = array_values(array_filter($pendientes, fn($p) => $p['fecha_entrega'] && $p['fecha_entrega'] <= $manana));
$paraHoy = count(array_filter($pendientes, fn($p) => $p['fecha_entrega'] && $p['fecha_entrega'] <= $h));
$enReparto = count(array_filter($pendientes, fn($p) => $p['estado'] === 'en_reparto'));
$mesDesde = substr($h, 0, 7) . '-01 00:00:00';
$entregadosMes = (int) valor("SELECT COUNT(*) FROM crm_pedidos WHERE estado = 'entregado' AND entregado_at >= ?", [$mesDesde]);
$sinResp = array_values(array_filter($consultas, fn($c) => $c['estado'] === 'nueva'));
usort($sinResp, fn($a, $b) => strcmp($a['created_at'], $b['created_at']));
$retomar = array_values(array_filter($consultas, fn($c) => es_activa($c) && $c['estado'] !== 'nueva'));
usort($retomar, fn($a, $b) => strcmp($a['ultimo_contacto'] ?? $a['created_at'], $b['ultimo_contacto'] ?? $b['created_at']));
$retomar = array_slice($retomar, 0, 4);
$plural = fn(int $n, string $uno, string $varios) => $n . ' ' . ($n === 1 ? $uno : $varios);
$tarjeta = fn(string $titulo, string $cifra, string $sub, string $href, bool $alerta = false) =>
    '<a href="' . h($href) . '" class="card stack g8 tarjeta-num' . ($alerta ? ' alerta' : '') . '">'
    . '<span class="kv"><span>' . h($titulo) . '</span></span>'
    . '<span class="cifra">' . h($cifra) . '</span>'
    . '<span class="muted" style="font-size: 13.5px">' . h($sub) . '</span></a>';
?>
<header class="page-head">
  <div class="stack g6">
    <span class="eyebrow"><?= h(capitalizar(fecha_larga($h))) ?></span>
    <h1><?= h(saludo()) ?>, <?= h(explode(' ', mi_nombre())[0]) ?></h1>
  </div>
  <div class="row g12">
    <a href="<?= h(url('/consultas/nueva')) ?>" class="btn">+ Cargar consulta</a>
    <a href="<?= h(url('/pedidos/nuevo')) ?>" class="btn btn-primary">+ Nuevo pedido</a>
  </div>
</header>

<section class="grid-auto" style="--min: 170px; --gap: 12px" aria-label="Resumen">
  <?= $tarjeta('Consultas sin responder', (string) count($sinResp), $sinResp ? 'La más vieja entró ' . lower(hace_cuanto($sinResp[0]['created_at'])) : 'Todas respondidas', url('/consultas'), (bool) $sinResp) ?>
  <?= $tarjeta('Para entregar hoy', (string) $paraHoy, $plural(count($pendientes), 'pedido pendiente en total', 'pedidos pendientes en total'), url('/pedidos')) ?>
  <?= $tarjeta('En reparto', (string) $enReparto, $enReparto ? 'Salieron y falta confirmar la entrega' : 'Nada en la calle ahora', url('/pedidos')) ?>
  <?= $tarjeta('Entregados este mes', (string) $entregadosMes, capitalizar(MESES_LARGO[(int) substr($h, 5, 2) - 1]) . ' ' . substr($h, 0, 4), url('/pedidos')) ?>
</section>

<section class="stack g16" aria-labelledby="h-ent">
  <div class="row between center g12">
    <h2 id="h-ent">Entregas de hoy y mañana</h2>
    <a href="<?= h(url('/pedidos')) ?>" class="link">Ver pedidos</a>
  </div>
  <?php if (!$entregas): ?><div class="empty">No hay entregas pendientes para hoy ni mañana.</div><?php else: ?>
  <div class="grid-auto" style="--min: 280px; --gap: 16px">
    <?php foreach ($entregas as $p):
      [$lab, , $tono] = estado_p($p['estado']);
      $atrasado = $p['fecha_entrega'] < $h; ?>
      <a href="<?= h(url('/pedidos', ['id' => $p['id']])) ?>" class="card stack g10" style="padding: 20px 22px">
        <div class="row between center g8">
          <span class="<?= chip($atrasado ? 'berry' : ($p['fecha_entrega'] === $h ? 'amber' : 'gray')) ?>"><?= h($atrasado ? 'Atrasado' : cuando_relativo($p['fecha_entrega'], $h)) ?><?= $p['franja'] ? ' · ' . h(lower($p['franja'])) : '' ?></span>
          <span class="<?= chip($tono) ?>"><?= h($lab) ?></span>
        </div>
        <b style="font-size: 18px; line-height: 1.2"><?= h($p['cliente']['nombre']) ?></b>
        <span class="muted" style="font-size: 14px"><?= h(destino($p) ?: 'Sin dirección cargada') ?></span>
        <span style="font-size: 14px; white-space: pre-line; line-height: 1.4"><?= h(mb_strimwidth($p['detalle'], 0, 140, '…')) ?></span>
        <span class="muted" style="font-size: 13px">Pedido <?= h(pedido_nro((int) $p['id'])) ?><?= $p['repartidor'] ? ' · reparte ' . h($p['repartidor']) : '' ?></span>
      </a>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>

<div class="row g24 start">
  <section class="stack g16" style="flex: 1.3 1 420px; min-width: 0" aria-labelledby="h-al">
    <h2 id="h-al">Para hacer hoy</h2>
    <?php if (!$alertas): ?><div class="empty">Nada pendiente por ahora.</div><?php else: ?>
    <div class="card" style="padding: 0">
      <?php foreach (array_slice($alertas, 0, 10) as $a): ?>
        <a href="<?= h($a['href']) ?>" class="list-link">
          <span class="<?= chip($a['tono']) ?>" style="min-width: 124px; text-align: center"><?= h($a['tipo']) ?></span>
          <span class="stack" style="flex: 1; min-width: 0; gap: 2px">
            <b style="font-weight: 600"><?= h($a['texto']) ?></b>
            <span class="muted" style="font-size: 13.5px"><?= h($a['sub']) ?></span>
          </span>
        </a>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </section>
  <section class="stack g16" style="flex: 1 1 340px; min-width: 0" aria-labelledby="h-re">
    <div class="row between center g12">
      <h2 id="h-re">Para retomar</h2>
      <a href="<?= h(url('/consultas')) ?>" class="link">Ver consultas</a>
    </div>
    <?php if (!$retomar): ?><div class="empty">No hay consultas en curso.</div><?php else: ?>
    <div class="stack g12">
      <?php foreach ($retomar as $c):
        [$lab, , $tono] = estado_c($c['estado']);
        $atrasada = $c['ultimo_contacto'] ? dias_entre(fecha_de_ts($c['ultimo_contacto']), $h) >= 3 : true; ?>
        <a href="<?= h(url('/consultas', ['id' => $c['id']])) ?>" class="card stack g8" style="padding: 18px 20px; border-radius: 14px">
          <div class="row between center g8"><b style="font-size: 16px"><?= h($c['cliente']['nombre']) ?></b><span class="<?= chip($tono) ?>"><?= h($lab) ?></span></div>
          <span class="muted"><?= h(implode(' · ', array_filter([$c['interes'], $c['cliente']['tipo_negocio'], $c['cliente']['localidad']]))) ?></span>
          <span style="font-size: 13.5px; font-weight: 600; color: <?= $atrasada ? 'var(--aviso)' : 'var(--muted)' ?>">
            <?= h($c['ultimo_contacto'] ? 'Último contacto: ' . lower(hace_cuanto($c['ultimo_contacto'])) : 'Sin contacto todavía') ?>
          </span>
        </a>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </section>
</div>
