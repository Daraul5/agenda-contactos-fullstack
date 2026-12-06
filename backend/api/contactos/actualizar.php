<?php
/**
 * POST /api/contactos/actualizar.php
 * Requiere: Authorization: Bearer <TOKEN>
 * multipart/form-data: id, nombre, telefono (req);
 *                      foto, apellido, email, direccion, notas (opc)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    responder(['success' => false, 'message' => 'ID de contacto no válido'], 400);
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

$nuevaFoto = null;

try {
    $stmt = $pdo->prepare('SELECT foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
    $stmt->execute([$id, $usuario_autenticado['id']]);
    $contacto = $stmt->fetch();

    if (!$contacto) {
        responder(['success' => false, 'message' => 'Contacto no encontrado'], 404);
    }

    $fotoUrl = $contacto['foto'];
    if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $nuevaFoto = guardarImagen($_FILES['foto'], 'contactos');
        } catch (RuntimeException $e) {
            responder(['success' => false, 'message' => $e->getMessage()], 400);
        }

        $fotoUrl = $nuevaFoto;
    }

    $stmt = $pdo->prepare(
        'UPDATE contactos
         SET nombre = ?, apellido = ?, telefono = ?, email = ?, direccion = ?, notas = ?, foto = ?
         WHERE id = ? AND usuario_id = ?'
    );
    $stmt->execute([
        limpiar($nombre),
        $apellido,
        limpiar($telefono),
        $email,
        $direccion,
        $notas,
        $fotoUrl,
        $id,
        $usuario_autenticado['id'],
    ]);

    if ($fotoUrl !== $contacto['foto']) {
        eliminarImagenPorUrl($contacto['foto']);
    }

    responder(['success' => true, 'message' => 'Contacto actualizado correctamente']);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al actualizar contacto: ' . $e->getMessage());
    eliminarImagenPorUrl($nuevaFoto);
    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
