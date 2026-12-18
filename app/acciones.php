<?php
/* Lo que hacen los formularios. Cada acción corre dentro de una transacción (ver index.php). */

declare(strict_types=1);

// ---------------------------------------------------------------
// Ayudas
// ---------------------------------------------------------------
function id_post(string $k): int { return (int) preg_replace('/\D/', '', txt($k, 12)); }
function es_fetch(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'; }
function responder_ok(): void { header('Content-Type: application/json'); echo '{"ok":true}'; }

/** Vuelve a una pantalla con ?ok= (y la pestaña, si hay). */
function listo(string $ok, string $tab = ''): void { ir('/configuracion', ['ok' => $ok, 'tab' => $tab]); }

const CAMPOS_CLIENTE = [
    'nombre' => 160, 'contacto' => 160, 'telefono' => 60, 'mail' => 160, 'direccion' => 200, 'localidad' => 120, 'provincia' => 80,
    'mapa_url' => 500, 'contacto2_nombre' => 160, 'contacto2_telefono' => 60, 'contacto2_mail' => 160, 'notas' => 5000,
];

/** Lee los datos del cliente que vinieron en el formulario (solo los campos presentes). */
function datos_cliente_post(): array
{
    $d = [];
    foreach (CAMPOS_CLIENTE as $k => $max) if (tiene($k)) $d[$k] = txt($k, $max);
    if (tiene('tipo_negocio_sel') || tiene('tipo_negocio')) $d['tipo_negocio'] = lista_otro_form('tipo_negocio');
    if (isset($d['mapa_url']) && $d['mapa_url'] !== '' && !preg_match('#^https://#i', $d['mapa_url'])) falla('El link del mapa tiene que empezar con https://');
    return $d;
}

/** Usa el cliente elegido (y le completa los datos que falten) o crea uno nuevo con los datos del formulario. */
function cliente_desde_form(): int
{
    $id = id_post('cliente_id');
    $d = datos_cliente_post();
    if ($id) {
        $c = fila('SELECT * FROM crm_clientes WHERE id = ?', [$id]);
        if (!$c) falla('No se encontró el cliente.');
        // Solo se completan los vacíos: no se pisa lo que ya estaba cargado.
        $upd = [];
        foreach ($d as $k => $v) if ($k !== 'nombre' && $v !== '' && trim((string) $c[$k]) === '') $upd[$k] = $v;
        actualizar('crm_clientes', $upd, $id);
        return $id;
    }
    if (($d['nombre'] ?? '') === '') falla('Falta el nombre del cliente.');
    return insertar('crm_clientes', $d + ['notas' => '']);
}

function cliente_de_pedido(int $pedidoId): int
{
    $c = valor('SELECT cliente_id FROM crm_pedidos WHERE id = ?', [$pedidoId]);
    if (!$c) falla('No se encontró el pedido.');
    return (int) $c;
}

// ---------------------------------------------------------------
// Consultas
// ---------------------------------------------------------------
function accion_crear_consulta(): void
{
    $cliente = cliente_desde_form();
    $origen = array_key_exists(txt('origen'), ORIGEN) ? txt('origen') : 'whatsapp';
    $id = insertar('crm_consultas', [
        'cliente_id' => $cliente, 'origen' => $origen, 'interes' => lista_otro_form('interes'), 'mensaje' => txt('mensaje'),
        'proxima_accion' => txt('proxima_accion', 300) ?: 'Responder la consulta',
        'proxima_fecha' => fecha_o_null('proxima_fecha') ?? hoy(), 'creado_por' => mi_nombre(),
    ]);
    actividad($cliente, 'Entró la consulta (' . lower(origen_txt($origen)) . '). La cargó ' . mi_nombre(), $id);
    txt('y_pedido') ? ir('/pedidos/nuevo', ['consulta' => $id]) : ir('/consultas', ['id' => $id]);
}

function accion_registrar_contacto(): void
{
    $id = id_post('consulta_id');
    $c = fila('SELECT cliente_id, estado FROM crm_consultas WHERE id = ?', [$id]);
    if (!$c) falla('No se encontró la consulta.');
    $estado = array_key_exists(txt('estado'), ESTADO_CONSULTA) ? txt('estado') : $c['estado'];
    $texto = txt('texto', 900);
    $upd = ['estado' => $estado, 'proxima_accion' => txt('proxima_accion', 300), 'proxima_fecha' => fecha_o_null('proxima_fecha')];
    if ($estado === 'perdida') $upd['motivo_perdida'] = txt('motivo_perdida', 300);
    if ($estado === 'ganada' || $estado === 'perdida') { $upd['proxima_accion'] = ''; $upd['proxima_fecha'] = null; }
    if ($texto !== '') $upd['ultimo_contacto'] = ahora();
    actualizar('crm_consultas', $upd, $id);
    $notas = [];
    if ($texto !== '') $notas[] = $texto;
    if ($estado !== $c['estado']) $notas[] = 'Pasó a "' . lower(estado_c($estado)[0]) . '"' . ($estado === 'perdida' && txt('motivo_perdida') !== '' ? ': ' . txt('motivo_perdida', 300) : '');
    if ($notas) actividad((int) $c['cliente_id'], implode('. ', $notas) . ' (' . mi_nombre() . ')', $id);
    ir('/consultas', ['id' => $id]);
}

/** Lo llama sistema.js al arrastrar una ficha del tablero a otra columna. */
function accion_mover_consulta(): void
{
    $id = id_post('id');
    $c = fila('SELECT cliente_id, estado FROM crm_consultas WHERE id = ?', [$id]);
    if (!$c) falla('No se encontró la consulta.');
    $estado = txt('estado');
    if (!array_key_exists($estado, ESTADO_CONSULTA)) falla('Estado inválido.');
    if ($estado !== $c['estado']) {
        $upd = ['estado' => $estado];
        if ($estado === 'ganada' || $estado === 'perdida') { $upd['proxima_accion'] = ''; $upd['proxima_fecha'] = null; }
        actualizar('crm_consultas', $upd, $id);
        actividad((int) $c['cliente_id'], 'Pasó a "' . lower(estado_c($estado)[0]) . '" (' . mi_nombre() . ')', $id);
    }
    es_fetch() ? responder_ok() : ir('/consultas');
}

function accion_editar_consulta(): void
{
    $id = id_post('consulta_id');
    if (!valor('SELECT id FROM crm_consultas WHERE id = ?', [$id])) falla('No se encontró la consulta.');
    $upd = ['interes' => lista_otro_form('interes'), 'mensaje' => txt('mensaje')];
    if (array_key_exists(txt('origen'), ORIGEN)) $upd['origen'] = txt('origen');
    actualizar('crm_consultas', $upd, $id);
    ir('/consultas', ['id' => $id]);
}

function accion_borrar_consulta(): void
{
    $id = id_post('consulta_id');
    $c = fila('SELECT id, cliente_id FROM crm_consultas WHERE id = ?', [$id]);
    if (!$c) falla('No se encontró la consulta.');
    q('DELETE FROM crm_actividad WHERE consulta_id = ? AND pedido_id IS NULL', [$id]);
    q('DELETE FROM crm_consultas WHERE id = ?', [$id]);
    // Si el cliente quedó sin nada más, también se borra.
    $cl = (int) $c['cliente_id'];
    $usado = valor('SELECT (SELECT COUNT(*) FROM crm_consultas WHERE cliente_id = ?) + (SELECT COUNT(*) FROM crm_pedidos WHERE cliente_id = ?) + (SELECT COUNT(*) FROM crm_documentos WHERE cliente_id = ?)', [$cl, $cl, $cl]);
    if (!(int) $usado) q('DELETE FROM crm_clientes WHERE id = ?', [$cl]);
    ir('/consultas');
}

// ---------------------------------------------------------------
// Pedidos
// ---------------------------------------------------------------
function accion_crear_pedido(): void
{
    $cliente = cliente_desde_form();
    $detalle = txt('detalle', 5000);
    if ($detalle === '') falla('Escribí qué lleva el pedido.');
    $consulta = id_post('consulta_id') ?: null;
    if ($consulta && (int) valor('SELECT cliente_id FROM crm_consultas WHERE id = ?', [$consulta]) !== $cliente) $consulta = null;
    $franja = in_array(txt('franja'), FRANJAS, true) ? txt('franja') : '';
    $id = insertar('crm_pedidos', [
        'cliente_id' => $cliente, 'consulta_id' => $consulta, 'detalle' => $detalle, 'fecha_entrega' => fecha_o_null('fecha_entrega'),
        'franja' => $franja, 'direccion_entrega' => txt('direccion_entrega', 200), 'repartidor' => mb_substr(lista_otro_form('repartidor'), 0, 80),
        'notas' => txt('notas', 5000), 'creado_por' => mi_nombre(),
    ]);
    if ($consulta) {
        q("UPDATE crm_consultas SET estado = 'ganada', ultimo_contacto = ?, proxima_accion = '', proxima_fecha = NULL WHERE id = ?", [ahora(), $consulta]);
    }
    actividad($cliente, 'Pedido ' . pedido_nro($id) . ' cargado por ' . mi_nombre() . ($consulta ? '. La consulta pasó a "ganada"' : ''), $consulta, $id);
    ir('/pedidos', ['id' => $id]);
}

function accion_editar_pedido(): void
{
    $id = id_post('pedido_id');
    $cliente = cliente_de_pedido($id);
    $detalle = txt('detalle', 5000);
    if ($detalle === '') falla('El detalle del pedido no puede quedar vacío.');
    actualizar('crm_pedidos', [
        'detalle' => $detalle, 'fecha_entrega' => fecha_o_null('fecha_entrega'), 'franja' => in_array(txt('franja'), FRANJAS, true) ? txt('franja') : '',
        'direccion_entrega' => txt('direccion_entrega', 200), 'repartidor' => mb_substr(lista_otro_form('repartidor'), 0, 80), 'notas' => txt('notas', 5000),
    ], $id);
    actividad($cliente, 'Se corrigió el pedido ' . pedido_nro($id) . ' (' . mi_nombre() . ')', null, $id);
    ir('/pedidos', ['id' => $id]);
}

function cambiar_estado_pedido(int $id, string $estado): void
{
    if (!array_key_exists($estado, ESTADO_PEDIDO)) falla('Estado inválido.');
    $p = fila('SELECT cliente_id, estado FROM crm_pedidos WHERE id = ?', [$id]);
    if (!$p) falla('No se encontró el pedido.');
    if ($estado === $p['estado']) return;
    actualizar('crm_pedidos', ['estado' => $estado, 'entregado_at' => $estado === 'entregado' ? ahora() : null], $id);
    actividad((int) $p['cliente_id'], 'Pedido ' . pedido_nro($id) . ': "' . lower(estado_p($estado)[0]) . '" (' . mi_nombre() . ')', null, $id);
}

/** Lo llama sistema.js al arrastrar una ficha del tablero de pedidos. */
function accion_mover_pedido(): void
{
    cambiar_estado_pedido(id_post('id'), txt('estado'));
    es_fetch() ? responder_ok() : ir('/pedidos');
}

/** Botones del panel: avanzar al paso siguiente, cancelar o reabrir. */
function accion_estado_pedido(): void
{
    $id = id_post('pedido_id');
    cambiar_estado_pedido($id, txt('estado'));
    ir('/pedidos', ['id' => $id]);
}

function accion_borrar_pedido(): void
{
    $id = id_post('pedido_id');
    cliente_de_pedido($id);
    q('DELETE FROM crm_actividad WHERE pedido_id = ?', [$id]);
    q('DELETE FROM crm_pedidos WHERE id = ?', [$id]);
    ir('/pedidos');
}

// ---------------------------------------------------------------
// Clientes
// ---------------------------------------------------------------
function accion_guardar_cliente(): void
{
    $id = id_post('cliente_id');
    $datos = datos_cliente_post();
    if (($datos['nombre'] ?? '') === '') falla('El nombre no puede quedar vacío.');
    if ($id) {
        if (!valor('SELECT id FROM crm_clientes WHERE id = ?', [$id])) falla('No se encontró el cliente.');
        actualizar('crm_clientes', $datos, $id);
        ir('/clientes', ['id' => $id, 'guardado' => 1]);
    }
    $id = insertar('crm_clientes', $datos + ['notas' => '']);
    actividad($id, 'Cliente cargado por ' . mi_nombre());
    ir('/clientes', ['id' => $id]);
}

function accion_borrar_cliente(): void
{
    $id = id_post('cliente_id');
    $c = fila('SELECT id, nombre FROM crm_clientes WHERE id = ?', [$id]);
    if (!$c) falla('No se encontró el cliente.');
    foreach (filas('SELECT archivo FROM crm_documentos WHERE cliente_id = ?', [$id]) as $d) {
        $ruta = carpeta_documentos() . '/' . basename($d['archivo']);
        if (is_file($ruta)) @unlink($ruta);
    }
    q('DELETE FROM crm_clientes WHERE id = ?', [$id]); // consultas, pedidos, documentos e historial se borran solos
    ir('/clientes');
}

function accion_agregar_nota(): void
{
    $id = id_post('cliente_id');
    if (!valor('SELECT id FROM crm_clientes WHERE id = ?', [$id])) falla('No se encontró el cliente.');
    $texto = txt('texto', 900);
    if ($texto !== '') actividad($id, $texto . ' (' . mi_nombre() . ')');
    ir('/clientes', ['id' => $id]);
}

// ---------------------------------------------------------------
// Documentos (listas de precios firmadas, fotos del local, constancias...)
// ---------------------------------------------------------------
function accion_subir_documento(): void
{
    $cliente = id_post('cliente_id');
    if (!$cliente || !valor('SELECT id FROM crm_clientes WHERE id = ?', [$cliente])) falla('Falta el cliente.');
    $f = $_FILES['archivo'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || !$f['size']) falla('Elegí un archivo.');
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > 15 * 1024 * 1024) falla('El archivo pesa más de 15 MB.');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) falla('No se pudo subir el archivo. Probá de nuevo.');
    $ext = lower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $permitidas = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
    if (!in_array($ext, $permitidas, true)) falla('Ese tipo de archivo no se puede cargar. Usá PDF, foto, Word o Excel.');
    $tipo = function_exists('finfo_open') ? ((new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: 'application/octet-stream') : 'application/octet-stream';
    $guardado = "cliente-$cliente-" . date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], carpeta_documentos() . '/' . $guardado)) falla('No se pudo guardar el archivo en el hosting.');
    $nombre = txt('nombre', 200) ?: mb_substr(pathinfo($f['name'], PATHINFO_FILENAME), 0, 200);
    insertar('crm_documentos', ['cliente_id' => $cliente, 'nombre' => $nombre, 'archivo' => $guardado, 'tipo' => $tipo, 'subido_por' => mi_nombre()]);
    ir('/clientes', ['id' => $cliente]);
}

function accion_borrar_documento(): void
{
    $d = fila('SELECT * FROM crm_documentos WHERE id = ?', [id_post('documento_id')]);
    if (!$d) falla('No se encontró el documento.');
    q('DELETE FROM crm_documentos WHERE id = ?', [$d['id']]);
    $ruta = carpeta_documentos() . '/' . basename($d['archivo']);
    if (is_file($ruta)) @unlink($ruta);
    ir('/clientes', ['id' => $d['cliente_id']]);
}

// ---------------------------------------------------------------
// Configuración
// ---------------------------------------------------------------
function accion_guardar_empresa(): void
{
    q('UPDATE crm_config SET nombre_empresa = ?, direccion = ?, telefono = ?, mail = ?, updated_at = ? WHERE id = 1', [
        txt('nombre_empresa', 120) ?: 'Dunber', txt('direccion', 200), txt('telefono', 60), txt('mail', 160), ahora(),
    ]);
    listo('guardado', 'empresa');
}

const LISTAS = ['intereses', 'tipos_negocio', 'repartidores'];

function guardar_lista(string $campo, array $valores): void
{
    if (!in_array($campo, LISTAS, true)) falla('Campo inválido.');
    $limpios = [];
    foreach ($valores as $v) {
        $v = mb_substr(trim((string) $v), 0, 120);
        if ($v === '' || lower($v) === 'otro') continue;
        if (!in_array(lower($v), array_map('lower', $limpios), true)) $limpios[] = $v;
    }
    q("UPDATE crm_config SET $campo = ?, updated_at = ? WHERE id = 1", [json_encode($limpios, JSON_UNESCAPED_UNICODE), ahora()]);
}

function accion_agregar_a_lista(): void
{
    $campo = txt('campo');
    $valor = txt('valor', 120);
    if ($valor === '') falla('Escribí algo para agregar.');
    guardar_lista($campo, [...(config()[$campo] ?? []), $valor]);
    listo('guardado', 'listas');
}

function accion_quitar_de_lista(): void
{
    $campo = txt('campo');
    $valor = txt('valor', 120);
    guardar_lista($campo, array_filter(config()[$campo] ?? [], fn($v) => $v !== $valor));
    listo('guardado', 'listas');
}

function accion_mi_usuario(): void
{
    $nombre = txt('nombre', 80);
    if ($nombre === '') falla('Escribí tu nombre.');
    actualizar('crm_usuarios', ['nombre' => $nombre], (int) yo()['id']);
    listo('usuario', 'usuario');
}

function accion_mi_clave(): void
{
    $u = fila('SELECT id, pass_hash FROM crm_usuarios WHERE id = ?', [yo()['id']]);
    if (!password_verify((string) ($_POST['actual'] ?? ''), $u['pass_hash'])) falla('La contraseña actual no es correcta.');
    $nueva = (string) ($_POST['nueva'] ?? '');
    if (mb_strlen($nueva) < 8) falla('La contraseña nueva tiene que tener al menos 8 caracteres.');
    actualizar('crm_usuarios', ['pass_hash' => password_hash($nueva, PASSWORD_DEFAULT)], (int) $u['id']);
    session_regenerate_id(true);
    listo('clave', 'usuario');
}

function accion_crear_usuario(): void
{
    $email = lower(txt('email', 160));
    $clave = (string) ($_POST['clave'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) falla('Revisá el mail.');
    if (mb_strlen($clave) < 8) falla('La contraseña tiene que tener al menos 8 caracteres.');
    if (valor('SELECT id FROM crm_usuarios WHERE email = ?', [$email])) falla('Ya hay un usuario con ese mail.');
    insertar('crm_usuarios', ['email' => $email, 'nombre' => txt('nombre', 80), 'pass_hash' => password_hash($clave, PASSWORD_DEFAULT), 'es_admin' => txt('rol') === 'admin' ? 1 : 0, 'activo' => 1]);
    listo('equipo', 'usuario');
}

function accion_editar_usuario(): void
{
    $id = id_post('usuario_id');
    if ($id === (int) yo()['id']) falla('Tus propios datos se cambian desde "Mi usuario".');
    if (!valor('SELECT id FROM crm_usuarios WHERE id = ?', [$id])) falla('No se encontró el usuario.');
    $upd = ['nombre' => txt('nombre', 80), 'activo' => tiene('activo') ? 1 : 0, 'es_admin' => txt('rol') === 'admin' ? 1 : 0];
    $clave = (string) ($_POST['clave'] ?? '');
    if ($clave !== '') {
        if (mb_strlen($clave) < 8) falla('La contraseña tiene que tener al menos 8 caracteres.');
        $upd['pass_hash'] = password_hash($clave, PASSWORD_DEFAULT);
    }
    actualizar('crm_usuarios', $upd, $id);
    listo('equipo', 'usuario');
}
