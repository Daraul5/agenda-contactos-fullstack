<?php
/**
 * Sirve las imágenes almacenadas en la tabla `imagenes`.
 *
 * Se usa cuando IMAGE_STORAGE=database, por ejemplo en Render Free, donde
 * el sistema de archivos es efímero. La URL es pública y no requiere token
 * porque se consume directamente desde etiquetas <img>.
 */

require_once __DIR__ . '/config/database.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

$archivo = $_GET['archivo'] ?? '';
if (!is_string($archivo) || !preg_match('/^[A-Za-z0-9._-]+$/', $archivo)) {
    http_response_code(404);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT mime, contenido FROM imagenes WHERE nombre = ? LIMIT 1');
    $stmt->execute([$archivo]);
    $imagen = $stmt->fetch();
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al leer imagen: ' . $e->getMessage());
    http_response_code(404);
    exit;
}

$mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
if (!$imagen || !in_array($imagen['mime'], $mimesPermitidos, true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $imagen['mime']);
header('Content-Length: ' . strlen($imagen['contenido']));
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');

echo $imagen['contenido'];
