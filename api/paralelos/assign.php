<?php
/**
 * Endpoint: POST /api/paralelos/assign.php
 * Define quiénes forman un paralelo. Solo Admin.
 * Cuerpo: { "paralelo_id": 2, "estudiantes"?: [ids], "docentes"?: [ids] }
 *   - estudiantes: quedan en este paralelo (si estaban en otro, se cambian);
 *                  los que estaban aquí y no vienen en la lista quedan sin paralelo.
 *   - docentes:    pasan a ser exactamente los docentes de este paralelo
 *                  (sin afectar sus otros paralelos).
 * Se puede enviar solo una de las dos listas.
 */
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

requireRole('admin');
$data = getJsonBody();
validateRequired($data, ['paralelo_id']);
$paraleloId = (int) $data['paralelo_id'];

if (!array_key_exists('estudiantes', $data) && !array_key_exists('docentes', $data)) {
    jsonResponse(['success' => false, 'error' => 'Envía la lista de estudiantes o de docentes.'], 400);
}

$db   = getDB();
$stmt = $db->prepare('SELECT nombre FROM paralelos WHERE id = :id');
$stmt->execute([':id' => $paraleloId]);
$nombre = $stmt->fetchColumn();
if ($nombre === false) {
    jsonResponse(['success' => false, 'error' => 'Paralelo no encontrado.'], 404);
}
requireParaleloEditable($paraleloId);

/** Filtra la lista dejando solo usuarios que existen y tienen el rol indicado. */
function idsWithRole(PDO $db, array $ids, string $rol): array {
    if (!$ids) return [];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT id FROM users WHERE rol = ? AND id IN ($in)");
    $stmt->execute(array_merge([$rol], $ids));
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$resumen = [];
$db->beginTransaction();
try {
    if (array_key_exists('estudiantes', $data)) {
        $ids = idsWithRole($db, normalizeIdList($data['estudiantes']), 'estudiante');

        $stmt = $db->prepare("UPDATE users SET paralelo_id = NULL WHERE rol = 'estudiante' AND paralelo_id = ?");
        $stmt->execute([$paraleloId]);
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare("UPDATE users SET paralelo_id = ? WHERE id IN ($in)");
            $stmt->execute(array_merge([$paraleloId], $ids));
        }
        $resumen[] = count($ids) . ' estudiante(s)';
    }

    if (array_key_exists('docentes', $data)) {
        $ids = idsWithRole($db, normalizeIdList($data['docentes']), 'docente');

        $db->prepare('DELETE FROM docente_paralelos WHERE paralelo_id = ?')->execute([$paraleloId]);
        $ins = $db->prepare('INSERT INTO docente_paralelos (docente_id, paralelo_id) VALUES (?, ?)');
        foreach ($ids as $did) {
            $ins->execute([$did, $paraleloId]);
        }
        $resumen[] = count($ids) . ' docente(s)';
    }
    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    error_log('Assign paralelo error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'error' => 'No se pudo guardar la asignación.'], 500);
}

auditLog('assign_paralelo', 'paralelos', $paraleloId, null, ['resumen' => $resumen]);

jsonResponse([
    'success' => true,
    'message' => "Paralelo \"{$nombre}\": " . implode(' y ', $resumen) . ' asignado(s).'
]);
