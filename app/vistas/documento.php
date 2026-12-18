<?php
/* Muestra o descarga un documento subido (solo con sesión iniciada). */
$d = fila('SELECT * FROM crm_documentos WHERE id = ?', [$docId]);
$ruta = $d ? carpeta_documentos() . '/' . basename($d['archivo']) : '';
if (!$d || !is_file($ruta)) { http_response_code(404); exit('No se encontró el documento.'); }
$ext = lower(pathinfo($d['archivo'], PATHINFO_EXTENSION));
$enLinea = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif'], true);
$tipos = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
$nombre = trim(preg_replace('/[^\w\sáéíóúñÁÉÍÓÚÑ.-]/u', '', $d['nombre']) ?? '') ?: 'documento';
if (!str_ends_with(lower($nombre), ".$ext")) $nombre .= ".$ext";
header('Content-Type: ' . ($tipos[$ext] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
header('Content-Length: ' . filesize($ruta));
header('Cache-Control: private, no-store');
header('Content-Disposition: ' . ($enLinea ? 'inline' : 'attachment') . '; filename="documento.' . $ext . '"; filename*=UTF-8\'\'' . rawurlencode($nombre));
readfile($ruta);
