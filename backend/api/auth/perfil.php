<?php
/**
 * GET /api/auth/perfil.php
 * Requiere: Authorization: Bearer <TOKEN>
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

responder([
    'success' => true,
    'data'    => [
        'id'                => $usuario_autenticado['id'],
        'nombre_de_usuario' => $usuario_autenticado['nombre_de_usuario'],
        'foto'              => $usuario_autenticado['foto'],
    ],
]);
