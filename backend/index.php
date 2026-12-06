<?php
/**
 * Página raíz del backend. Sirve para comprobar que el servicio está vivo
 * (por ejemplo, el health check de Render).
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'success' => true,
    'message' => 'API de Agenda de Contactos',
    'api'     => '/api',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
