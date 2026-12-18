<?php
/** Página sin menú (login, instalación). Usa $titulo y $cuerpo. */
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= h($titulo . ' · ' . MARCA['nombre']) ?></title>
  <link rel="icon" href="<?= h(asset('favicon.png')) ?>" type="image/png">
  <link rel="stylesheet" href="<?= h(asset('sistema.css')) ?>">
</head>
<body>
<main class="login-wrap">
  <div style="width: 400px; max-width: 100%">
    <img class="login-logo" src="<?= h(asset(MARCA['logoClaro'])) ?>" alt="<?= h(MARCA['nombre']) ?>" width="200" height="90">
    <?= $cuerpo ?>
  </div>
</main>
</body>
</html>
