<?php
/**
 * POST /api/contactos/crear.php
 * Requiere: Authorization: Bearer <TOKEN>
 * multipart/form-data: nombre, telefono, foto (req);
 *                      apellido, email, direccion, notas (opc)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

$nombre = trim((string) ($_POST['nombre'] ?? ''));
$telefono = trim((string) ($_POST['telefono'] ?? ''));
$apellido = limpiarOpcional($_POST['apellido'] ?? null);
$email = limpiarOpcional($_POST['email'] ?? null);
$direccion = limpiarOpcional($_POST['direccion'] ?? null);
$notas = limpiarOpcional($_POST['notas'] ?? null);

if ($nombre === '' || $telefono === '') {
    responder(['success' => false, 'message' => 'El nombre y el teléfono son obligatorios'], 400);
}

if (longitud($nombre) > 100) {
    responder(['success' => false, 'message' => 'El nombre no puede superar los 100 caracteres'], 400);
}
if (longitud($telefono) > 20) {
    responder(['success' => false, 'message' => 'El teléfono no puede superar los 20 caracteres'], 400);
}
if ($apellido !== null && longitud($apellido) > 100) {
    responder(['success' => false, 'message' => 'El apellido no puede superar los 100 caracteres'], 400);
}
if ($email !== null && longitud($email) > 120) {
    responder(['success' => false, 'message' => 'El email no puede superar los 120 caracteres'], 400);
}
if ($direccion !== null && longitud($direccion) > 255) {
    responder(['success' => false, 'message' => 'La dirección no puede superar los 255 caracteres'], 400);
}

if (!isset($_FILES['foto']) || ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    responder(['success' => false, 'message' => 'La foto del contacto es obligatoria'], 400);
}

try {
    $fotoUrl = guardarImagen($_FILES['foto'], 'contactos');
} catch (RuntimeException $e) {
    responder(['success' => false, 'message' => $e->getMessage()], 400);
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO contactos
            (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $usuario_autenticado['id'],
        limpiar($nombre),
        $apellido,
        limpiar($telefono),
        $email,
        $direccion,
        $notas,
        $fotoUrl,
    ]);

    responder(['success' => true, 'message' => 'Contacto creado correctamente']);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al crear contacto: ' . $e->getMessage());
    eliminarImagenPorUrl($fotoUrl);
    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
