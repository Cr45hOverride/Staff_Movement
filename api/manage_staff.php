<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$pin = $_SERVER['HTTP_X_ADMIN_PIN'] ?? ($_GET['pin'] ?? '');
$input = readJsonInput();
if (!$pin && isset($input['pin'])) {
    $pin = (string)$input['pin'];
}

if ($pin !== ADMIN_PIN) {
    jsonResponse(['ok' => false, 'error' => 'Invalid Admin PIN.'], 401);
}

/**
 * Checks whether setting $staffId->supervisor_id = $supervisorId would create a cycle.
 */
function wouldCreateCycle(PDO $pdo, int $staffId, ?int $supervisorId): bool {
    if ($supervisorId === null || $supervisorId <= 0) {
        return false;
    }
    if ($staffId === $supervisorId) {
        return true;
    }

    $visited = [$staffId => true];
    $current = $supervisorId;
    $stmt = $pdo->prepare('SELECT supervisor_id FROM staff WHERE id = ? LIMIT 1');

    // Walk up the supervisor chain; bounded to prevent infinite loops on pre-existing bad data
    for ($depth = 0; $depth < 100 && $current !== null; $depth++) {
        if (isset($visited[$current])) {
            return true;
        }
        $visited[$current] = true;
        $stmt->execute([$current]);
        $next = $stmt->fetchColumn();
        $current = ($next !== false && $next !== null) ? (int)$next : null;
    }
    return false;
}

/**
 * Keeps `is_supervisor` automatically in sync with whether any active staff reports to them.
 */
function syncSupervisorFlags(PDO $pdo): void {
    $pdo->exec(
        'UPDATE staff s
         LEFT JOIN (
             SELECT DISTINCT supervisor_id
             FROM staff
             WHERE supervisor_id IS NOT NULL AND is_active = 1
         ) subs ON subs.supervisor_id = s.id
         SET s.is_supervisor = IF(subs.supervisor_id IS NOT NULL, 1, 0)'
    );
}

try {
    $pdo = getDB();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $result = withSchemaUpgradeRetry($pdo, function () use ($pdo) {
            $staff = $pdo->query(
                'SELECT s.id, s.name, s.phone, s.department_id, d.name AS department_name,
                        s.supervisor_id, sup.name AS supervisor_name, sup.phone AS supervisor_phone,
                        s.is_supervisor, s.is_active,
                        (SELECT COUNT(*) FROM staff c WHERE c.supervisor_id = s.id AND c.is_active = 1) AS subordinate_count
                 FROM staff s
                 LEFT JOIN departments d ON d.id = s.department_id
                 LEFT JOIN staff sup ON sup.id = s.supervisor_id
                 ORDER BY s.is_active DESC, d.id ASC, s.name ASC'
            )->fetchAll();

            $departments = $pdo->query('SELECT id, name FROM departments ORDER BY id ASC')->fetchAll();
            return ['staff' => $staff, 'departments' => $departments];
        });

        jsonResponse([
            'ok' => true,
            'staff' => $result['staff'],
            'departments' => $result['departments'],
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string)($input['action'] ?? 'register_staff');

        if ($action === 'register_staff' || $action === 'save_staff') {
            $id = isset($input['id']) ? (int)$input['id'] : 0;
            $name = trim((string)($input['name'] ?? ''));
            $phone = normalizePhone((string)($input['phone'] ?? ''));
            $departmentId = (int)($input['department_id'] ?? 0);

            if ($name === '' || $departmentId <= 0 || $phone === '') {
                jsonResponse(['ok' => false, 'error' => 'Staff Name, Department, and Phone Number are required.'], 400);
            }

            $savedId = withSchemaUpgradeRetry($pdo, function () use ($pdo, $id, $name, $phone, $departmentId, $input, $action) {
                // Prevent duplicate active staff with same phone or same name+department
                $dupPhoneStmt = $pdo->prepare('SELECT id, name FROM staff WHERE phone = ? AND id <> ? AND is_active = 1 LIMIT 1');
                $dupPhoneStmt->execute([$phone, $id]);
                if ($dup = $dupPhoneStmt->fetch()) {
                    jsonResponse(['ok' => false, 'error' => "Phone number already registered to {$dup['name']}."], 400);
                }

                $dupNameStmt = $pdo->prepare(
                    'SELECT id FROM staff WHERE LOWER(TRIM(name)) = LOWER(?) AND department_id = ? AND id <> ? AND is_active = 1 LIMIT 1'
                );
                $dupNameStmt->execute([$name, $departmentId, $id]);
                if ($dupNameStmt->fetch()) {
                    jsonResponse(['ok' => false, 'error' => 'A staff member with this name already exists in this department.'], 400);
                }

                if ($id > 0) {
                    // Only overwrite supervisor_id if explicitly provided by legacy callers; registration edits preserve reporting chain
                    if ($action === 'save_staff' && array_key_exists('supervisor_id', $input)) {
                        $supervisorId = ($input['supervisor_id'] !== '' && $input['supervisor_id'] !== null) ? (int)$input['supervisor_id'] : null;
                        if (wouldCreateCycle($pdo, $id, $supervisorId)) {
                            jsonResponse(['ok' => false, 'error' => 'Circular reporting chain detected.'], 400);
                        }
                        $stmt = $pdo->prepare('UPDATE staff SET name = ?, phone = ?, department_id = ?, supervisor_id = ? WHERE id = ?');
                        $stmt->execute([$name, $phone, $departmentId, $supervisorId, $id]);
                        syncSupervisorFlags($pdo);
                    } else {
                        $stmt = $pdo->prepare('UPDATE staff SET name = ?, phone = ?, department_id = ? WHERE id = ?');
                        $stmt->execute([$name, $phone, $departmentId, $id]);
                    }
                    return $id;
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO staff (name, phone, department_id, supervisor_id, is_supervisor, is_active) VALUES (?, ?, ?, NULL, 0, 1)'
                );
                $stmt->execute([$name, $phone, $departmentId]);
                return (int)$pdo->lastInsertId();
            });

            jsonResponse(['ok' => true, 'id' => $savedId]);
        }

        if ($action === 'assign_supervisor') {
            $staffId = (int)($input['staff_id'] ?? 0);
            $supervisorId = (isset($input['supervisor_id']) && $input['supervisor_id'] !== '' && $input['supervisor_id'] !== null)
                ? (int)$input['supervisor_id']
                : null;

            if ($staffId <= 0) {
                jsonResponse(['ok' => false, 'error' => 'Valid staff_id is required.'], 400);
            }

            withSchemaUpgradeRetry($pdo, function () use ($pdo, $staffId, $supervisorId) {
                $chk = $pdo->prepare('SELECT id FROM staff WHERE id = ? AND is_active = 1 LIMIT 1');
                $chk->execute([$staffId]);
                if (!$chk->fetch()) {
                    jsonResponse(['ok' => false, 'error' => 'Selected staff not found or inactive.'], 404);
                }

                if ($supervisorId !== null) {
                    $chk->execute([$supervisorId]);
                    if (!$chk->fetch()) {
                        jsonResponse(['ok' => false, 'error' => 'Selected supervisor not found or inactive.'], 404);
                    }
                }

                if (wouldCreateCycle($pdo, $staffId, $supervisorId)) {
                    jsonResponse(['ok' => false, 'error' => 'Cannot assign: this would create a circular reporting loop (A -> B -> A).'], 400);
                }

                $upd = $pdo->prepare('UPDATE staff SET supervisor_id = ? WHERE id = ?');
                $upd->execute([$supervisorId, $staffId]);
                syncSupervisorFlags($pdo);
            });

            jsonResponse(['ok' => true]);
        }

        if ($action === 'bulk_assign_supervisor') {
            $supervisorId = (isset($input['supervisor_id']) && $input['supervisor_id'] !== '' && $input['supervisor_id'] !== null)
                ? (int)$input['supervisor_id']
                : null;
            $rawIds = $input['staff_ids'] ?? [];
            if (!is_array($rawIds) || !count($rawIds)) {
                jsonResponse(['ok' => false, 'error' => 'Please select at least one staff member.'], 400);
            }

            $staffIds = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn($v) => $v > 0)));
            if (!count($staffIds)) {
                jsonResponse(['ok' => false, 'error' => 'No valid staff selected.'], 400);
            }

            withSchemaUpgradeRetry($pdo, function () use ($pdo, $supervisorId, $staffIds) {
                if ($supervisorId !== null) {
                    $chk = $pdo->prepare('SELECT id FROM staff WHERE id = ? AND is_active = 1 LIMIT 1');
                    $chk->execute([$supervisorId]);
                    if (!$chk->fetch()) {
                        jsonResponse(['ok' => false, 'error' => 'Selected supervisor not found or inactive.'], 404);
                    }
                }

                $pdo->beginTransaction();
                try {
                    $upd = $pdo->prepare('UPDATE staff SET supervisor_id = ? WHERE id = ? AND is_active = 1');
                    foreach ($staffIds as $sid) {
                        if ($supervisorId !== null && wouldCreateCycle($pdo, $sid, $supervisorId)) {
                            throw new RuntimeException('Cannot assign: circular reporting loop detected for one of the selected staff.');
                        }
                        $upd->execute([$supervisorId, $sid]);
                    }
                    syncSupervisorFlags($pdo);
                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            });

            jsonResponse(['ok' => true, 'updated_count' => count($staffIds)]);
        }

        if ($action === 'toggle_active') {
            $id = (int)($input['id'] ?? 0);
            $isActive = !empty($input['is_active']) ? 1 : 0;
            if ($id <= 0) {
                jsonResponse(['ok' => false, 'error' => 'Invalid staff ID.'], 400);
            }

            $cleared = withSchemaUpgradeRetry($pdo, function () use ($pdo, $id, $isActive) {
                $pdo->beginTransaction();
                try {
                    $clearedSubs = 0;
                    if ($isActive === 0) {
                        // Detach subordinates and clear own supervisor link when archiving
                        $clearStmt = $pdo->prepare('UPDATE staff SET supervisor_id = NULL WHERE supervisor_id = ?');
                        $clearStmt->execute([$id]);
                        $clearedSubs = $clearStmt->rowCount();

                        $upd = $pdo->prepare('UPDATE staff SET is_active = 0, supervisor_id = NULL, is_supervisor = 0 WHERE id = ?');
                        $upd->execute([$id]);
                    } else {
                        $upd = $pdo->prepare('UPDATE staff SET is_active = 1 WHERE id = ?');
                        $upd->execute([$id]);
                    }
                    syncSupervisorFlags($pdo);
                    $pdo->commit();
                    return $clearedSubs;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            });

            jsonResponse(['ok' => true, 'cleared_subordinates' => $cleared]);
        }

        if ($action === 'delete_staff') {
            $id = (int)($input['id'] ?? 0);
            if ($id <= 0) {
                jsonResponse(['ok' => false, 'error' => 'Invalid staff ID.'], 400);
            }
            withSchemaUpgradeRetry($pdo, function () use ($pdo, $id) {
                $stmt = $pdo->prepare('DELETE FROM staff WHERE id = ?');
                $stmt->execute([$id]);
                syncSupervisorFlags($pdo);
            });
            jsonResponse(['ok' => true]);
        }

        if ($action === 'add_department') {
            $name = trim((string)($input['name'] ?? ''));
            if ($name === '') {
                jsonResponse(['ok' => false, 'error' => 'Department name is required.'], 400);
            }
            $stmt = $pdo->prepare('INSERT IGNORE INTO departments (name) VALUES (?)');
            $stmt->execute([$name]);
            $sel = $pdo->prepare('SELECT id, name FROM departments WHERE name = ? LIMIT 1');
            $sel->execute([$name]);
            $dept = $sel->fetch();
            jsonResponse(['ok' => true, 'department' => $dept]);
        }

        jsonResponse(['ok' => false, 'error' => 'Unknown action.'], 400);
    }

    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
} catch (RuntimeException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
