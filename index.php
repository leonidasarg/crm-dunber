<?php
/* CRM Dunber · todas las pantallas pasan por acá. */

declare(strict_types=1);

require __DIR__ . '/app/base.php';
require __DIR__ . '/app/crm.php';
require __DIR__ . '/app/ui.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$ruta = parse_url(ruta_pedida(), PHP_URL_PATH) ?: '/';
$ruta = rawurldecode($ruta);
if (base_url() !== '' && str_starts_with($ruta, base_url())) $ruta = substr($ruta, strlen(base_url()));
$ruta = '/' . trim($ruta, '/');
if ($ruta === '/index.php') $ruta = '/';
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    db();
} catch (Throwable $e) {
    error_log('CRM Dunber: ' . $e->getMessage());
    http_response_code(500);
    exit(h(crm_motivo_db($e)));
}

// Formulario de contacto de dunber.com.ar (sin sesión, ver app/api_lead.php)
if ($ruta === '/api/lead') { require __DIR__ . '/app/api_lead.php'; exit; }

iniciar_sesion();

$hayUsuarios = (int) valor('SELECT COUNT(*) FROM crm_usuarios') > 0;

// Sin usuarios todavía: primero se crea el administrador.
if (!$hayUsuarios && $ruta !== '/instalar') ir('/instalar');

if ($ruta === '/instalar') { require __DIR__ . '/app/vistas/instalar.php'; exit; }
if ($ruta === '/login') { require __DIR__ . '/app/vistas/login.php'; exit; }

if (!yo()) {
    if ($metodo === 'POST') { http_response_code(401); exit('Tu sesión se cerró. Volvé a entrar.'); }
    ir('/login');
}

// Acciones (formularios)
if (preg_match('#^/accion/([a-z0-9-]+)$#', $ruta, $m)) {
    if ($metodo !== 'POST') ir('/');
    verificar_csrf();
    require __DIR__ . '/app/acciones.php';
    $fn = 'accion_' . str_replace('-', '_', $m[1]);
    if (!function_exists($fn)) { http_response_code(404); exit('Acción desconocida.'); }
    if (!es_admin() && in_array(substr($fn, 7), ACCIONES_SOLO_ADMIN, true)) {
        $_SESSION['error'] = 'Tu usuario es de operador: eso lo hace un administrador.';
        http_response_code(403);
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') exit(json_encode(['ok' => false, 'error' => $_SESSION['error']]));
        ir('/');
    }
    try {
        db()->beginTransaction();
        $fn();
        if (db()->inTransaction()) db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        if (!$e instanceof UsuarioError) error_log('CRM Dunber: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        $msg = $e instanceof UsuarioError ? $e->getMessage() : 'No se pudo guardar. Probá de nuevo.';
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') { header('Content-Type: application/json'); exit(json_encode(['ok' => false, 'error' => $msg])); }
        $_SESSION['error'] = $msg;
        $volver = $_SERVER['HTTP_REFERER'] ?? '';
        header('Location: ' . ($volver && parse_url($volver, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '') ? $volver : url('/')), true, 303);
    }
    exit;
}

// Archivos (no llevan el diseño del sistema)
if (preg_match('#^/documentos/(\d+)$#', $ruta, $m)) { $docId = (int) $m[1]; require __DIR__ . '/app/vistas/documento.php'; exit; }

// Pantallas
$rutas = [
    '/' => 'inicio', '/consultas' => 'consultas', '/consultas/nueva' => 'consulta_nueva',
    '/pedidos' => 'pedidos', '/pedidos/nuevo' => 'pedido_nuevo',
    '/clientes' => 'clientes', '/clientes/nuevo' => 'cliente_nuevo',
    '/configuracion' => 'configuracion', '/diagnostico' => 'diagnostico',
];
$vista = $rutas[$ruta] ?? null;
if ($vista === 'diagnostico' && !es_admin()) $vista = null;

if (!$vista) {
    http_response_code(404);
    $vista = 'no_encontrado';
}

$titulo = '';
ob_start();
require __DIR__ . "/app/vistas/$vista.php";
$contenido = ob_get_clean();
require __DIR__ . '/app/vistas/_layout.php';
