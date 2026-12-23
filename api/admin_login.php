<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$input = readJsonInput();
$username = trim((string)($input['username'] ?? ($_POST['username'] ?? '')));
$password = (string)($input['password'] ?? ($_POST['password'] ?? ''));

if ($username === '' || $password === '') {
    jsonResponse(['ok' => false, 'error' => 'Username and password are required.'], 400);
}

try {
    $pdo = getDB();
    ensureAdminsTable($pdo);

    $stmt = $pdo->prepare(
        'SELECT id, username, password_hash, full_name, is_active
         FROM admins
         WHERE username = ?
         LIMIT 1'
    );
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if (!$admin || (int)$admin['is_active'] !== 1 || !password_verify($password, (string)$admin['password_hash'])) {
        jsonResponse(['ok' => false, 'error' => 'Invalid username or password.'], 401);
    }

    startAdminSession();
    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id' => (int)$admin['id'],
        'username' => (string)$admin['username'],
        'full_name' => (string)$admin['full_name'],
    ];

    $upd = $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?');
    $upd->execute([(int)$admin['id']]);

    jsonResponse([
        'ok' => true,
        'admin' => $_SESSION['admin'],
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
