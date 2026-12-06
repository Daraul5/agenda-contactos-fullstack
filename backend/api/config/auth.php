<?php
/**
 * Middleware de autenticación por token Bearer.
 *
 * Al incluirse define $usuario_autenticado con:
 *   ['id' => int, 'nombre_de_usuario' => string, 'foto' => ?string]
 *
 * Si el token no es válido o expiró responde 401 y termina la ejecución.
 */

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/database.php';

$usuario_autenticado = null;

$headers = [];
if (function_exists('getallheaders')) {
    $headers = getallheaders() ?: [];
}

$authorization = $headers['Authorization']
    ?? $headers['authorization']
    ?? $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? '';

if (!is_string($authorization) || !preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $coincidencias)) {
    responder(['success' => false, 'message' => 'No autorizado o token expirado'], 401);
}

$token = $coincidencias[1];

try {
    $stmt = $pdo->prepare(
        'SELECT id, nombre_de_usuario, foto
         FROM usuarios
         WHERE token = ? AND token_expiracion IS NOT NULL AND token_expiracion > NOW()
         LIMIT 1'
    );
    $stmt->execute([$token]);
    $usuario = $stmt->fetch();
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al validar token: ' . $e->getMessage());
    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}

if (!$usuario) {
    responder(['success' => false, 'message' => 'No autorizado o token expirado'], 401);
}

$usuario_autenticado = [
    'id'                 => (int) $usuario['id'],
    'nombre_de_usuario'  => $usuario['nombre_de_usuario'],
    'foto'               => $usuario['foto'],
];
