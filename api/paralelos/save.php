<?php
/**
 * Endpoint: POST /api/paralelos/save.php
 * Crea (sin id) o renombra (con id) un paralelo. Solo Admin.
 * Cuerpo: { "id"?: 3, "nombre": "9no C", "descripcion"?: "Jornada vespertina" }
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

requireRole('admin');
$data = getJsonBody();
validateRequired($data, ['nombre']);

$id          = (int) ($data['id'] ?? 0);
$nombre      = is_string($data['nombre']) ? preg_replace('/\s+/', ' ', trim($data['nombre'])) : '';
$descripcion = isset($data['descripcion']) && is_string($data['descripcion']) ? trim($data['descripcion']) : '';

if ($nombre === '' || mb_strlen($nombre) > 50) {
    jsonResponse(['success' => false, 'error' => 'El nombre del paralelo es obligatorio (máximo 50 caracteres).'], 400);
}
if (mb_strlen($descripcion) > 255) {
    jsonResponse(['success' => false, 'error' => 'La descripción no puede superar los 255 caracteres.'], 400);
}

$db = getDB();

if ($id > 0) {
    $stmt = $db->prepare('SELECT nombre, anio_lectivo_id FROM paralelos WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonResponse(['success' => false, 'error' => 'Paralelo no encontrado.'], 404);
    }
    requireParaleloEditable($id);
    $before = $row['nombre'];
    $anioId = (int) $row['anio_lectivo_id'];
} else {
    $anioId = requireActiveAnio()['id'];
}

// El nombre no se repite dentro del mismo año lectivo
$stmt = $db->prepare('SELECT id FROM paralelos WHERE nombre = :n AND anio_lectivo_id = :anio AND id != :id');
$stmt->execute([':n' => $nombre, ':anio' => $anioId, ':id' => $id]);
if ($stmt->fetch()) {
    jsonResponse(['success' => false, 'error' => "Ya existe un paralelo llamado \"{$nombre}\" en este año lectivo."], 409);
}

if ($id > 0) {
    $db->prepare('UPDATE paralelos SET nombre = :n, descripcion = :d WHERE id = :id')
       ->execute([':n' => $nombre, ':d' => $descripcion ?: null, ':id' => $id]);
    auditLog('update_paralelo', 'paralelos', $id, ['nombre' => $before], ['nombre' => $nombre]);
    jsonResponse(['success' => true, 'message' => "Paralelo \"{$nombre}\" actualizado.", 'id' => $id]);
}

$db->prepare('INSERT INTO paralelos (anio_lectivo_id, nombre, descripcion) VALUES (:a, :n, :d)')
   ->execute([':a' => $anioId, ':n' => $nombre, ':d' => $descripcion ?: null]);
$newId = (int) $db->lastInsertId();
auditLog('create_paralelo', 'paralelos', $newId, null, ['nombre' => $nombre]);

jsonResponse(['success' => true, 'message' => "Paralelo \"{$nombre}\" creado.", 'id' => $newId], 201);
