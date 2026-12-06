<?php
/**
 * POST /api/auth/registrar.php
 * multipart/form-data: nombre_de_usuario, password, foto (opcional)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

$nombreDeUsuario = trim((string) ($_POST['nombre_de_usuario'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($nombreDeUsuario === '' || $password === '') {
    responder(['success' => false, 'message' => 'El nombre de usuario y la contraseña son obligatorios'], 400);
}

$longitud = function_exists('mb_strlen') ? mb_strlen($nombreDeUsuario) : strlen($nombreDeUsuario);
if ($longitud < 3 || $longitud > 50) {
    responder(['success' => false, 'message' => 'El nombre de usuario debe tener entre 3 y 50 caracteres'], 400);
}

if (!preg_match('/^[\p{L}\p{N}._-]+$/u', $nombreDeUsuario)) {
    responder(['success' => false, 'message' => 'El nombre de usuario solo puede contener letras, números, puntos, guiones y guiones bajos'], 400);
}

$fotoUrl = null;

try {
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1');
    $stmt->execute([$nombreDeUsuario]);
    if ($stmt->fetch()) {
        responder(['success' => false, 'message' => 'El nombre de usuario ya está registrado'], 400);
    }

    if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $fotoUrl = guardarImagen($_FILES['foto'], 'usuarios');
        } catch (RuntimeException $e) {
            responder(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO usuarios (nombre_de_usuario, password, foto) VALUES (?, ?, ?)'
    );
    $stmt->execute([$nombreDeUsuario, $hash, $fotoUrl]);

    responder(['success' => true, 'message' => 'Usuario registrado correctamente']);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al registrar usuario: ' . $e->getMessage());
    eliminarImagenPorUrl($fotoUrl);

    // 23000 = violación de restricción (nombre de usuario duplicado).
    if ($e->getCode() === '23000') {
        responder(['success' => false, 'message' => 'El nombre de usuario ya está registrado'], 400);
    }

    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
