<?php
/* Reglas del negocio: etiquetas, lecturas comunes, ubicación y alertas. */

declare(strict_types=1);

// ---------------------------------------------------------------
// Etiquetas
// ---------------------------------------------------------------
/** [singular, plural, tono] */
const ESTADO_CONSULTA = [
    'nueva' => ['Nueva', 'Nuevas', 'blue'],
    'contactada' => ['Contactada', 'Contactadas', 'amber'],
    'propuesta' => ['Propuesta enviada', 'Propuesta enviada', 'berry'],
    'seguimiento' => ['Seguimiento', 'En seguimiento', 'amber'],
    'ganada' => ['Ganada', 'Ganadas', 'teal'],
    'perdida' => ['Perdida', 'Perdidas', 'gray'],
];
const ORIGEN = [
    'web' => 'Web', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'telefono' => 'Teléfono',
    'presencial' => 'En persona', 'referido' => 'Recomendación', 'otro' => 'Otro',
];
const ACTIVAS = ['nueva', 'contactada', 'propuesta', 'seguimiento'];

const ESTADO_PEDIDO = [
    'nuevo' => ['Nuevo', 'Nuevos', 'blue'],
    'preparando' => ['Preparando', 'Preparando', 'amber'],
    'en_reparto' => ['En reparto', 'En reparto', 'berry'],
    'entregado' => ['Entregado', 'Entregados', 'teal'],
    'cancelado' => ['Cancelado', 'Cancelados', 'gray'],
];
const PENDIENTES = ['nuevo', 'preparando', 'en_reparto'];
/** El paso siguiente de cada estado: [estado, texto del botón]. */
const SIGUIENTE_PEDIDO = [
    'nuevo' => ['preparando', 'Empezar a preparar'],
    'preparando' => ['en_reparto', 'Salió a reparto'],
    'en_reparto' => ['entregado', 'Marcar entregado'],
];
const FRANJAS = ['A la mañana', 'Al mediodía', 'A la tarde', 'Todo el día'];

function es_activa(array $c): bool { return in_array($c['estado'], ACTIVAS, true); }
function origen_txt(string $o): string { return ORIGEN[$o] ?? 'Otro'; }
function estado_c(string $e): array { return ESTADO_CONSULTA[$e] ?? ESTADO_CONSULTA['nueva']; }
function estado_p(string $e): array { return ESTADO_PEDIDO[$e] ?? ESTADO_PEDIDO['nuevo']; }
function pedido_nro(int $id): string { return 'N° ' . nro($id); }

// ---------------------------------------------------------------
// Lecturas comunes
// ---------------------------------------------------------------
function config(): array
{
    static $c = null;
    if ($c === null) {
        $c = fila('SELECT * FROM crm_config WHERE id = 1') ?? [];
        foreach (['intereses', 'tipos_negocio', 'repartidores'] as $k) $c[$k] = json_lista($c[$k] ?? '');
    }
    return $c;
}

/** Separa las columnas c_* de una consulta con JOIN en un sub-array 'cliente'. */
function con_cliente(array $r): array
{
    $cli = [];
    foreach ($r as $k => $v) if (str_starts_with($k, 'c_')) { $cli[substr($k, 2)] = $v; unset($r[$k]); }
    $r['cliente'] = $cli;
    return $r;
}
const COLS_CLIENTE = 'cl.id AS c_id, cl.nombre AS c_nombre, cl.contacto AS c_contacto, cl.tipo_negocio AS c_tipo_negocio, cl.telefono AS c_telefono, cl.mail AS c_mail,
    cl.direccion AS c_direccion, cl.localidad AS c_localidad, cl.provincia AS c_provincia, cl.mapa_url AS c_mapa_url';

function consultas_todas(): array
{
    return array_map('con_cliente', filas('SELECT co.*, ' . COLS_CLIENTE . ' FROM crm_consultas co JOIN crm_clientes cl ON cl.id = co.cliente_id ORDER BY co.created_at DESC, co.id DESC'));
}

/** Pedidos pendientes y los cerrados de los últimos días (para el tablero). */
function pedidos_tablero(int $diasCerrados = 14): array
{
    $desde = sumar_dias(hoy(), -$diasCerrados) . ' 00:00:00';
    return array_map('con_cliente', filas(
        'SELECT p.*, ' . COLS_CLIENTE . " FROM crm_pedidos p JOIN crm_clientes cl ON cl.id = p.cliente_id
         WHERE p.estado IN ('nuevo', 'preparando', 'en_reparto') OR COALESCE(p.entregado_at, p.created_at) >= ?
         ORDER BY COALESCE(p.fecha_entrega, '9999-12-31'), p.id",
        [$desde]
    ));
}

function pedido(int $id): ?array
{
    $p = fila('SELECT p.*, ' . COLS_CLIENTE . ' FROM crm_pedidos p JOIN crm_clientes cl ON cl.id = p.cliente_id WHERE p.id = ?', [$id]);
    return $p ? con_cliente($p) : null;
}

// ---------------------------------------------------------------
// Ubicación del cliente
// ---------------------------------------------------------------
function direccion_corta(array $c): string
{
    return implode(', ', array_filter([trim((string) ($c['direccion'] ?? '')), trim((string) ($c['localidad'] ?? ''))]));
}
function direccion_completa(array $c): string
{
    return implode(', ', array_filter([trim((string) ($c['direccion'] ?? '')), trim((string) ($c['localidad'] ?? '')), trim((string) ($c['provincia'] ?? '')), 'Argentina']));
}
/** Link para abrir el lugar en Google Maps (el que pegaron, o una búsqueda por la dirección). */
function link_mapa(array $c): string
{
    $u = trim((string) ($c['mapa_url'] ?? ''));
    if ($u !== '' && preg_match('#^https://#i', $u)) return $u;
    if (direccion_corta($c) === '') return '';
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(direccion_completa($c));
}
/** Mapa embebido (no necesita clave). */
function mapa_embebido(array $c): string
{
    if (direccion_corta($c) === '') return '';
    return 'https://maps.google.com/maps?q=' . rawurlencode(direccion_completa($c)) . '&z=15&output=embed';
}
/** Dónde se entrega un pedido. */
function destino(array $p): string
{
    return trim((string) $p['direccion_entrega']) ?: direccion_corta($p['cliente']);
}

// ---------------------------------------------------------------
// Alertas
// ---------------------------------------------------------------
function alerta(string $clave, string $tipo, string $tono, string $texto, string $sub, string $href, string $fecha, int $orden): array
{
    return compact('clave', 'tipo', 'tono', 'texto', 'sub', 'href', 'fecha', 'orden');
}

/** Todo lo que hay que mirar hoy, ordenado por urgencia. */
function calcular_alertas(array $consultas, array $pedidos, ?string $hoy = null): array
{
    $hoy = $hoy ?? hoy();
    $manana = sumar_dias($hoy, 1);
    $out = [];
    foreach ($pedidos as $p) {
        if (!in_array($p['estado'], PENDIENTES, true) || !$p['fecha_entrega']) continue;
        $quien = $p['cliente']['nombre'];
        $href = url('/pedidos', ['id' => $p['id']]);
        if ($p['fecha_entrega'] < $hoy) {
            $out[] = alerta('a' . $p['id'], 'Entrega atrasada', 'berry', "$quien · pedido " . pedido_nro((int) $p['id']),
                'Era para el ' . fecha_corta($p['fecha_entrega'], false) . ' y sigue "' . lower(estado_p($p['estado'])[0]) . '"', $href, $p['fecha_entrega'], 0);
        } elseif ($p['estado'] === 'nuevo' && $p['fecha_entrega'] <= $manana) {
            $out[] = alerta('p' . $p['id'], 'Preparar', 'amber', "$quien · pedido " . pedido_nro((int) $p['id']),
                'Se entrega ' . lower(cuando_relativo($p['fecha_entrega'], $hoy)) . ($p['franja'] ? ' (' . lower($p['franja']) . ')' : '') . ' y todavía no se empezó', $href, $p['fecha_entrega'], 2);
        }
    }
    foreach ($consultas as $c) {
        if (!es_activa($c)) continue;
        $href = url('/consultas', ['id' => $c['id']]);
        $quien = $c['cliente']['nombre'];
        $que = $c['interes'] ? "$quien · " . lower($c['interes']) : $quien;
        if ($c['estado'] === 'nueva') {
            $por = $c['origen'] === 'web' ? 'por la web' : ($c['origen'] === 'presencial' ? 'en persona' : 'por ' . origen_txt($c['origen']));
            $out[] = alerta('n' . $c['id'], 'Consulta nueva', 'blue', $que, "Llegó $por y todavía no se respondió", $href, fecha_de_ts($c['created_at']), 1);
            continue;
        }
        $ult = $c['ultimo_contacto'] ? dias_entre(fecha_de_ts($c['ultimo_contacto']), $hoy) : null;
        if ($c['estado'] === 'propuesta' && $ult !== null && $ult >= 3) {
            $out[] = alerta('s' . $c['id'], 'Sin respuesta', 'amber', $que, "Se le pasó la propuesta hace $ult días", $href, $hoy, 3);
            continue;
        }
        if (($c['proxima_fecha'] && $c['proxima_fecha'] <= $hoy) || ($ult !== null && $ult >= 7)) {
            $sub = $c['proxima_accion'] ? 'Pendiente: ' . minus_inicial($c['proxima_accion']) : "Último contacto hace $ult días";
            $out[] = alerta('r' . $c['id'], 'Retomar', 'gray', $que, $sub, $href, $hoy, 4);
        }
    }
    usort($out, fn($a, $b) => $a['orden'] <=> $b['orden'] ?: strcmp($a['fecha'], $b['fecha']));
    return $out;
}

// ---------------------------------------------------------------
// Clientes
// ---------------------------------------------------------------
function normalizar(string $x): string
{
    $x = mb_strtolower(trim($x));
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $x);
    if ($t === false || $t === '') $t = strtr($x, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    return preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]/', '', $t)) ?? '';
}

/** Cliente con el mismo mail o los mismos últimos 8 dígitos de teléfono. */
function buscar_cliente_parecido(string $mail, string $tel): ?int
{
    $mail = lower(trim($mail));
    $dig = preg_replace('/\D/', '', $tel) ?? '';
    if ($mail !== '') {
        $id = valor('SELECT id FROM crm_clientes WHERE LOWER(mail) = ? ORDER BY id LIMIT 1', [$mail]);
        if ($id) return (int) $id;
    }
    if (strlen($dig) >= 8) {
        foreach (filas("SELECT id, telefono FROM crm_clientes WHERE telefono <> '' ORDER BY id") as $c) {
            $d = preg_replace('/\D/', '', $c['telefono']) ?? '';
            if (strlen($d) >= 8 && substr($d, -8) === substr($dig, -8)) return (int) $c['id'];
        }
    }
    return null;
}

/** Carpeta donde se guardan los documentos subidos. */
function carpeta_documentos(): string
{
    // Fuera de public_html si se puede; si no, dentro de app/ (que el servidor no sirve).
    // Nunca en la carpeta de arriba: en DonWeb esa es public_html, la de la web de Dunber.
    $afuera = dirname(__DIR__, 3) . '/crm-dunber-documentos';
    if (is_dir($afuera) || @mkdir($afuera, 0750, true)) {
        if (is_writable($afuera)) return $afuera;
    }
    $adentro = __DIR__ . '/documentos';
    if (!is_dir($adentro)) @mkdir($adentro, 0750, true);
    return $adentro;
}
