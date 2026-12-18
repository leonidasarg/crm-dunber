<?php
/*
 * Configuración del CRM Dunber.
 * Copiá este archivo como crm-dunber-config.php UNA CARPETA ARRIBA de la carpeta del subdominio
 * (recomendado), o como app/config.php. Nunca lo subas al repositorio con los datos reales.
 */
return [
    'db_host' => 'localhost',        // el servidor MySQL que muestra DonWeb en "Bases de datos"
    'db_name' => 'w210562_leads',
    'db_user' => 'USUARIO_DE_LA_BASE',
    'db_pass' => 'CONTRASEÑA_DE_LA_BASE',
    // Se pide una sola vez, para crear el primer usuario administrador.
    'clave_instalacion' => 'CAMBIAR_POR_UNA_CLAVE_LARGA',
];
