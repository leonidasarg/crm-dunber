<?php
$titulo = 'Configuración';
$cfg = config();
$yo = yo();
$equipo = filas('SELECT id, email, nombre, es_admin, activo, ultimo_ingreso FROM crm_usuarios ORDER BY activo DESC, nombre');
$ok = get('ok');
$check = 'style="width: 20px; min-height: 20px"';
$campoRol = fn(string $id, bool $admin) => '<div class="field"><label for="' . $id . '">Permisos</label><select id="' . $id . '" name="rol">'
    . '<option value="operador"' . sel(!$admin) . '>Operador: consultas, pedidos y clientes (no borra ni configura)</option>'
    . '<option value="admin"' . sel($admin) . '>Administrador: ve todo y maneja el equipo</option></select></div>';

/** Lista editable (lo incluido o los tipos de evento): se agrega y se borra de a una. */
$etiquetas = function (string $campo, array $valores, string $placeholder, array $fijas = []): string {
    ob_start(); ?>
    <div class="stack g12">
      <ul class="etiquetas" aria-label="Lista">
        <?php foreach ($valores as $v): ?>
          <li class="etiqueta"><span><?= h($v) ?></span>
            <?= form_accion('quitar-de-lista', ' style="display: contents"') ?><?= oculto('campo', $campo) . oculto('valor', $v) ?><button aria-label="Eliminar <?= h($v) ?>" title="Eliminar">✕</button></form>
          </li>
        <?php endforeach ?>
        <?php foreach ($fijas as $v): ?><li class="etiqueta fija" title="Siempre aparece"><span><?= h($v) ?></span></li><?php endforeach ?>
      </ul>
      <?= form_accion('agregar-a-lista', ' class="row g8" style="flex-wrap: nowrap"') ?>
        <?= oculto('campo', $campo) ?>
        <input name="valor" placeholder="<?= h($placeholder) ?>" aria-label="<?= h($placeholder) ?>" required>
        <button class="btn">Agregar</button>
      </form>
    </div>
    <?php return ob_get_clean();
};


ob_start(); ?>
<div class="grid-auto" style="--min: 320px; --gap: 20px">
  <section class="card pad-lg stack g16">
    <div class="stack g6"><h2>Qué le interesa</h2><span class="muted">Para marcar en cada consulta qué está buscando el cliente. “Otro” siempre está.</span></div>
    <?= $etiquetas('intereses', $cfg['intereses'], 'Ej.: Energizantes', ['Otro']) ?>
  </section>
  <section class="card pad-lg stack g16">
    <div class="stack g6"><h2>Tipos de negocio</h2><span class="muted">Kiosco, supermercado, almacén... Sirve para filtrar clientes.</span></div>
    <?= $etiquetas('tipos_negocio', $cfg['tipos_negocio'], 'Ej.: Club', ['Otro']) ?>
  </section>
  <section class="card pad-lg stack g16">
    <div class="stack g6"><h2>Repartidores</h2><span class="muted">Para elegirlos en cada pedido. Si la lista está vacía, se escribe a mano.</span></div>
    <?= $etiquetas('repartidores', $cfg['repartidores'], 'Ej.: Camión 1 o el nombre del chofer') ?>
  </section>
</div>
<?php $pListas = ob_get_clean();

ob_start(); ?>
<?= form_accion('guardar-empresa', ' class="card pad-lg stack g20" style="max-width: 860px"') ?>
  <h2>Datos de la empresa</h2>
  <div class="grid-auto">
    <div class="field"><label for="ne">Nombre</label><input id="ne" name="nombre_empresa" value="<?= h($cfg['nombre_empresa']) ?>"></div>
    <div class="field"><label for="di">Dirección</label><input id="di" name="direccion" value="<?= h($cfg['direccion']) ?>"></div>
    <div class="field"><label for="te">Teléfono</label><input id="te" name="telefono" value="<?= h($cfg['telefono']) ?>"></div>
    <div class="field"><label for="ma">Mail</label><input id="ma" name="mail" type="email" value="<?= h($cfg['mail']) ?>"></div>
  </div>
  <button class="btn btn-dark" style="align-self: flex-start">Guardar</button>
  <span class="muted" style="font-size: 13.5px">Para ver qué tablas hay en la base de datos: <a class="link" href="<?= h(url('/diagnostico')) ?>">Diagnóstico</a>.</span>
</form>
<?php $pEmpresa = ob_get_clean();

ob_start(); ?>
<div class="row g20 start">
  <div class="stack g20" style="flex: 1 1 340px">
    <?= form_accion('mi-usuario', ' class="card pad-lg stack g16"') ?>
      <h2>Mi usuario</h2>
      <span class="muted"><?= es_admin() ? 'Este nombre figura en las consultas, pedidos y notas que cargues.' : 'Este nombre figura en las consultas, pedidos y notas que cargues.' ?></span>
      <div class="field"><label for="mi-n">Tu nombre</label><input id="mi-n" name="nombre" value="<?= h($yo['nombre']) ?>" required></div>
      <div class="kv"><span>Mail para entrar</span><span><?= h($yo['email']) ?></span></div>
      <button class="btn btn-dark" style="align-self: flex-start">Guardar mi nombre</button>
    </form>
    <?= form_accion('mi-clave', ' class="card pad-lg stack g16"') ?>
      <h2>Cambiar mi contraseña</h2>
      <div class="field"><label for="c-a">Contraseña actual</label><input id="c-a" name="actual" type="password" required autocomplete="current-password"></div>
      <div class="field"><label for="c-n">Contraseña nueva (mínimo 8)</label><input id="c-n" name="nueva" type="password" minlength="8" required autocomplete="new-password"></div>
      <button class="btn" style="align-self: flex-start">Cambiar contraseña</button>
    </form>
  </div>
  <div class="card pad-lg stack g12" style="flex: 1 1 340px">
    <h2>Equipo</h2>
    <?php foreach ($equipo as $u): ?>
      <div class="row between center g10" style="min-height: 44px; border-bottom: 1px solid #f1f1ef; flex-wrap: nowrap">
        <span class="stack" style="gap: 1px; min-width: 0">
          <b style="font-weight: 600"><?= h($u['nombre'] ?: explode('@', $u['email'])[0]) ?> <span class="chip <?= $u['es_admin'] ? 'c-blue' : 'c-gray' ?>" style="font-size: 11.5px"><?= rol_txt((bool) $u['es_admin']) ?></span><?= $u['activo'] ? '' : ' <span class="chip c-gray" style="font-size: 11.5px">Sin acceso</span>' ?></b>
          <span class="muted" style="font-size: 13px"><?= h($u['email']) ?><?= $u['ultimo_ingreso'] ? ' · entró ' . h(lower(hace_cuanto($u['ultimo_ingreso']))) : ' · todavía no entró' ?></span>
        </span>
        <?php if ($yo['es_admin'] && (int) $u['id'] !== (int) $yo['id']):
          ob_start(); ?>
          <?= form_accion('editar-usuario', ' class="stack g12"') ?>
            <?= oculto('usuario_id', $u['id']) ?>
            <div class="field"><label>Nombre</label><input name="nombre" value="<?= h($u['nombre']) ?>"></div>
            <div class="field"><label>Contraseña nueva (dejala vacía para no cambiarla)</label><input name="clave" type="password" minlength="8" autocomplete="new-password"></div>
            <label class="row center g8" style="min-height: 44px; font-weight: 600; font-size: 14px"><input type="checkbox" name="activo"<?= chk((bool) $u['activo']) ?> <?= $check ?>>Puede entrar al sistema</label>
            <?= $campoRol('rol-' . $u['id'], (bool) $u['es_admin']) ?>
            <button class="btn btn-primary btn-block">Guardar</button>
          </form>
          <?= ventana($u['nombre'] ?: $u['email'], 'Editar', ob_get_clean(), 'btn btn-sm') ?>
        <?php endif ?>
      </div>
    <?php endforeach ?>
    <?php if ($yo['es_admin']):
      ob_start(); ?>
      <?= form_accion('crear-usuario', ' class="stack g12"') ?>
        <div class="field"><label>Nombre</label><input name="nombre" required></div>
        <div class="field"><label>Mail</label><input name="email" type="email" required></div>
        <div class="field"><label>Contraseña inicial (mínimo 8)</label><input name="clave" type="password" minlength="8" required autocomplete="new-password"></div>
        <span class="muted" style="font-size: 13.5px">Pasale el mail y la contraseña. Después la puede cambiar desde Configuración → Mi usuario.</span>
        <?= $campoRol('rol-nuevo', false) ?>
        <button class="btn btn-primary btn-block">Crear usuario</button>
      </form>
      <div><?= ventana('Sumar a alguien del equipo', '+ Sumar a alguien', ob_get_clean(), 'btn btn-primary btn-sm') ?></div>
    <?php else: ?>
      <span class="muted" style="font-size: 13.5px; line-height: 1.45">Para sumar a alguien, pedíselo a quien administra el equipo.</span>
    <?php endif ?>
  </div>
</div>
<?php $pUsuario = ob_get_clean();

?>
<header class="page-head">
  <div class="stack g6">
    <span class="eyebrow"><?= es_admin() ? 'Datos de la empresa, listas, tu usuario y el equipo' : 'Tu usuario y tu contraseña' ?></span>
    <h1>Configuración</h1>
  </div>
</header>
<?php if ($ok === 'usuario'): ?><div class="aviso ok">Listo. Tu nombre ya figura en lo que cargues de ahora en adelante.</div>
<?php elseif ($ok === 'clave'): ?><div class="aviso ok">Contraseña cambiada.</div>
<?php elseif ($ok === 'equipo'): ?><div class="aviso ok">Equipo actualizado.</div>
<?php elseif ($ok): ?><div class="aviso ok">Cambios guardados.</div><?php endif ?>

<?= pestanas(!es_admin() ? ['usuario' => ['Mi usuario', $pUsuario]] : [
    'empresa' => ['Empresa', $pEmpresa], 'listas' => ['Listas', $pListas], 'usuario' => ['Mi usuario y equipo', $pUsuario],
], get('tab'), 'Secciones de configuración') ?>
