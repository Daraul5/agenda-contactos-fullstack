<?php
/**
 * Conexión PDO a MySQL/MariaDB y utilidades compartidas por la API.
 *
 * La configuración se puede sobreescribir con variables de entorno:
 * DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSL, DB_SSL_CA,
 * DB_SSL_VERIFY, IMAGE_STORAGE, FORCE_HTTPS y APP_URL.
 */

// trim() evita fallos si el panel de hosting añade espacios al copiar/pegar.
$DB_HOST = trim((string) (getenv('DB_HOST') ?: '127.0.0.1'));
$DB_PORT = trim((string) (getenv('DB_PORT') ?: '3306'));
$DB_NAME = trim((string) (getenv('DB_NAME') ?: 'agenda_contactos'));
$DB_USER = trim((string) (getenv('DB_USER') ?: 'root'));
$DB_PASS = getenv('DB_PASS');
if ($DB_PASS === false) {
    $DB_PASS = '';
}
$DB_PASS = trim((string) $DB_PASS);

$DB_SSL = filter_var(trim((string) (getenv('DB_SSL') ?: 'false')), FILTER_VALIDATE_BOOLEAN);
$DB_SSL_CA = trim((string) (getenv('DB_SSL_CA') ?: ''));
$DB_SSL_VERIFY = filter_var(trim((string) (getenv('DB_SSL_VERIFY') ?: 'true')), FILTER_VALIDATE_BOOLEAN);

try {
    $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4";

    $opcionesPdo = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if ($DB_SSL) {
        // TiDB Cloud y otros MySQL gestionados exigen TLS. Si no se indica
        // un CA explícito se usa el bundle del sistema (Debian/Ubuntu).
        $ca = $DB_SSL_CA !== '' ? $DB_SSL_CA : '/etc/ssl/certs/ca-certificates.crt';
        if (is_file($ca)) {
            $opcionesPdo[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        }
        $opcionesPdo[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $DB_SSL_VERIFY;
    }

    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $opcionesPdo);
} catch (PDOException $e) {
    // Nunca exponer detalles internos de la conexión en la respuesta.
    error_log('[agenda-contactos] Error de conexión: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

/**
 * Envía una respuesta JSON y termina la ejecución.
 */
function responder(array $payload, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Lee el cuerpo JSON de la petición. Devuelve [] si está vacío.
 */
function leerJson(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        responder(['success' => false, 'message' => 'JSON inválido'], 400);
    }

    return $data;
}

/**
 * Sanitiza un string obligatorio.
 */
function limpiar(?string $valor): string
{
    return htmlspecialchars(trim((string) $valor), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitiza un string opcional. Devuelve null si queda vacío.
 */
function limpiarOpcional(?string $valor): ?string
{
    $valor = trim((string) $valor);
    if ($valor === '') {
        return null;
    }

    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

/**
 * Longitud de un texto (en caracteres si mbstring está disponible).
 */
function longitud(?string $valor): int
{
    return function_exists('mb_strlen') ? mb_strlen((string) $valor) : strlen((string) $valor);
}

/**
 * Construye la URL base pública de la API, por ejemplo:
 * http://localhost/backend/api
 *
 * Se detecta el protocolo y el host de la petición y se toma como base
 * el directorio padre del endpoint que se está ejecutando
 * (/api/auth/... y /api/contactos/... cuelgan de /api).
 */
function apiBaseUrl(): string
{
    // Permite fijar la URL pública completa (útil detrás de proxies o con
    // un dominio propio). Ejemplo: https://api.midominio.com/api
    $appUrl = getenv('APP_URL');
    if (is_string($appUrl) && trim($appUrl) !== '') {
        return rtrim(trim($appUrl), '/');
    }

    $protoReenviado = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
    $forzarHttps = filter_var(getenv('FORCE_HTTPS') ?: 'false', FILTER_VALIDATE_BOOLEAN);

    $https = $forzarHttps
        || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || ($protoReenviado === 'https');

    $protocolo = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/api/index.php');
    $base = rtrim(dirname(dirname($script)), '/');
    if ($base === '.' || $base === '/') {
        $base = '';
    }

    return $protocolo . '://' . $host . $base;
}

/**
 * Indica dónde se almacenan las imágenes.
 *
 * - "filesystem" (por defecto): archivos en /api/uploads.
 * - "database": filas LONGBLOB en la tabla `imagenes`. Necesario en hostings
 *   sin disco persistente, como Render Free.
 */
function modoAlmacenamientoImagenes(): string
{
    $modo = strtolower(trim((string) getenv('IMAGE_STORAGE')));

    return $modo === 'database' ? 'database' : 'filesystem';
}

/**
 * Crea la tabla `imagenes` si no existe (solo se usa en modo database).
 */
function asegurarTablaImagenes(PDO $pdo): void
{
    static $creada = false;
    if ($creada) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS imagenes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            nombre VARCHAR(100) NOT NULL UNIQUE,
            mime VARCHAR(50) NOT NULL,
            contenido LONGBLOB NOT NULL,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) DEFAULT CHARSET=utf8mb4'
    );

    $creada = true;
}

/**
 * Guarda una imagen subida y devuelve su URL pública.
 *
 * En modo filesystem se guarda en /api/uploads/{subcarpeta}. En modo database
 * se guarda en la tabla `imagenes` y se sirve mediante /api/imagen.php.
 *
 * @param array  $archivo    Elemento de $_FILES
 * @param string $subcarpeta "usuarios" o "contactos"
 *
 * @throws RuntimeException con un mensaje apto para el cliente
 */
function guardarImagen(array $archivo, string $subcarpeta): string
{
    global $pdo;

    if (!in_array($subcarpeta, ['usuarios', 'contactos'], true)) {
        throw new RuntimeException('Carpeta de destino no válida');
    }

    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        if (($archivo['error'] ?? null) === UPLOAD_ERR_INI_SIZE || ($archivo['error'] ?? null) === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('La imagen supera el tamaño permitido');
        }
        throw new RuntimeException('Error al subir la imagen');
    }

    if (($archivo['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('La imagen no puede superar los 5 MB');
    }

    $extension = strtolower(pathinfo((string) ($archivo['name'] ?? ''), PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($extension, $permitidas, true)) {
        throw new RuntimeException('Formato de imagen no permitido. Usa JPG, PNG o WEBP');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($archivo['tmp_name'] ?? '');
    $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
    if ($mime === false || !in_array($mime, $mimesPermitidos, true)) {
        throw new RuntimeException('El archivo no es una imagen válida (JPG, PNG o WEBP)');
    }

    // Comprobar que la extensión concuerde con el contenido real.
    $extensionesPorMime = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp'],
    ];
    if (!in_array($extension, $extensionesPorMime[$mime], true)) {
        throw new RuntimeException('La extensión de la imagen no coincide con su contenido');
    }

    $extensionFinal = $mime === 'image/jpeg' ? 'jpg' : $extension;
    $nombreArchivo = uniqid('', true) . '.' . $extensionFinal;

    if (modoAlmacenamientoImagenes() === 'database') {
        $contenido = file_get_contents($archivo['tmp_name']);
        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer la imagen');
        }

        try {
            asegurarTablaImagenes($pdo);

            $stmt = $pdo->prepare('INSERT INTO imagenes (nombre, mime, contenido) VALUES (?, ?, ?)');
            $stmt->bindValue(1, $nombreArchivo, PDO::PARAM_STR);
            $stmt->bindValue(2, $mime, PDO::PARAM_STR);
            $stmt->bindValue(3, $contenido, PDO::PARAM_LOB);
            $stmt->execute();
        } catch (PDOException $e) {
            error_log('[agenda-contactos] Error al guardar imagen en la base de datos: ' . $e->getMessage());
            throw new RuntimeException('No se pudo guardar la imagen en el servidor');
        }

        return apiBaseUrl() . '/imagen.php?archivo=' . rawurlencode($nombreArchivo);
    }

    $directorio = __DIR__ . '/../uploads/' . $subcarpeta;
    if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear el directorio de subidas');
    }

    if (!is_writable($directorio)) {
        throw new RuntimeException('El directorio de subidas no tiene permisos de escritura');
    }

    $destino = $directorio . '/' . $nombreArchivo;

    if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
        throw new RuntimeException('No se pudo guardar la imagen en el servidor');
    }

    return apiBaseUrl() . '/uploads/' . $subcarpeta . '/' . rawurlencode($nombreArchivo);
}

/**
 * Elimina una imagen a partir de su URL pública.
 * Se usa al reemplazar o borrar imágenes. Ignora URLs externas.
 */
function eliminarImagenPorUrl(?string $url): void
{
    global $pdo;

    if (!$url) {
        return;
    }

    // Imágenes guardadas en la base de datos.
    if (strpos($url, '/imagen.php?') !== false) {
        $query = parse_url($url, PHP_URL_QUERY);
        $params = [];
        if (is_string($query)) {
            parse_str($query, $params);
        }

        $nombre = $params['archivo'] ?? '';
        if (is_string($nombre) && preg_match('/^[A-Za-z0-9._-]+$/', $nombre)) {
            try {
                $stmt = $pdo->prepare('DELETE FROM imagenes WHERE nombre = ?');
                $stmt->execute([$nombre]);
            } catch (PDOException $e) {
                error_log('[agenda-contactos] Error al eliminar imagen de la base de datos: ' . $e->getMessage());
            }
        }

        return;
    }

    // Imágenes guardadas en disco.
    $marca = '/uploads/';
    $pos = strpos($url, $marca);
    if ($pos === false) {
        return;
    }

    $relativa = substr($url, $pos + strlen($marca));
    if ($relativa === '' || strpos($relativa, '..') !== false) {
        return;
    }

    $raiz = realpath(__DIR__ . '/../uploads');
    $archivo = realpath(__DIR__ . '/../uploads/' . $relativa);
    if ($raiz && $archivo && str_starts_with($archivo, $raiz . DIRECTORY_SEPARATOR) && is_file($archivo)) {
        @unlink($archivo);
    }
}
