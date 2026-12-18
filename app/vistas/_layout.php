<?php
/** @var string $contenido @var string $ruta @var string $titulo */
$nuevas = (int) valor("SELECT COUNT(*) FROM crm_consultas WHERE estado = 'nueva'");
$pedNuevos = (int) valor("SELECT COUNT(*) FROM crm_pedidos WHERE estado = 'nuevo'");
$empresa = config()['nombre_empresa'] ?: MARCA['nombre'];
$I = [
    'inicio' => '<path d="M3 11l9-8 9 8" /><path d="M5 10v10h14V10" />',
    'consultas' => '<path d="M4 5h16v11H9l-5 4z" />',
    'pedidos' => '<path d="M3 7l9-4 9 4-9 4z" /><path d="M3 7v10l9 4 9-4V7" /><path d="M12 11v10" />',
    'clientes' => '<path d="M3 9l1.5-5h15L21 9" /><path d="M4 9v11h16V9" /><path d="M3 9h18" /><path d="M9 20v-6h6v6" />',
    'configuracion' => '<circle cx="12" cy="12" r="3" /><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1" />',
    'salir' => '<path d="M15 4h4v16h-4" /><path d="M10 8l-4 4 4 4M6 12h10" />',
];
$icono = fn(string $k) => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $I[$k] . '</svg>';
$items = [
    ['/', 'Inicio', 'inicio', 0, ''], ['/consultas', 'Consultas', 'consultas', $nuevas, 'consultas nuevas'], ['/pedidos', 'Pedidos', 'pedidos', $pedNuevos, 'pedidos sin preparar'],
    ['/clientes', 'Clientes', 'clientes', 0, ''], ['/configuracion', es_admin() ? 'Configuración' : 'Mi usuario', 'configuracion', 0, ''],
];
$seccion = '/' . explode('/', trim($ruta, '/'))[0];
$activo = fn(string $href) => $href === '/' ? $ruta === '/' : $seccion === $href;
$error = error_flash();
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= h(($titulo ? "$titulo · " : '') . MARCA['nombre'] . ' · CRM') ?></title>
  <link rel="icon" href="<?= h(asset('favicon.png')) ?>" type="image/png">
  <link rel="apple-touch-icon" href="<?= h(asset('apple-icon.png')) ?>">
  <link rel="stylesheet" href="<?= h(asset('sistema.css')) ?>">
  <script>window.CSRF = <?= json_encode(csrf()) ?>; window.BASE = <?= json_encode(base_url()) ?>;</script>
  <script src="<?= h(asset('sistema.js')) ?>" defer></script>
</head>
<body>
<div class="app">
  <nav class="side" aria-label="Principal" data-menu>
    <div class="side-top">
      <a href="<?= h(url('/')) ?>" class="brand" aria-label="<?= h($empresa) ?>, inicio">
        <img src="<?= h(asset(MARCA['logoOscuro'])) ?>" alt="<?= h(MARCA['nombre']) ?>" width="150" height="68">
        <span class="brand-bajada">CRM · <?= h(MARCA['bajada']) ?></span>
      </a>
      <button type="button" class="menu-btn" aria-expanded="false" aria-controls="menu-principal" data-menu-btn>
        <span class="menu-ico" aria-hidden="true"><i></i></span><span data-menu-txt>Menú</span>
        <?php if ($nuevas || $pedNuevos): ?><span class="punto" aria-label="Hay consultas o pedidos nuevos"></span><?php endif ?>
      </button>
    </div>
    <div class="side-cuerpo" id="menu-principal">
      <a href="<?= h(url('/pedidos/nuevo')) ?>" class="btn btn-block btn-oro">+ Nuevo pedido</a>
      <div class="nav">
        <?php foreach ($items as [$href, $label, $ic, $badge, $badgeTxt]): ?>
          <a href="<?= h(url($href)) ?>"<?= $activo($href) ? ' aria-current="page"' : '' ?>><?= $icono($ic) ?><?= h($label) ?><?php if ($badge): ?><span class="badge" title="<?= h("$badge $badgeTxt") ?>"><?= $badge ?></span><?php endif ?></a>
        <?php endforeach ?>
      </div>
      <div class="side-foot">
        <span class="side-user">Entraste como <b><?= h(mi_nombre()) ?></b><?= es_admin() ? '' : ' (operador)' ?></span>
        <form method="post" action="<?= h(url('/login')) ?>"><?= campo_csrf() ?><input type="hidden" name="accion" value="salir"><button type="submit"><?= $icono('salir') ?>Salir</button></form>
      </div>
    </div>
  </nav>
  <div class="menu-fondo" aria-hidden="true" data-menu-fondo></div>
  <main class="main">
    <div class="pagina">
      <?php if ($error): ?><div class="aviso err" role="alert"><?= h($error) ?></div><?php endif ?>
      <?= $contenido ?>
    </div>
  </main>
</div>
</body>
</html>
