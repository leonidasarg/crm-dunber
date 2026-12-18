<?php
/*
 * Primera vez: se crea el usuario administrador.
 * Para que nadie más pueda hacerlo, pide la clave de instalación (clave_instalacion del archivo de configuración).
 */
if ((int) valor('SELECT COUNT(*) FROM crm_usuarios') > 0) { ir('/login'); exit; }
$c = crm_cfg_archivo();
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verificar_csrf();
    $clave = (string) ($_POST['clave_config'] ?? '');
    $email = lower(txt('email', 160));
    $nombre = txt('nombre', 80);
    $pass = (string) ($_POST['password'] ?? '');
    if (empty($c['clave_instalacion']) || str_starts_with((string) $c['clave_instalacion'], 'CAMBIAR') || !hash_equals((string) $c['clave_instalacion'], $clave)) {
        sleep(2);
        $error = 'La clave de instalación no coincide con la del archivo de configuración.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Escribí un mail válido.';
    } elseif (mb_strlen($pass) < 8) {
        $error = 'La contraseña tiene que tener al menos 8 caracteres.';
    } else {
        $id = insertar('crm_usuarios', ['email' => $email, 'nombre' => $nombre, 'pass_hash' => password_hash($pass, PASSWORD_DEFAULT), 'es_admin' => 1]);
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $id;
        ir('/');
        exit;
    }
}
$titulo = 'Primer ingreso';
ob_start(); ?>
<form method="post" action="<?= h(url('/instalar')) ?>" class="card pad-lg stack g20 login-card">
  <?= campo_csrf() ?>
  <div class="stack g6">
    <h1 style="font-size: 30px">Bienvenido</h1>
    <span class="muted" style="line-height: 1.5">Es la primera vez que se abre el sistema. Creá tu usuario de administrador.</span>
  </div>
  <div class="field"><label for="clave_config">Clave de instalación</label><input id="clave_config" name="clave_config" type="password" required autocomplete="off">
    <span class="muted" style="font-size: 13px">Es la de <b>clave_instalacion</b> en el archivo de configuración. Solo se pide esta vez.</span></div>
  <div class="field"><label for="nombre">Tu nombre</label><input id="nombre" name="nombre" required value="<?= h($_POST['nombre'] ?? '') ?>"></div>
  <div class="field"><label for="email">Tu mail</label><input id="email" name="email" type="email" required value="<?= h($_POST['email'] ?? '') ?>"></div>
  <div class="field"><label for="password">Contraseña nueva (mínimo 8)</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
  <?php if ($error): ?><p role="alert" style="margin: 0; color: #8a1f1f; font-weight: 600"><?= h($error) ?></p><?php endif ?>
  <button class="btn btn-primary btn-block">Crear mi usuario</button>
</form>
<?php $cuerpo = ob_get_clean();
require __DIR__ . '/_simple.php';
