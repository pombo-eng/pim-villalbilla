<?php
// Recibe el formulario de propuestas y lo envía por correo a la PIM.
// No guarda nada en el servidor. Requiere PHP con mail() configurado en el alojamiento.
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const DESTINO = 'info@pim-villalbilla.org';
const REMITENTE = 'web@pim-villalbilla.org'; // debe ser un buzón del propio dominio

function responder(int $codigo, string $msg): void {
    http_response_code($codigo);
    echo json_encode(['ok' => $codigo === 200, 'mensaje' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}
function limpio(string $s, int $max): string {
    $s = trim(str_replace("\0", '', $s));
    return mb_substr($s, 0, $max);
}
function sin_saltos(string $s): string { return trim(preg_replace('/[\r\n]+/', ' ', $s)); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(405, 'Método no permitido.');

// Mismo origen: rechaza envíos desde otras webs
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
if ($origen !== '' && parse_url($origen, PHP_URL_HOST) !== $host) responder(403, 'Origen no permitido.');

// Campo trampa para robots: las personas no lo ven ni lo rellenan
if (!empty($_POST['web'])) responder(200, 'Gracias. Hemos recibido tu propuesta.');

// Límite sencillo: un envío cada 30 s por conexión
$marca = sys_get_temp_dir() . '/pim_form_' . md5($_SERVER['REMOTE_ADDR'] ?? 'x');
if (is_file($marca) && time() - filemtime($marca) < 30) responder(429, 'Espera unos segundos antes de enviar otra propuesta.');

$nombre = sin_saltos(limpio($_POST['personName'] ?? '', 100));
$zona = sin_saltos(limpio($_POST['zone'] ?? '', 80));
$tema = sin_saltos(limpio($_POST['topic'] ?? '', 120));
$correo = sin_saltos(limpio($_POST['contactEmail'] ?? '', 150));
$texto = limpio($_POST['proposal'] ?? '', 4000);

if (mb_strlen($texto) < 10) responder(422, 'Cuéntanos tu propuesta con algo más de detalle.');
if (empty($_POST['consent'])) responder(422, 'Necesitamos que aceptes la información sobre privacidad.');
if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) responder(422, 'El correo no parece válido.');

$asunto = '=?UTF-8?B?' . base64_encode("Propuesta vecinal: $tema · $zona") . '?=';
$cuerpo = "Zona: $zona\nTema: $tema\nNombre: " . ($nombre ?: '—') . "\nCorreo: " . ($correo ?: '—') . "\n\n$texto\n";
$cab = ['From: Web PIM Villalbilla <' . REMITENTE . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8'];
if ($correo !== '') $cab[] = 'Reply-To: ' . $correo;

if (!mail(DESTINO, $asunto, $cuerpo, implode("\r\n", $cab))) responder(500, 'No hemos podido enviar la propuesta. Inténtalo más tarde o escríbenos a ' . DESTINO . '.');
@touch($marca);
responder(200, 'Gracias. Hemos recibido tu propuesta.');
