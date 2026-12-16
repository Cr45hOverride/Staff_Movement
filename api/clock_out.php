<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$input = readJsonInput();
$staffId = isset($input['staff_id']) ? (int)$input['staff_id'] : 0;
$reason = trim((string)($input['reason'] ?? ''));
$willReturn = isset($input['will_return']) ? ((int)$input['will_return'] ? 1 : 0) : 1;

if ($staffId <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Please select your name from the registered staff list.'], 400);
}
if ($reason === '') {
    jsonResponse(['ok' => false, 'error' => 'Reason for going out is required.'], 400);
}

try {
    $pdo = getDB();

    $result = withSchemaUpgradeRetry($pdo, function () use ($pdo, $staffId, $reason, $willReturn) {
        $stmt = $pdo->prepare(
            'SELECT s.id, s.name, s.phone, s.department_id, d.name AS department_name, s.supervisor_id
             FROM staff s
             LEFT JOIN departments d ON d.id = s.department_id
             WHERE s.id = ? AND s.is_active = 1
             LIMIT 1'
        );
        $stmt->execute([$staffId]);
        $staffRow = $stmt->fetch();

        if (!$staffRow) {
            jsonResponse([
                'ok' => false,
                'error' => 'Staff profile not found or inactive. Please contact Admin to register your name.',
            ], 404);
        }

        $departmentId = (int)$staffRow['department_id'];
        $supervisorId = $staffRow['supervisor_id'] ? (int)$staffRow['supervisor_id'] : null;

        $now = date('Y-m-d H:i:s');
        $movIns = $pdo->prepare(
            'INSERT INTO movements (staff_id, department_id, supervisor_id, reason, will_return, status, time_out)
             VALUES (?, ?, ?, ?, ?, "OUT", ?)'
        );
        $movIns->execute([$staffId, $departmentId, $supervisorId, $reason, $willReturn, $now]);
        $movementId = (int)$pdo->lastInsertId();

        $supervisor = null;
        if ($supervisorId) {
            $supStmt = $pdo->prepare('SELECT id, name, phone FROM staff WHERE id = ? LIMIT 1');
            $supStmt->execute([$supervisorId]);
            $supervisor = $supStmt->fetch() ?: null;
        }

        return [
            'staff' => [
                'id' => (int)$staffRow['id'],
                'name' => $staffRow['name'],
                'department_id' => $departmentId,
                'department_name' => (string)($staffRow['department_name'] ?? ''),
                'supervisor_id' => $supervisorId,
            ],
            'supervisor' => $supervisor,
            'movement' => [
                'id' => $movementId,
                'status' => 'OUT',
                'reason' => $reason,
                'will_return' => $willReturn,
                'time_out' => $now,
            ],
        ];
    });

    jsonResponse(array_merge(['ok' => true], $result));
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
