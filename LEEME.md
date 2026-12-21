# CRM Dunber

Sistema para gestionar los leads, los pedidos y los clientes de Dunber (distribuidora de bebidas).
PHP 8 + MySQL, sin librerías externas. Pensado para el hosting Windows/IIS de DonWeb, en `crm.dunber.com.ar`.

## Qué tiene

- **Inicio**: consultas sin responder, entregas de hoy y mañana, pedidos en reparto, alertas (consulta nueva, entrega atrasada, pedido para preparar, retomar contacto).
- **Consultas** (leads): tablero por estado (nueva, contactada, propuesta enviada, seguimiento, ganada, perdida), se arrastran las fichas; historial de contactos, próxima acción y motivo de pérdida. Desde una consulta se carga el pedido y la consulta pasa a ganada.
- **Pedidos**: tablero por estado (nuevo, preparando, en reparto, entregado, cancelado) con botón para avanzar, fecha y franja de entrega, repartidor y dirección.
- **Clientes**: negocio, tipo de negocio, contacto, ubicación con mapa, filtros por localidad y tipo, historial, pedidos, consultas y documentos.
- **Configuración**: datos de la empresa, listas (qué le interesa, tipos de negocio, repartidores), usuarios (administrador u operador) y un diagnóstico de la base.

- **Leads de la web**: el formulario de dunber.com.ar manda cada consulta a `POST /api/lead` y entra como consulta nueva (origen Web), con la página y la campaña (utm) de donde vino. Si el teléfono o el mail ya son de un cliente, se suma a ese cliente. Cada envío queda copiado en `crm_leads_web` aunque falle, y los últimos se ven en Configuración → Diagnóstico.

No tiene precios, stock ni recorridos: la lista de precios sigue en el sistema de facturación.

## Instalación

1. Subir todos los archivos a la carpeta del subdominio (sin `app/config.php`).
2. Copiar `config.ejemplo.php` como `app/config.php` (o como `crm-dunber-config.php` fuera de `public_html`) y completar los datos de la base y una `clave_instalacion` larga.
3. Abrir el subdominio: las tablas se crean solas (todas empiezan con `crm_`; no se toca ninguna otra tabla de la base). Si la base ya tuviera tablas `crm_` de otra cosa, el sistema se frena sin tocar nada.
4. Crear el usuario administrador con la clave de instalación.
5. Activar el SSL de crm.dunber.com.ar en DonWeb: la web es https y el navegador no deja que mande el formulario a una dirección http.
6. Cuando el SSL del subdominio esté activo, en `web.config` pasar la regla "Siempre https" a `enabled="true"`.

Al actualizar los archivos, la base se pone al día sola en el primer pedido (columnas e índices nuevos, sin borrar nada).

Requisitos: PHP 8.0 o más nuevo con pdo_mysql y mbstring, MySQL 5.7+ o MariaDB 10.3+, módulo URL Rewrite de IIS.

Los documentos subidos se guardan en `crm-dunber-documentos/` fuera de `public_html` si se puede, o en `app/documentos/`, que el servidor no sirve.
