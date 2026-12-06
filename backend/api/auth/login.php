<?php
/**
 * POST /api/auth/login.php
 * application/json: { "nombre_de_usuario": "...", "password": "..." }
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

$datos = leerJson();
$nombreDeUsuario = trim((string) ($datos['nombre_de_usuario'] ?? ''));
$password = (string) ($datos['password'] ?? '');

if ($nombreDeUsuario === '' || $password === '') {
    responder(['success' => false, 'message' => 'El nombre de usuario y la contraseña son obligatorios'], 400);
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, nombre_de_usuario, password, foto FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1'
    );
    $stmt->execute([$nombreDeUsuario]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($password, $usuario['password'])) {
        responder(['success' => false, 'message' => 'Usuario o contraseña incorrectos'], 400);
    }

    $token = bin2hex(random_bytes(32));

    // La expiración se calcula en MySQL para que use su misma zona horaria
    // (la comparación en auth.php es contra NOW()).
    $stmt = $pdo->prepare(
        'UPDATE usuarios
         SET token = ?, token_expiracion = DATE_ADD(NOW(), INTERVAL 24 HOUR)
         WHERE id = ?'
    );
    $stmt->execute([$token, $usuario['id']]);

    responder([
        'success' => true,
        'message' => 'Inicio de sesión exitoso',
        'token'   => $token,
        'usuario' => [
            'id'                => (int) $usuario['id'],
            'nombre_de_usuario' => $usuario['nombre_de_usuario'],
            'foto'              => $usuario['foto'],
        ],
    ]);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al iniciar sesión: ' . $e->getMessage());
    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
