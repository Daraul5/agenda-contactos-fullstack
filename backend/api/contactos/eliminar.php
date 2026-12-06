<?php
/**
 * POST /api/contactos/eliminar.php
 * Requiere: Authorization: Bearer <TOKEN>
 * application/json: { "id": 1 }
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

$datos = leerJson();
$id = filter_var($datos['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    responder(['success' => false, 'message' => 'ID de contacto no válido'], 400);
}

try {
    $stmt = $pdo->prepare('SELECT foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
    $stmt->execute([$id, $usuario_autenticado['id']]);
    $contacto = $stmt->fetch();

    if (!$contacto) {
        responder(['success' => false, 'message' => 'Contacto no encontrado'], 404);
    }

    $stmt = $pdo->prepare('DELETE FROM contactos WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $usuario_autenticado['id']]);

    if ($stmt->rowCount() === 0) {
        responder(['success' => false, 'message' => 'Contacto no encontrado'], 404);
    }

    eliminarImagenPorUrl($contacto['foto']);

    responder(['success' => true, 'message' => 'Contacto eliminado correctamente']);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al eliminar contacto: ' . $e->getMessage());
    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
