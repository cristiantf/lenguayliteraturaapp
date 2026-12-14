<?php
/**
 * Endpoint: GET /api/auth/check.php
 * Verifica si hay una sesión activa y retorna datos del usuario.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

$user = currentUser($reason);

if (!$user) {
    $response = ['success' => false, 'authenticated' => false, 'reason' => $reason];
    if ($reason === 'expired') $response['error'] = 'Tu sesión expiró por inactividad.';
    if ($reason === 'revoked') $response['error'] = 'Tu sesión ya no es válida.';
    jsonResponse($response);
}

jsonResponse([
    'success'       => true,
    'authenticated' => true,
    'user'          => $user + userParaleloInfo($user) + ['anio_lectivo' => activeAnioLectivo()]
]);
