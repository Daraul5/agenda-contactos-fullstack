<?php
/**
 * GET /api/contactos/listar.php
 * Requiere: Authorization: Bearer <TOKEN>
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
         FROM contactos
         WHERE usuario_id = ?
         ORDER BY nombre ASC, apellido ASC, id ASC'
    );
    $stmt->execute([$usuario_autenticado['id']]);
    $contactos = $stmt->fetchAll();

    $contactos = array_map(static function (array $contacto): array {
        $contacto['id'] = (int) $contacto['id'];
        return $contacto;
    }, $contactos);

    responder(['success' => true, 'data' => $contactos]);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al listar contactos: ' . $e->getMessage());
    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
