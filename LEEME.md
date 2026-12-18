# CRM Dunber

Sistema para gestionar los leads, los pedidos y los clientes de Dunber (distribuidora de bebidas).
PHP 8 + MySQL, sin librerías externas. Pensado para el hosting Windows/IIS de DonWeb, en `crm.dunber.com.ar`.

## Qué tiene

- **Inicio**: consultas sin responder, entregas de hoy y mañana, pedidos en reparto, alertas (consulta nueva, entrega atrasada, pedido para preparar, retomar contacto).
- **Consultas** (leads): tablero por estado (nueva, contactada, propuesta enviada, seguimiento, ganada, perdida), se arrastran las fichas; historial de contactos, próxima acción y motivo de pérdida. Desde una consulta se carga el pedido y la consulta pasa a ganada.
- **Pedidos**: tablero por estado (nuevo, preparando, en reparto, entregado, cancelado) con botón para avanzar, fecha y franja de entrega, repartidor y dirección.
- **Clientes**: negocio, tipo de negocio, contacto, ubicación con mapa, filtros por localidad y tipo, historial, pedidos, consultas y documentos.
- **Configuración**: datos de la empresa, listas (qué le interesa, tipos de negocio, repartidores), usuarios (administrador u operador) y un diagnóstico de la base.

No tiene precios, stock ni recorridos: la lista de precios sigue en el sistema de facturación.

## Instalación

1. Subir todos los archivos a la carpeta del subdominio (sin `app/config.php`).
2. Copiar `config.ejemplo.php` como `crm-dunber-config.php` **una carpeta arriba** de la del subdominio (o como `app/config.php`) y completar los datos de la base y una `clave_instalacion` larga.
3. Abrir el subdominio: las tablas se crean solas (todas empiezan con `crm_`; no se toca ninguna otra tabla de la base). Si la base ya tuviera tablas `crm_` de otra cosa, el sistema se frena sin tocar nada.
4. Crear el usuario administrador con la clave de instalación.
5. Cuando el SSL del subdominio esté activo, en `web.config` pasar la regla "Siempre https" a `enabled="true"`.

Requisitos: PHP 8.0 o más nuevo con pdo_mysql y mbstring, MySQL 5.7+ o MariaDB 10.3+, módulo URL Rewrite de IIS.

Los documentos subidos se guardan en `crm-dunber-documentos/`, una carpeta arriba del subdominio (o en `app/documentos/`, que no se sirve).
