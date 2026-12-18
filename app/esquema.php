<?php
/*
 * Tablas del sistema. Se crean solas la primera vez que se abre.
 * Todas llevan el prefijo crm_ y nunca se toca otra tabla de la base.
 */

declare(strict_types=1);

function crm_crear_esquema(PDO $pdo): void
{
    // Seguridad: si ya hay tablas crm_ que no son de este sistema, no se toca nada.
    $propias = ['crm_version', 'crm_usuarios', 'crm_ingresos_fallidos', 'crm_config', 'crm_clientes', 'crm_consultas', 'crm_pedidos', 'crm_documentos', 'crm_actividad'];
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
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (nombre), INDEX (localidad)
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
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (estado),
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
    ];
    foreach ($sql as $s) $pdo->exec($s);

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
