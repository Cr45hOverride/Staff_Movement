<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = getDB();

    $payload = withSchemaUpgradeRetry($pdo, function () use ($pdo) {
        $departments = $pdo->query('SELECT id, name FROM departments ORDER BY id ASC')->fetchAll();

        $staff = $pdo->query(
            'SELECT s.id, s.name, s.phone, s.department_id, d.name AS department_name,
                    s.supervisor_id, sup.name AS supervisor_name, sup.phone AS supervisor_phone,
                    s.is_supervisor
             FROM staff s
             LEFT JOIN departments d ON d.id = s.department_id
             LEFT JOIN staff sup ON sup.id = s.supervisor_id
             WHERE s.is_active = 1
             ORDER BY d.id ASC, s.name ASC'
        )->fetchAll();

        $supervisors = array_values(array_filter($staff, fn($row) => !empty($row['is_supervisor'])));

        return [
            'departments' => $departments,
            'staff' => $staff,
            'supervisors' => $supervisors,
        ];
    });

    jsonResponse([
        'ok' => true,
        'departments' => $payload['departments'],
        'staff' => $payload['staff'],
        'supervisors' => $payload['supervisors'],
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
