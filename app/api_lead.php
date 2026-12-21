<?php
/*
 * POST /api/lead · recibe el formulario de contacto de dunber.com.ar y lo carga como consulta nueva.
 * Es la única dirección del CRM que se usa sin iniciar sesión. Por eso:
 * - solo acepta pedidos que vengan de la web de Dunber (Origin),
 * - descarta en silencio a los robots (campo trampa "sitio_web" que una persona no ve),
 * - acepta hasta 10 envíos cada 10 minutos por conexión,
 * - guarda cada envío en crm_leads_web antes de procesarlo, para que nunca se pierda uno.
 */

declare(strict_types=1);

const LEAD_ORIGENES = [
    'https://dunber.com.ar', 'https://www.dunber.com.ar',
    'http://dunber.com.ar', 'http://www.dunber.com.ar',
    'http://localhost:5173', 'http://localhost:4173',
];
const LEAD_LIMITE = 10;         // envíos…
const LEAD_VENTANA_MIN = 10;    // …cada tantos minutos, por conexión

function lead_responder(int $codigo, array $cuerpo): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit(json_encode($cuerpo, JSON_UNESCAPED_UNICODE));
}

/** Texto de un campo, sin caracteres de control y con largo máximo. */
function lead_txt(array $d, string $k, int $max): string
{
    $v = trim((string) ($d[$k] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}

$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    if (!in_array($origin, LEAD_ORIGENES, true)) lead_responder(403, ['ok' => false, 'error' => 'Origen no permitido.']);
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
if ($metodo === 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Max-Age: 86400');
    http_response_code(204);
    exit;
}
if ($metodo !== 'POST') lead_responder(405, ['ok' => false, 'error' => 'Usá POST.']);

// La web manda los datos como formulario (así el navegador no necesita un permiso previo); también se acepta JSON.
$datos = $_POST;
if (!$datos) {
    $crudo = (string) file_get_contents('php://input', false, null, 0, 20000);
    $json = json_decode($crudo, true);
    if (is_array($json)) $datos = $json;
}
$datos = array_map(fn($v) => is_scalar($v) ? (string) $v : '', (array) $datos);

$ip = ip_hash();
$pagina = lead_txt($datos, 'pagina', 300);
$guardado = json_encode(array_diff_key($datos, ['sitio_web' => 1]), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '{}';
$registro = insertar('crm_leads_web', ['ip_hash' => $ip, 'datos' => mb_substr($guardado, 0, 60000), 'pagina' => $pagina]);
$marcar = fn(string $resultado, string $detalle = '', ?int $consulta = null) =>
    actualizar('crm_leads_web', ['resultado' => $resultado, 'detalle' => mb_substr($detalle, 0, 300), 'consulta_id' => $consulta], $registro);

// Robot: se le contesta que salió bien para que no insista.
if (lead_txt($datos, 'sitio_web', 200) !== '') {
    $marcar('spam', 'Completó el campo trampa');
    lead_responder(200, ['ok' => true]);
}

$recientes = (int) valor(
    'SELECT COUNT(*) FROM crm_leads_web WHERE ip_hash = ? AND created_at >= ? AND id <> ?',
    [$ip, date('Y-m-d H:i:s', time() - LEAD_VENTANA_MIN * 60), $registro]
);
if ($recientes >= LEAD_LIMITE) {
    $marcar('limite', 'Demasiados envíos seguidos');
    lead_responder(429, ['ok' => false, 'error' => 'Recibimos varias consultas seguidas. Probá de nuevo en unos minutos.']);
}

$nombre = lead_txt($datos, 'nombre', 160);
$negocio = lead_txt($datos, 'negocio', 160);
$tipo = lead_txt($datos, 'tipo', 80);
$localidad = lead_txt($datos, 'localidad', 120);
$telefono = lead_txt($datos, 'telefono', 60);
$mail = lower(lead_txt($datos, 'email', 160));
$mensaje = lead_txt($datos, 'mensaje', 5000);
$form = lead_txt($datos, 'form', 40);
$campania = implode(' · ', array_filter([
    lead_txt($datos, 'utm_source', 80), lead_txt($datos, 'utm_medium', 80), lead_txt($datos, 'utm_campaign', 120),
]));
$referido = lead_txt($datos, 'referrer', 300);

$faltan = [];
if ($nombre === '') $faltan[] = 'nombre';
if (tel_clave($telefono) === '') $faltan[] = 'teléfono';
if ($mensaje === '') $faltan[] = 'consulta';
if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) $mail = '';
if ($faltan) {
    $marcar('incompleto', 'Faltó: ' . implode(', ', $faltan));
    lead_responder(422, ['ok' => false, 'error' => 'Faltan datos: ' . implode(', ', $faltan) . '.']);
}

try {
    db()->beginTransaction();
    $cliente = buscar_cliente_parecido($mail, $telefono);
    $yaEstaba = $cliente !== null;
    $nuevo = [
        'contacto' => $nombre, 'tipo_negocio' => $tipo, 'telefono' => $telefono, 'mail' => $mail, 'localidad' => $localidad,
    ];
    if ($cliente) {
        // Cliente que ya estaba: solo se completan los datos vacíos, no se pisa nada.
        $c = fila('SELECT * FROM crm_clientes WHERE id = ?', [$cliente]);
        $upd = [];
        foreach ($nuevo as $k => $v) if ($v !== '' && trim((string) $c[$k]) === '') $upd[$k] = $v;
        actualizar('crm_clientes', $upd, $cliente);
    } else {
        $cliente = insertar('crm_clientes', $nuevo + ['nombre' => $negocio ?: $nombre, 'notas' => '']);
    }

    $detalleExtra = array_filter([
        // Si el cliente ya existía, el nombre del negocio que escribió queda en la consulta para revisarlo.
        $negocio !== '' && $yaEstaba ? "Negocio: $negocio" : '',
        $referido ? "Venía de: $referido" : '',
    ]);
    $consulta = insertar('crm_consultas', [
        'cliente_id' => $cliente, 'origen' => 'web', 'interes' => '',
        'mensaje' => $mensaje . ($detalleExtra ? "\n\n" . implode("\n", $detalleExtra) : ''),
        'proxima_accion' => 'Responder la consulta', 'proxima_fecha' => hoy(),
        'creado_por' => 'Formulario web', 'pagina' => $pagina, 'campania' => mb_substr($campania, 0, 300),
    ]);
    actividad($cliente, 'Entró la consulta por la web' . ($form ? " (formulario $form)" : '') . '.', $consulta);
    $marcar('ok', '', $consulta);
    db()->commit();
} catch (Throwable $e) {
    if (db()->inTransaction()) db()->rollBack();
    error_log('CRM Dunber (lead web): ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    try { $marcar('error', $e->getMessage()); } catch (Throwable $e2) {}
    lead_responder(500, ['ok' => false, 'error' => 'No se pudo guardar la consulta.']);
}

lead_responder(200, ['ok' => true]);
