<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$input = readJsonInput();
$staffId = isset($input['staff_id']) ? (int)$input['staff_id'] : 0;

if ($staffId <= 0) {
    jsonResponse([
        'ok' => false,
        'needs_profile' => true,
        'error' => 'Please select your name from the registered staff list first.',
    ], 400);
}

try {
    $pdo = getDB();

    $result = withSchemaUpgradeRetry($pdo, function () use ($pdo, $staffId) {
        $stmt = $pdo->prepare(
            'SELECT s.id, s.name, s.department_id, d.name AS department_name, s.supervisor_id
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
                'needs_profile' => true,
                'error' => 'Staff profile not found or inactive. Please select your name again.',
            ], 404);
        }

        $departmentId = (int)$staffRow['department_id'];
        $supervisorId = $staffRow['supervisor_id'] ? (int)$staffRow['supervisor_id'] : null;
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // Close latest open OUT record if staff planned to return OR is returning on the same day
        $openStmt = $pdo->prepare(
            'SELECT * FROM movements
             WHERE staff_id = ? AND status = "OUT"
               AND (will_return = 1 OR DATE(time_out) = ?)
             ORDER BY time_out DESC
             LIMIT 1'
        );
        $openStmt->execute([$staffId, $today]);
        $openRow = $openStmt->fetch();

        if ($openRow) {
            $upd = $pdo->prepare('UPDATE movements SET status = "IN", time_in = ? WHERE id = ?');
            $upd->execute([$now, $openRow['id']]);
            $movementId = (int)$openRow['id'];
            $timeOut = $openRow['time_out'];
            $reason = $openRow['reason'];
            $willReturn = (int)$openRow['will_return'];
            $note = 'Returned to office';
        } else {
            // No open returnable OUT record found; log direct IN so attendance is still captured
            $insMov = $pdo->prepare(
                'INSERT INTO movements (staff_id, department_id, supervisor_id, reason, will_return, status, time_out, time_in)
                 VALUES (?, ?, ?, "Clock In (No prior Out)", 1, "IN", ?, ?)'
            );
            $insMov->execute([$staffId, $departmentId, $supervisorId, $now, $now]);
            $movementId = (int)$pdo->lastInsertId();
            $timeOut = $now;
            $reason = 'Clock In (No prior Out)';
            $willReturn = 1;
            $note = 'Clocked in (no prior Out record found)';
        }

        return [
            'message' => $note,
            'staff' => [
                'id' => (int)$staffRow['id'],
                'name' => $staffRow['name'],
                'department_id' => $departmentId,
                'department_name' => (string)($staffRow['department_name'] ?? ''),
                'supervisor_id' => $supervisorId,
            ],
            'movement' => [
                'id' => $movementId,
                'status' => 'IN',
                'reason' => $reason,
                'will_return' => $willReturn,
                'time_out' => $timeOut,
                'time_in' => $now,
            ],
        ];
    });

    jsonResponse(array_merge(['ok' => true], $result));
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
