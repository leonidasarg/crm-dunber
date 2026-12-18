<?php
/* Piezas de pantalla que se repiten. */

declare(strict_types=1);

function sel(bool $c): string { return $c ? ' selected' : ''; }
function chk(bool $c): string { return $c ? ' checked' : ''; }

/** Lista con opción "Otro" para escribir (intereses, tipo de negocio). Se lee con lista_otro_form($name). */
function campo_lista_otro(string $id, string $name, string $label, array $opciones, string $valor = '', string $placeholder = '', bool $vacio = true): string
{
    $lista = array_values(array_filter($opciones, fn($t) => lower($t) !== 'otro'));
    $esOtro = $valor !== '' && !in_array($valor, $lista, true);
    $opcion = $esOtro ? 'Otro' : $valor;
    $o = $vacio ? '<option value=""' . sel($opcion === '') . '>Sin definir</option>' : '';
    foreach ($lista as $t) $o .= '<option' . sel($opcion === $t) . '>' . h($t) . '</option>';
    $o .= '<option value="Otro"' . sel($opcion === 'Otro') . '>Otro (escribir cuál)</option>';
    return '<div class="field"><label for="' . h($id) . '">' . h($label) . '</label><select id="' . h($id) . '" name="' . h($name) . '_sel" data-lista-otro>' . $o . '</select></div>'
        . '<div class="field" data-otro' . ($opcion === 'Otro' ? '' : ' hidden') . '><label for="' . h($id) . '-otro">¿Cuál?</label>'
        . '<input id="' . h($id) . '-otro" name="' . h($name) . '_otro" value="' . h($esOtro ? $valor : '') . '" placeholder="' . h($placeholder) . '"></div>';
}
function lista_otro_form(string $name): string
{
    $s = txt($name . '_sel', 120);
    if ($s === '' && tiene($name)) return txt($name, 120);
    return $s === 'Otro' ? (txt($name . '_otro', 120) ?: 'Otro') : $s;
}

/** Quién reparte: lista de Configuración (con "Otro") o, si no hay lista, texto libre. Se lee con lista_otro_form('repartidor'). */
function campo_repartidor(string $id, array $lista, string $valor = ''): string
{
    if (!$lista) return '<div class="field"><label for="' . h($id) . '">Reparte</label><input id="' . h($id) . '" name="repartidor" value="' . h($valor) . '" placeholder="Nombre o camión"></div>';
    return campo_lista_otro($id, 'repartidor', 'Reparte', $lista, $valor, 'Nombre o camión');
}

function opciones_origen(string $actual): string
{
    $o = '';
    foreach (ORIGEN as $k => $v) $o .= '<option value="' . h($k) . '"' . sel($k === $actual) . '>' . h($v) . '</option>';
    return $o;
}

/**
 * Buscador de clientes por nombre, teléfono o mail (lo maneja sistema.js).
 * Deja en el formulario: cliente_id (vacío si es nuevo), nombre, telefono, mail y, si se pide, el segundo contacto.
 */
function buscador_cliente(?array $inicial = null, bool $editable = true, bool $ubicacion = true): string
{
    $clientes = array_map(fn($c) => [
        'id' => (int) $c['id'], 'nombre' => $c['nombre'], 'contacto' => $c['contacto'], 'telefono' => $c['telefono'], 'mail' => $c['mail'],
        'tipo_negocio' => $c['tipo_negocio'], 'direccion' => $c['direccion'], 'localidad' => $c['localidad'],
    ], filas('SELECT id, nombre, contacto, telefono, mail, tipo_negocio, direccion, localidad FROM crm_clientes ORDER BY nombre'));
    $datos = h(json_encode(['clientes' => $clientes, 'inicial' => $inicial ? (int) $inicial['id'] : null, 'editable' => $editable, 'ubicacion' => $ubicacion,
        'tipos' => config()['tipos_negocio']], JSON_UNESCAPED_UNICODE));
    // Sin JavaScript se puede cargar igual como cliente nuevo.
    return '<div class="stack g16" data-buscador="' . $datos . '">'
        . '<noscript><div class="grid-auto"><div class="field"><label>Nombre del negocio</label><input name="nombre" required></div>'
        . '<div class="field"><label>Teléfono</label><input name="telefono" type="tel"></div><div class="field"><label>Localidad</label><input name="localidad"></div></div></noscript>'
        . '</div>';
}

/** Ventana (dialog) que se abre con un botón. */
function ventana(string $titulo, string $boton, string $contenido, string $clase = 'btn'): string
{
    $id = 'v' . bin2hex(random_bytes(4));
    return '<button type="button" class="' . h($clase) . '" data-abrir="' . $id . '">' . $boton . '</button>'
        . '<dialog id="' . $id . '" class="ventana" aria-label="' . h($titulo) . '"><div class="row between center g12" style="padding: 20px 24px 0">'
        . '<h2 style="font-size: 21px">' . h($titulo) . '</h2><button type="button" class="btn btn-sm" aria-label="Cerrar" data-cerrar>✕</button></div>'
        . $contenido . '</dialog>';
}

/** Pestañas: $paneles = [id => [label, html]]. La elegida queda en ?tab=. */
function pestanas(array $paneles, string $inicial = '', string $etiqueta = 'Secciones'): string
{
    $activa = array_key_exists($inicial, $paneles) ? $inicial : array_key_first($paneles);
    $tabs = '';
    $cuerpo = '';
    foreach ($paneles as $id => [$label, $html]) {
        $on = $id === $activa;
        $tabs .= '<button id="tab-' . h($id) . '" role="tab" type="button" aria-selected="' . ($on ? 'true' : 'false') . '" aria-controls="panel-' . h($id) . '" tabindex="' . ($on ? 0 : -1) . '" data-tab="' . h($id) . '">' . h($label) . '</button>';
        $cuerpo .= '<div role="tabpanel" id="panel-' . h($id) . '" aria-labelledby="tab-' . h($id) . '" class="tab-panel"' . ($on ? '' : ' hidden') . '>' . $html . '</div>';
    }
    return '<div class="stack g20" data-pestanas><div role="tablist" class="tabs" aria-label="' . h($etiqueta) . '">' . $tabs . '</div>' . $cuerpo . '</div>';
}

/** Formulario POST hacia una acción. */
function form_accion(string $accion, string $extra = ''): string
{
    return '<form method="post" action="' . h(url('/accion/' . $accion)) . '"' . $extra . '>' . campo_csrf();
}
function oculto(string $k, $v): string { return '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">'; }
