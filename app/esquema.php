<?php
/*
 * Tablas del sistema. Se crean solas la primera vez que se abre.
 * Todas llevan el prefijo crm_ y nunca se toca otra tabla de la base.
 */

declare(strict_types=1);

function crm_crear_esquema(PDO $pdo): void
{
    // Seguridad: si ya hay tablas crm_ que no son de este sistema, no se toca nada.
    $propias = ['crm_version', 'crm_usuarios', 'crm_ingresos_fallidos', 'crm_config', 'crm_clientes', 'crm_consultas', 'crm_pedidos', 'crm_documentos', 'crm_actividad', 'crm_leads_web'];
    $hay = $pdo->query("SHOW TABLES LIKE 'crm\\_%'")->fetchAll(PDO::FETCH_COLUMN);
    $ajenas = array_diff($hay, $propias);
    $sinVersion = $hay && !in_array('crm_version', $hay, true);
    if ($ajenas || $sinVersion) {
        throw new UsuarioError('La base ya tiene tablas que empiezan con crm_ y no son de este sistema (' . implode(', ', $hay) . '). No se tocó nada. Usá otra base o avisá para cambiar el prefijo.');
    }

    $motor = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $sql = [
        "CREATE TABLE IF NOT EXISTS crm_version (version INT NOT NULL PRIMARY KEY) $motor",

        "CREATE TABLE IF NOT EXISTS crm_usuarios (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(160) NOT NULL UNIQUE,
            nombre VARCHAR(80) NOT NULL DEFAULT '',
            pass_hash VARCHAR(255) NOT NULL,
            es_admin TINYINT(1) NOT NULL DEFAULT 0,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            ultimo_ingreso DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) $motor",

        "CREATE TABLE IF NOT EXISTS crm_ingresos_fallidos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_hash CHAR(64) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (ip_hash, created_at)
        ) $motor",

        "CREATE TABLE IF NOT EXISTS crm_config (
            id TINYINT UNSIGNED PRIMARY KEY,
            nombre_empresa VARCHAR(120) NOT NULL DEFAULT 'Dunber',
            direccion VARCHAR(200) NOT NULL DEFAULT '',
            telefono VARCHAR(60) NOT NULL DEFAULT '',
            mail VARCHAR(160) NOT NULL DEFAULT '',
            intereses TEXT NOT NULL,
            tipos_negocio TEXT NOT NULL,
            repartidores TEXT NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) $motor",

        "CREATE TABLE IF NOT EXISTS crm_clientes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(160) NOT NULL,
            contacto VARCHAR(160) NOT NULL DEFAULT '',
            tipo_negocio VARCHAR(80) NOT NULL DEFAULT '',
            telefono VARCHAR(60) NOT NULL DEFAULT '',
            mail VARCHAR(160) NOT NULL DEFAULT '',
            direccion VARCHAR(200) NOT NULL DEFAULT '',
            localidad VARCHAR(120) NOT NULL DEFAULT '',
            provincia VARCHAR(80) NOT NULL DEFAULT 'La Rioja',
            mapa_url VARCHAR(500) NOT NULL DEFAULT '',
            contacto2_nombre VARCHAR(160) NOT NULL DEFAULT '',
            contacto2_telefono VARCHAR(60) NOT NULL DEFAULT '',
            contacto2_mail VARCHAR(160) NOT NULL DEFAULT '',
            notas TEXT NOT NULL,
            tel_clave VARCHAR(10) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (nombre), INDEX (localidad), INDEX (tel_clave), INDEX (mail)
        ) $motor",

        "CREATE TABLE IF NOT EXISTS crm_consultas (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            cliente_id INT UNSIGNED NOT NULL,
            origen VARCHAR(20) NOT NULL DEFAULT 'whatsapp',
            interes VARCHAR(160) NOT NULL DEFAULT '',
            mensaje TEXT NOT NULL,
            estado VARCHAR(20) NOT NULL DEFAULT 'nueva',
            motivo_perdida VARCHAR(300) NOT NULL DEFAULT '',
            proxima_accion VARCHAR(300) NOT NULL DEFAULT '',
            proxima_fecha DATE NULL,
            ultimo_contacto DATETIME NULL,
            creado_por VARCHAR(80) NOT NULL DEFAULT '',
            pagina VARCHAR(300) NOT NULL DEFAULT '',
            campania VARCHAR(300) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (estado), INDEX (created_at),
            FOREIGN KEY (cliente_id) REFERENCES crm_clientes(id) ON DELETE CASCADE
        ) $motor",

        "CREATE TABLE IF NOT EXISTS crm_pedidos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            cliente_id INT UNSIGNED NOT NULL,
            consulta_id INT UNSIGNED NULL,
            detalle TEXT NOT NULL,
            fecha_entrega DATE NULL,
            franja VARCHAR(60) NOT NULL DEFAULT '',
            direccion_entrega VARCHAR(200) NOT NULL DEFAULT '',
            repartidor VARCHAR(80) NOT NULL DEFAULT '',
            estado VARCHAR(20) NOT NULL DEFAULT 'nuevo',
            notas TEXT NOT NULL,
            creado_por VARCHAR(80) NOT NULL DEFAULT '',
            entregado_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (estado), INDEX (fecha_entrega),
            FOREIGN KEY (cliente_id) REFERENCES crm_clientes(id) ON DELETE CASCADE,
            FOREIGN KEY (consulta_id) REFERENCES crm_consultas(id) ON DELETE SET NULL
        ) $motor",

        "CREATE TABLE IF NOT EXISTS crm_documentos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            cliente_id INT UNSIGNED NOT NULL,
            nombre VARCHAR(200) NOT NULL,
            archivo VARCHAR(255) NOT NULL,
            tipo VARCHAR(120) NOT NULL DEFAULT '',
            subido_por VARCHAR(80) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (cliente_id) REFERENCES crm_clientes(id) ON DELETE CASCADE
        ) $motor",

        "CREATE TABLE IF NOT EXISTS crm_actividad (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            cliente_id INT UNSIGNED NOT NULL,
            consulta_id INT UNSIGNED NULL,
            pedido_id INT UNSIGNED NULL,
            texto VARCHAR(1000) NOT NULL,
            cuando DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (cliente_id, cuando),
            FOREIGN KEY (cliente_id) REFERENCES crm_clientes(id) ON DELETE CASCADE,
            FOREIGN KEY (consulta_id) REFERENCES crm_consultas(id) ON DELETE SET NULL,
            FOREIGN KEY (pedido_id) REFERENCES crm_pedidos(id) ON DELETE SET NULL
        ) $motor",

        // Copia de cada envío del formulario de dunber.com.ar, tal como llegó, aunque después falle
        // el alta de la consulta: así ningún lead se pierde y se puede ver qué pasó.
        "CREATE TABLE IF NOT EXISTS crm_leads_web (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_hash CHAR(64) NOT NULL,
            datos TEXT NOT NULL,
            pagina VARCHAR(300) NOT NULL DEFAULT '',
            resultado VARCHAR(20) NOT NULL DEFAULT 'recibido',
            detalle VARCHAR(300) NOT NULL DEFAULT '',
            consulta_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (ip_hash, created_at), INDEX (created_at),
            FOREIGN KEY (consulta_id) REFERENCES crm_consultas(id) ON DELETE SET NULL
        ) $motor",
    ];
    foreach ($sql as $s) $pdo->exec($s);
    crm_migrar($pdo);

    // Datos base (solo si está vacío)
    if (!(int) $pdo->query('SELECT COUNT(*) FROM crm_config')->fetchColumn()) {
        $st = $pdo->prepare('INSERT INTO crm_config (id, nombre_empresa, telefono, mail, intereses, tipos_negocio, repartidores) VALUES (1, ?, ?, ?, ?, ?, ?)');
        $st->execute([
            'Dunber', '+54 9 3826 40-1559', 'hola@dunber.com.ar',
            json_encode(['Gaseosas', 'Aguas', 'Cervezas', 'Vinos', 'Aperitivos', 'Jugos', 'Abrir cuenta nueva'], JSON_UNESCAPED_UNICODE),
            json_encode(['Kiosco', 'Supermercado', 'Almacén', 'Restaurant', 'Bar', 'Mayorista'], JSON_UNESCAPED_UNICODE),
            json_encode([], JSON_UNESCAPED_UNICODE),
        ]);
    }

    $pdo->exec('DELETE FROM crm_version');
    $pdo->exec('INSERT INTO crm_version (version) VALUES (' . CRM_VERSION_ESQUEMA . ')');
}

/* Cambios sobre una base que ya estaba andando (las tablas nuevas las crea el CREATE TABLE IF NOT EXISTS de arriba). */
function crm_migrar(PDO $pdo): void
{
    $columna = function (string $tabla, string $col) use ($pdo): bool {
        $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $st->execute([$tabla, $col]);
        return (bool) $st->fetchColumn();
    };
    $indice = function (string $tabla, string $col) use ($pdo): bool {
        $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND SEQ_IN_INDEX = 1');
        $st->execute([$tabla, $col]);
        return (bool) $st->fetchColumn();
    };

    // Versión 2: leads de la web, búsqueda rápida de clientes repetidos y de dónde vino cada consulta.
    if (!$columna('crm_clientes', 'tel_clave')) $pdo->exec("ALTER TABLE crm_clientes ADD COLUMN tel_clave VARCHAR(10) NOT NULL DEFAULT '' AFTER notas");
    if (!$indice('crm_clientes', 'tel_clave')) $pdo->exec('ALTER TABLE crm_clientes ADD INDEX (tel_clave)');
    if (!$indice('crm_clientes', 'mail')) $pdo->exec('ALTER TABLE crm_clientes ADD INDEX (mail)');
    if (!$columna('crm_consultas', 'pagina')) $pdo->exec("ALTER TABLE crm_consultas ADD COLUMN pagina VARCHAR(300) NOT NULL DEFAULT '' AFTER creado_por");
    if (!$columna('crm_consultas', 'campania')) $pdo->exec("ALTER TABLE crm_consultas ADD COLUMN campania VARCHAR(300) NOT NULL DEFAULT '' AFTER pagina");
    if (!$indice('crm_consultas', 'created_at')) $pdo->exec('ALTER TABLE crm_consultas ADD INDEX (created_at)');

    // Completa tel_clave de los clientes que ya estaban cargados.
    $upd = $pdo->prepare('UPDATE crm_clientes SET tel_clave = ? WHERE id = ?');
    foreach ($pdo->query("SELECT id, telefono FROM crm_clientes WHERE tel_clave = '' AND telefono <> ''")->fetchAll() as $c) {
        $u = tel_clave((string) $c['telefono']);
        if ($u !== '') $upd->execute([$u, $c['id']]);
    }
}
