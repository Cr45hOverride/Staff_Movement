<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

requireAdminAuth();

try {
    $pdo = getDB();

    $payload = withSchemaUpgradeRetry($pdo, function () use ($pdo) {
        $dateFrom = trim((string)($_GET['date_from'] ?? ''));
        $dateTo = trim((string)($_GET['date_to'] ?? ''));
        $departmentId = isset($_GET['department_id']) && $_GET['department_id'] !== '' ? (int)$_GET['department_id'] : 0;
        $search = trim((string)($_GET['search'] ?? ''));

        $where = [];
        $params = [];

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'DATE(m.time_out) >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'DATE(m.time_out) <= ?';
            $params[] = $dateTo;
        }
        if ($departmentId > 0) {
            $where[] = 's.department_id = ?';
            $params[] = $departmentId;
        }
        if ($search !== '') {
            $where[] = 's.name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sql = "
            SELECT
                s.id AS staff_id,
                s.name AS staff_name,
                d.name AS department_name,
                COUNT(m.id) AS total_out,
                COALESCE(SUM(CASE WHEN m.status = \"IN\" THEN 1 ELSE 0 END), 0) AS returned,
                COALESCE(SUM(CASE WHEN m.status = \"OUT\" AND m.will_return = 1 AND DATE(m.time_out) >= CURDATE() THEN 1 ELSE 0 END), 0) AS pending_return,
                COALESCE(SUM(CASE WHEN m.status = \"OUT\" AND m.will_return = 1 AND DATE(m.time_out) < CURDATE() THEN 1 ELSE 0 END), 0) AS did_not_return,
                COALESCE(SUM(CASE WHEN m.status = \"OUT\" AND m.will_return = 0 THEN 1 ELSE 0 END), 0) AS not_returning
            FROM staff s
            INNER JOIN movements m ON m.staff_id = s.id
            INNER JOIN departments d ON d.id = s.department_id
            $whereSql
            GROUP BY s.id, s.name, d.name
            HAVING COUNT(m.id) > 0
            ORDER BY total_out DESC, s.name ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $totals = [
            'staff_count' => count($rows),
            'total_out' => 0,
            'returned' => 0,
            'pending_return' => 0,
            'did_not_return' => 0,
            'not_returning' => 0,
        ];

        foreach ($rows as &$r) {
            $r['staff_id'] = (int)$r['staff_id'];
            $r['total_out'] = (int)$r['total_out'];
            $r['returned'] = (int)$r['returned'];
            $r['pending_return'] = (int)$r['pending_return'];
            $r['did_not_return'] = (int)$r['did_not_return'];
            $r['not_returning'] = (int)$r['not_returning'];

            $totals['total_out'] += $r['total_out'];
            $totals['returned'] += $r['returned'];
            $totals['pending_return'] += $r['pending_return'];
            $totals['did_not_return'] += $r['did_not_return'];
            $totals['not_returning'] += $r['not_returning'];
        }
        unset($r);

        return [
            'staff' => $rows,
            'totals' => $totals,
        ];
    });

    jsonResponse([
        'ok' => true,
        'staff' => $payload['staff'],
        'totals' => $payload['totals'],
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
