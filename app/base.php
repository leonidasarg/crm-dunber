<?php
/*
 * CRM Dunber · base: configuración, base de datos, sesión y funciones comunes.
 * Los datos de la base van en crm-dunber-config.php, fuera de la carpeta pública del subdominio
 * (o en app/config.php, que el servidor no deja abrir desde el navegador).
 */

declare(strict_types=1);

date_default_timezone_set('America/Argentina/Buenos_Aires');
mb_internal_encoding('UTF-8');

const CRM_VERSION_ESQUEMA = 2;

function crm_cfg_archivo(): array
{
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $candidatos = [
        dirname(__DIR__, 3) . '/crm-dunber-config.php',       // fuera de public_html (si el subdominio está en public_html/crm)
        __DIR__ . '/config.php',                               // dentro de app/ (el servidor no la sirve)
    ];
    foreach ($candidatos as $f) {
        if (is_file($f)) { $cfg = require $f; $GLOBALS['crm_cfg_usado'] = $f; return $cfg; }
    }
    http_response_code(500);
    exit('Falta la configuración: copiá config.ejemplo.php como app/config.php (o crm-dunber-config.php fuera de la carpeta pública) y completá los datos de la base.');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = crm_cfg_archivo();
        $GLOBALS['crm_db_etapa'] = 'conectar';
        // En Windows "localhost" prueba primero IPv6 (::1) y MySQL tarda ~1 s en rechazarlo:
        // se usa 127.0.0.1 directo y "localhost" queda solo de respaldo.
        $hosts = strtolower($c['db_host']) === 'localhost' ? ['127.0.0.1', 'localhost'] : [$c['db_host']];
        foreach ($hosts as $i => $host) {
            try {
                $pdo = new PDO(
                    "mysql:host={$host};dbname={$c['db_name']};charset=utf8mb4",
                    $c['db_user'],
                    $c['db_pass'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
                );
                break;
            } catch (PDOException $e) {
                if ($i === count($hosts) - 1) throw $e;
            }
        }
        $pdo->exec("SET time_zone = '-03:00'");
        $GLOBALS['crm_db_etapa'] = 'tablas';
        crm_esquema($pdo);
        $GLOBALS['crm_db_etapa'] = 'listo';
    }
    return $pdo;
}

/** Crea las tablas del sistema la primera vez (todas con prefijo crm_ para no mezclarse con las de la web). */
function crm_esquema(PDO $pdo): void
{
    $existe = $pdo->query("SHOW TABLES LIKE 'crm\\_version'")->fetchColumn();
    if ($existe && (int) $pdo->query('SELECT version FROM crm_version')->fetchColumn() >= CRM_VERSION_ESQUEMA) return;
    require_once __DIR__ . '/esquema.php';
    crm_crear_esquema($pdo);
}

// ---------------------------------------------------------------
// Consultas a la base
// ---------------------------------------------------------------
function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}
function filas(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function fila(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function valor(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function insertar(string $tabla, array $datos): int
{
    $datos = con_tel_clave($tabla, $datos);
    $cols = array_keys($datos);
    q("INSERT INTO $tabla (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($datos));
    return (int) db()->lastInsertId();
}
function actualizar(string $tabla, array $datos, int $id): void
{
    $datos = con_tel_clave($tabla, $datos);
    if (!$datos) return;
    $set = implode(',', array_map(fn($k) => "$k = ?", array_keys($datos)));
    q("UPDATE $tabla SET $set WHERE id = ?", [...array_values($datos), $id]);
}
/**
 * Teléfono reducido a los 10 dígitos de la numeración argentina (código de área + número),
 * para reconocer el mismo número escrito como "+54 9 380 412-3456", "0380 15 4123456" o "380 4123456".
 * Si no tiene forma de número argentino, quedan sus últimos 8 dígitos.
 */
function tel_clave(string $tel): string
{
    $d = preg_replace('/\D/', '', $tel) ?? '';
    if (strlen($d) < 8) return '';
    if (str_starts_with($d, '54') && strlen($d) >= 12) $d = substr($d, 2);
    if (strlen($d) === 11 && $d[0] === '9') $d = substr($d, 1);
    if ($d[0] === '0') $d = substr($d, 1);
    if (strlen($d) === 12) {
        // El 15 de los celulares va después del código de área (2, 3 o 4 dígitos)
        foreach ([2, 3, 4] as $i) if (substr($d, $i, 2) === '15') { $d = substr($d, 0, $i) . substr($d, $i + 2); break; }
    }
    return strlen($d) === 10 ? $d : substr($d, -8);
}
/** Cada vez que se guarda el teléfono de un cliente, se guarda también su versión para buscar repetidos. */
function con_tel_clave(string $tabla, array $datos): array
{
    if ($tabla === 'crm_clientes' && array_key_exists('telefono', $datos)) $datos['tel_clave'] = tel_clave((string) $datos['telefono']);
    return $datos;
}
function actividad(int $cliente, string $texto, ?int $consulta = null, ?int $pedido = null): void
{
    insertar('crm_actividad', ['cliente_id' => $cliente, 'consulta_id' => $consulta, 'pedido_id' => $pedido, 'texto' => $texto, 'cuando' => ahora()]);
}

// ---------------------------------------------------------------
// Direcciones
// ---------------------------------------------------------------
function base_url(): string
{
    static $b = null;
    if ($b === null) {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        // En crm.dunber.com.ar el web.config de la raíz reescribe todo a /crm sin mostrarlo:
        // si la dirección pedida no empieza con la carpeta, el CRM se sirve desde la raíz.
        $pedida = parse_url(ruta_pedida(), PHP_URL_PATH) ?: '/';
        if ($b !== '' && $pedida !== $b && !str_starts_with($pedida, $b . '/')) $b = '';
    }
    return $b;
}
// La dirección que pidió el navegador, antes de cualquier reescritura de IIS.
function ruta_pedida(): string
{
    return (string) ($_SERVER['HTTP_X_ORIGINAL_URL'] ?? $_SERVER['REQUEST_URI'] ?? '/');
}
function url(string $ruta = '/', array $params = []): string
{
    $params = array_filter($params, fn($v) => $v !== null && $v !== '' && $v !== false);
    return base_url() . $ruta . ($params ? '?' . http_build_query($params) : '');
}
function asset(string $f): string
{
    $v = @filemtime(dirname(__DIR__) . '/assets/' . $f) ?: 1;
    return base_url() . '/assets/' . $f . '?v=' . $v;
}
function ir(string $ruta, array $params = []): void
{
    // Si una acción redirige a mitad de camino, primero se guarda lo hecho.
    try { $pdo = db(); if ($pdo->inTransaction()) $pdo->commit(); } catch (Throwable $e) {}
    header('Location: ' . url($ruta, $params), true, 303);
    exit;
}

// ---------------------------------------------------------------
// Sesión, usuarios y seguridad
// ---------------------------------------------------------------
function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('crm_dunber');
    session_set_cookie_params(['lifetime' => 0, 'path' => base_url() ?: '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
function csrf(): string { return $_SESSION['csrf'] ?? ''; }
function campo_csrf(): string { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }
function verificar_csrf(): void
{
    if (!hash_equals(csrf(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('La página estaba abierta hace mucho. Volvé atrás, recargá y probá de nuevo.');
    }
}

/** Usuario con sesión iniciada, o null. */
function yo(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['usuario_id'])) {
            $u = fila('SELECT id, email, nombre, es_admin FROM crm_usuarios WHERE id = ? AND activo = 1', [$_SESSION['usuario_id']]);
            if (!$u) unset($_SESSION['usuario_id']);
        }
    }
    return $u;
}
function mi_nombre(): string
{
    $u = yo();
    return $u ? (trim($u['nombre']) ?: explode('@', $u['email'])[0]) : 'Sin nombre';
}

/*
 * Roles: el administrador ve todo y maneja la configuración y el equipo.
 * El operador (vendedores, depósito) trabaja con consultas, pedidos y clientes, pero no borra ni configura.
 */
function es_admin(): bool { return (bool) (yo()['es_admin'] ?? false); }
function rol_txt(bool $admin): string { return $admin ? 'Administrador' : 'Operador'; }
/** Acciones que solo hace un administrador. */
const ACCIONES_SOLO_ADMIN = [
    'borrar_consulta', 'borrar_pedido', 'borrar_cliente', 'guardar_empresa', 'agregar_a_lista', 'quitar_de_lista', 'crear_usuario', 'editar_usuario',
];
function ip_hash(): string { return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|crm-dunber'); }

// ---------------------------------------------------------------
// Formularios
// ---------------------------------------------------------------
function txt(string $k, int $max = 5000): string
{
    $v = trim((string) ($_POST[$k] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}
function tiene(string $k): bool { return array_key_exists($k, $_POST); }
function fecha_o_null(string $k): ?string { $v = txt($k, 10); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null; }
function num_o_null(string $k): ?int { $v = preg_replace('/\D/', '', txt($k, 20)); return $v === '' ? null : (int) $v; }
/** Monto escrito a mano: "1.250.000" o "1250000,50" -> 1250000 */
function monto(string $k): int
{
    $v = str_replace('.', '', txt($k, 30));
    $v = str_replace(',', '.', $v);
    return (int) round((float) preg_replace('/[^\d.]/', '', $v));
}
function id_get(string $k = 'id'): int { return (int) ($_GET[$k] ?? 0); }
function get(string $k): string { return trim((string) ($_GET[$k] ?? '')); }

// ---------------------------------------------------------------
// Formato
// ---------------------------------------------------------------
function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function money($n): string
{
    $n = (int) round((float) $n);
    return ($n < 0 ? '-$ ' : '$ ') . number_format(abs($n), 0, ',', '.');
}
function chip(string $tono): string { return "chip c-$tono"; }
function iniciales(string $nombre): string
{
    $p = array_slice(preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY), 0, 2);
    return implode('', array_map(fn($x) => mb_strtoupper(mb_substr($x, 0, 1)), $p));
}
function wa_numero(string $tel): string { return preg_replace('/\D/', '', $tel) ?? ''; }
function minus_inicial(string $s): string { return mb_strtolower(mb_substr($s, 0, 1)) . mb_substr($s, 1); }
function capitalizar(string $s): string { return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1); }
function lower(string $s): string { return mb_strtolower($s); }
function nro(int $n): string { return str_pad((string) $n, 4, '0', STR_PAD_LEFT); }
function json_lista(?string $s): array { $v = json_decode((string) $s, true); return is_array($v) ? $v : []; }

// ---------------------------------------------------------------
// Fechas (las de calendario como texto YYYY-MM-DD, siempre hora de Buenos Aires)
// ---------------------------------------------------------------
const DIAS = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
const DIAS_LARGO = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const MESES_LARGO = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

function hoy(): string { return date('Y-m-d'); }
function ahora(): string { return date('Y-m-d H:i:s'); }
function sumar_dias(string $d, int $n): string { return date('Y-m-d', strtotime("$d 12:00:00 " . ($n >= 0 ? '+' : '') . "$n days")); }
function dias_entre(string $a, string $b): int { return (int) round((strtotime("$b 12:00:00") - strtotime("$a 12:00:00")) / 86400); }
function dia_semana(string $d): int { return (int) date('w', strtotime("$d 12:00:00")); }
function fecha_de_ts(?string $ts): string { return $ts ? substr($ts, 0, 10) : ''; }
function fecha_corta(?string $d, bool $anio = true): string
{
    if (!$d) return 'Sin fecha';
    $t = strtotime("$d 12:00:00");
    return DIAS[(int) date('w', $t)] . ' ' . (int) date('j', $t) . ' ' . MESES[(int) date('n', $t) - 1] . ($anio ? ' ' . date('Y', $t) : '');
}
function fecha_larga(?string $d): string
{
    if (!$d) return 'Fecha a definir';
    $t = strtotime("$d 12:00:00");
    return DIAS_LARGO[(int) date('w', $t)] . ' ' . (int) date('j', $t) . ' de ' . MESES_LARGO[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}
/** "28 de noviembre de 2026" */
function fecha_sin_dia(?string $d): string { return preg_replace('/^\S+ /u', '', fecha_larga($d)); }
function ddmm(?string $d): string { if (!$d) return ''; [, $m, $dd] = explode('-', substr($d, 0, 10)); return "$dd/$m"; }
function partes(string $d): array
{
    $t = strtotime("$d 12:00:00");
    return ['wd' => mb_strtoupper(DIAS[(int) date('w', $t)]), 'day' => (string) (int) date('j', $t), 'mon' => mb_strtoupper(MESES[(int) date('n', $t) - 1])];
}
function nombre_mes(int $anio, int $mes0): string { return capitalizar(MESES_LARGO[$mes0]) . " $anio"; }
function cuando_relativo(string $d, ?string $ref = null): string
{
    $n = dias_entre($ref ?? hoy(), $d);
    if ($n === 0) return 'Hoy';
    if ($n === 1) return 'Mañana';
    if ($n === -1) return 'Ayer';
    return $n > 0 ? "En $n días" : 'Hace ' . -$n . ' días';
}
function hace_cuanto(?string $ts): string
{
    if (!$ts) return 'Sin contacto';
    $min = (int) floor((time() - strtotime($ts)) / 60);
    if ($min < 1) return 'Recién';
    if ($min < 60) return "Hace $min min";
    $hs = intdiv($min, 60);
    if ($hs < 24) return "Hace $hs " . ($hs === 1 ? 'hora' : 'horas');
    $dias = dias_entre(fecha_de_ts($ts), hoy());
    return $dias <= 1 ? 'Ayer' : "Hace $dias días";
}
function cuando_corto(string $ts): string
{
    $f = fecha_de_ts($ts);
    $n = dias_entre($f, hoy());
    $hora = substr($ts, 11, 5);
    if ($n === 0) return "Hoy $hora";
    if ($n === 1) return "Ayer $hora";
    return DIAS[dia_semana($f)] . ' ' . ddmm($f);
}
function saludo(): string { $hs = (int) date('G'); return $hs < 13 ? 'Buenos días' : ($hs < 20 ? 'Buenas tardes' : 'Buenas noches'); }

/** Error con un mensaje para mostrarle al usuario. */
class UsuarioError extends RuntimeException {}
function falla(string $msg): void { throw new UsuarioError($msg); }

/** Mensaje de error de la última acción (se muestra una vez). */
function error_flash(): string { $e = $_SESSION['error'] ?? ''; unset($_SESSION['error']); return (string) $e; }

const MARCA = [
    'nombre' => 'Dunber',
    'bajada' => 'Distribuidora de bebidas',
    'logoOscuro' => 'marca/logo-dunber-blanco.webp',  // sobre el menú oscuro
    'logoClaro' => 'marca/logo-dunber-rojo.webp',     // sobre fondo claro (login)
];

/** Explica en criollo por qué no anduvo la base (sin mostrar datos sensibles). */
function crm_motivo_db(Throwable $e): string
{
    $info = $e instanceof PDOException ? (string) ($e->errorInfo[1] ?? $e->getCode()) : '';
    if (preg_match('/\[(\d{4})\]/', $e->getMessage(), $m)) $info = $m[1];
    $cual = basename((string) ($GLOBALS['crm_cfg_usado'] ?? '?'));
    if ($e instanceof UsuarioError) return $e->getMessage();
    if (($GLOBALS['crm_db_etapa'] ?? '') === 'tablas') return "Se conectó a la base pero no pudo crear las tablas del sistema (código $info). Revisá que el usuario de la base tenga permiso para crear tablas.";
    $motivos = [
        '1045' => 'el usuario o la contraseña de la base no son correctos',
        '1044' => 'el usuario no tiene permiso sobre esa base',
        '1049' => 'la base de datos indicada no existe',
        '2002' => 'no se encontró el servidor de la base (revisá db_host)',
        '2005' => 'no se encontró el servidor de la base (revisá db_host)',
    ];
    return 'No se pudo conectar con la base de datos: ' . ($motivos[$info] ?? "error $info") . ". Se usó el archivo $cual.";
}
