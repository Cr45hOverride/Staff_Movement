<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = getDB();

    $payload = withSchemaUpgradeRetry($pdo, function () use ($pdo) {
        // Today's summary counters
        $summaryStmt = $pdo->query(
            'SELECT
                COUNT(*) AS total_out_today,
                SUM(CASE WHEN status = "IN" THEN 1 ELSE 0 END) AS returned_today,
                SUM(CASE WHEN status = "OUT" AND will_return = 1 THEN 1 ELSE 0 END) AS not_returned_today,
                SUM(CASE WHEN status = "OUT" AND will_return = 0 THEN 1 ELSE 0 END) AS no_return_today
             FROM movements
             WHERE DATE(time_out) = CURDATE()'
        );
        $summary = $summaryStmt->fetch() ?: [
            'total_out_today' => 0,
            'returned_today' => 0,
            'not_returned_today' => 0,
            'no_return_today' => 0,
        ];

        // Filters for history list
        $date = trim((string)($_GET['date'] ?? ''));
        $departmentId = isset($_GET['department_id']) && $_GET['department_id'] !== '' ? (int)$_GET['department_id'] : 0;
        $status = trim((string)($_GET['status'] ?? ''));
        $search = trim((string)($_GET['search'] ?? ''));

        $where = [];
        $params = [];

        if ($date !== '' && $date !== 'all') {
            $where[] = 'DATE(m.time_out) = ?';
            $params[] = $date;
        }
        if ($departmentId > 0) {
            $where[] = 'm.department_id = ?';
            $params[] = $departmentId;
        }
        if ($status === 'OUT' || $status === 'IN') {
            $where[] = 'm.status = ?';
            $params[] = $status;
        } elseif ($status === 'OUT_RETURN') {
            $where[] = 'm.status = "OUT" AND m.will_return = 1';
        } elseif ($status === 'NO_RETURN') {
            $where[] = 'm.status = "OUT" AND m.will_return = 0';
        }
        if ($search !== '') {
            $where[] = '(s.name LIKE ? OR m.reason LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sql = "
            SELECT
                m.id,
                m.staff_id,
                s.name AS staff_name,
                d.name AS department_name,
                sup.name AS supervisor_name,
                m.reason,
                m.will_return,
                m.status,
                m.time_out,
                m.time_in
            FROM movements m
            INNER JOIN staff s ON s.id = m.staff_id
            INNER JOIN departments d ON d.id = m.department_id
            LEFT JOIN staff sup ON sup.id = m.supervisor_id
            $whereSql
            ORDER BY m.time_out DESC
            LIMIT 300
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return [
            'summary' => [
                'total_out_today' => (int)($summary['total_out_today'] ?? 0),
                'returned_today' => (int)($summary['returned_today'] ?? 0),
                'not_returned_today' => (int)($summary['not_returned_today'] ?? 0),
                'no_return_today' => (int)($summary['no_return_today'] ?? 0),
            ],
            'history' => $rows,
        ];
    });

    jsonResponse([
        'ok' => true,
        'summary' => $payload['summary'],
        'history' => $payload['history'],
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
