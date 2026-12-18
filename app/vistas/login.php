<?php
/* Ingreso y salida. */
$error = '';
$email = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verificar_csrf();
    if (($_POST['accion'] ?? '') === 'salir') {
        $_SESSION = [];
        session_destroy();
        ir('/login');
        exit;
    }
    $email = lower(txt('email', 160));
    $ip = ip_hash();
    $fallidos = (int) valor('SELECT COUNT(*) FROM crm_ingresos_fallidos WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)', [$ip]);
    if ($fallidos >= 8) {
        $error = 'Hubo demasiados intentos. Esperá 15 minutos y probá de nuevo.';
    } else {
        $u = fila('SELECT * FROM crm_usuarios WHERE email = ? AND activo = 1', [$email]);
        if ($u && password_verify((string) ($_POST['password'] ?? ''), $u['pass_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $u['id'];
            q('UPDATE crm_usuarios SET ultimo_ingreso = ? WHERE id = ?', [ahora(), $u['id']]);
            q('DELETE FROM crm_ingresos_fallidos WHERE ip_hash = ?', [$ip]);
            ir('/');
            exit;
        }
        insertar('crm_ingresos_fallidos', ['ip_hash' => $ip]);
        q('DELETE FROM crm_ingresos_fallidos WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        sleep(1);
        $error = 'El mail o la contraseña no coinciden.';
    }
}
if (yo()) { ir('/'); exit; }
$titulo = 'Entrar';
ob_start(); ?>
<form method="post" action="<?= h(url('/login')) ?>" class="card pad-lg stack g20 login-card">
  <?= campo_csrf() ?>
  <div class="stack g6">
    <h1 style="font-size: 30px">Hola de nuevo</h1>
    <span class="muted">Entrá con tu mail y tu contraseña.</span>
  </div>
  <div class="field"><label for="email">Mail</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= h($email) ?>"></div>
  <div class="field"><label for="password">Contraseña</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
  <?php if ($error): ?><p role="alert" style="margin: 0; color: #8a1f1f; font-weight: 600"><?= h($error) ?></p><?php endif ?>
  <button class="btn btn-primary btn-block">Entrar</button>
</form>
<?php $cuerpo = ob_get_clean();
require __DIR__ . '/_simple.php';
