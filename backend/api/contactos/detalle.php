<?php
/**
 * GET /api/contactos/detalle.php?id=1
 * Requiere: Authorization: Bearer <TOKEN>
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    responder(['success' => false, 'message' => 'ID de contacto no válido'], 400);
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
         FROM contactos
         WHERE id = ? AND usuario_id = ?
         LIMIT 1'
    );
    $stmt->execute([$id, $usuario_autenticado['id']]);
    $contacto = $stmt->fetch();

    if (!$contacto) {
        responder(['success' => false, 'message' => 'Contacto no encontrado'], 404);
    }

    $contacto['id'] = (int) $contacto['id'];

    responder(['success' => true, 'data' => $contacto]);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al obtener contacto: ' . $e->getMessage());
    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
