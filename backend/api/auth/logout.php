<?php
/**
 * POST /api/auth/logout.php
 * Requiere: Authorization: Bearer <TOKEN>
 * application/json (el cuerpo es opcional)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

try {
    $stmt = $pdo->prepare('UPDATE usuarios SET token = NULL, token_expiracion = NULL WHERE id = ?');
    $stmt->execute([$usuario_autenticado['id']]);

    responder(['success' => true, 'message' => 'Sesión cerrada correctamente']);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al cerrar sesión: ' . $e->getMessage());
    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
