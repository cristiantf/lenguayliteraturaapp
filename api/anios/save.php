<?php
/**
 * Endpoint: POST /api/anios/save.php
 * Corrige el nombre, el régimen o las fechas de un año lectivo. Solo Admin.
 * Cuerpo: { "id": 1, "nombre": "2026-2027", "regimen": "sierra"|"costa",
 *           "fecha_inicio": "2026-09-01", "fecha_fin": "2027-06-30" }
 * (Para empezar un año nuevo se usa nuevo.php, que archiva el actual.)
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

requireRole('admin');
$data = getJsonBody();
$id   = (int) ($data['id'] ?? 0);

$before = $id > 0 ? anioLectivoById($id) : null;
if (!$before) {
    jsonResponse(['success' => false, 'error' => 'Año lectivo no encontrado.'], 404);
}

$anio = validateAnioData($data, $id);

getDB()->prepare('UPDATE anios_lectivos SET nombre = :n, regimen = :r, fecha_inicio = :i, fecha_fin = :f WHERE id = :id')
       ->execute([':n' => $anio['nombre'], ':r' => $anio['regimen'], ':i' => $anio['fecha_inicio'], ':f' => $anio['fecha_fin'], ':id' => $id]);

auditLog('update_anio_lectivo', 'anios_lectivos', $id, $before, $anio);

jsonResponse(['success' => true, 'message' => "Año lectivo {$anio['nombre']} actualizado.", 'anio_lectivo' => anioLectivoById($id)]);
