<?php
/**
 * Endpoint: POST /api/paralelos/delete.php
 * Elimina un paralelo. Solo Admin.
 * Sus estudiantes quedan "sin paralelo" y las actividades dejan de estar
 * asignadas a él (no se borran actividades, entregas ni notas).
 */
require_once __DIR__ . '/../config/session.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'DELETE'], true)) {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

requireRole('admin');
$data = getJsonBody();
validateRequired($data, ['id']);
$id = (int) $data['id'];

$db   = getDB();
$stmt = $db->prepare('SELECT nombre FROM paralelos WHERE id = :id');
$stmt->execute([':id' => $id]);
$nombre = $stmt->fetchColumn();
if ($nombre === false) {
    jsonResponse(['success' => false, 'error' => 'Paralelo no encontrado.'], 404);
}
requireParaleloEditable($id);

// Actividades que quedarían sin ningún paralelo (los estudiantes dejarían de verlas)
$stmt = $db->prepare(
    'SELECT COUNT(*) FROM activity_paralelos ap
     WHERE ap.paralelo_id = :id
       AND NOT EXISTS (SELECT 1 FROM activity_paralelos o WHERE o.activity_id = ap.activity_id AND o.paralelo_id != :id2)'
);
$stmt->execute([':id' => $id, ':id2' => $id]);
$huerfanas = (int) $stmt->fetchColumn();

$db->prepare('DELETE FROM paralelos WHERE id = :id')->execute([':id' => $id]);
auditLog('delete_paralelo', 'paralelos', $id, ['nombre' => $nombre]);

jsonResponse([
    'success' => true,
    'message' => "Paralelo \"{$nombre}\" eliminado." . ($huerfanas ? " {$huerfanas} actividad(es) quedaron sin paralelo: asígnalas a otro para que los estudiantes las vean." : ''),
    'actividades_sin_paralelo' => $huerfanas
]);
