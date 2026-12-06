<?php
/**
 * POST /api/auth/editar.php
 * Requiere: Authorization: Bearer <TOKEN>
 * multipart/form-data: nombre_de_usuario (req), password (opc), foto (opc)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['success' => false, 'message' => 'Método no permitido'], 405);
}

$nombreDeUsuario = trim((string) ($_POST['nombre_de_usuario'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($nombreDeUsuario === '') {
    responder(['success' => false, 'message' => 'El nombre de usuario es obligatorio'], 400);
}

$longitud = function_exists('mb_strlen') ? mb_strlen($nombreDeUsuario) : strlen($nombreDeUsuario);
if ($longitud < 3 || $longitud > 50) {
    responder(['success' => false, 'message' => 'El nombre de usuario debe tener entre 3 y 50 caracteres'], 400);
}

if (!preg_match('/^[\p{L}\p{N}._-]+$/u', $nombreDeUsuario)) {
    responder(['success' => false, 'message' => 'El nombre de usuario solo puede contener letras, números, puntos, guiones y guiones bajos'], 400);
}

$nuevaFoto = null;

try {
    $stmt = $pdo->prepare(
        'SELECT id FROM usuarios WHERE nombre_de_usuario = ? AND id <> ? LIMIT 1'
    );
    $stmt->execute([$nombreDeUsuario, $usuario_autenticado['id']]);
    if ($stmt->fetch()) {
        responder(['success' => false, 'message' => 'El nombre de usuario ya está en uso'], 400);
    }

    $fotoUrl = $usuario_autenticado['foto'];
    if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $nuevaFoto = guardarImagen($_FILES['foto'], 'usuarios');
        } catch (RuntimeException $e) {
            responder(['success' => false, 'message' => $e->getMessage()], 400);
        }

        $fotoUrl = $nuevaFoto;
    }

    $campos = ['nombre_de_usuario = ?', 'foto = ?'];
    $valores = [$nombreDeUsuario, $fotoUrl];

    if ($password !== '') {
        $campos[] = 'password = ?';
        $valores[] = password_hash($password, PASSWORD_DEFAULT);
    }

    $valores[] = $usuario_autenticado['id'];
    $stmt = $pdo->prepare('UPDATE usuarios SET ' . implode(', ', $campos) . ' WHERE id = ?');
    $stmt->execute($valores);

    // Solo se borra la imagen anterior si se guardó correctamente la nueva.
    if ($fotoUrl !== $usuario_autenticado['foto']) {
        eliminarImagenPorUrl($usuario_autenticado['foto']);
    }

    responder(['success' => true, 'message' => 'Perfil actualizado correctamente']);
} catch (PDOException $e) {
    error_log('[agenda-contactos] Error al editar perfil: ' . $e->getMessage());
    eliminarImagenPorUrl($nuevaFoto);

    if ($e->getCode() === '23000') {
        responder(['success' => false, 'message' => 'El nombre de usuario ya está en uso'], 400);
    }

    responder(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
