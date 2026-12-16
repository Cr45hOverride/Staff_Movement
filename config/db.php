<?php
declare(strict_types=1);

/**
 * Database & App Configuration
 * Update these values when deploying from local XAMPP to production
 * (https://jupiter.kismec.org.my/staff_movement).
 */
date_default_timezone_set('Asia/Kuala_Lumpur');

define('DB_HOST', 'localhost');
define('DB_NAME', 'kismec_staff_movement');
define('DB_USER', 'kismec_staff_movement');
define('DB_PASS', 'kismec_staff_movement');
define('DB_CHARSET', 'utf8mb4');

// Simple Admin PIN for managing staff, supervisors, and printing QR codes
define('ADMIN_PIN', '1234');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    // Align MySQL session timezone with Asia/Kuala_Lumpur (+08:00)
    $pdo->exec("SET time_zone = '+08:00'");
    return $pdo;
}

function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonInput(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Normalize Malaysian/international WhatsApp phone numbers to digits only.
 * Converts local 01x... numbers to 601x... so wa.me links work reliably.
 */
function normalizePhone(string $raw): string {
    $digits = preg_replace('/\D+/', '', $raw);
    if ($digits === '') {
        return '';
    }
    if (strpos($digits, '0') === 0) {
        return '6' . $digits;
    }
    return $digits;
}

/**
 * Safely adds newer schema columns (`staff.is_active`, `movements.will_return`)
 * on existing databases if they are not present yet.
 */
function ensureSchemaUpgrades(PDO $pdo): void {
    $checks = [
        ['table' => 'staff', 'column' => 'is_active', 'ddl' => 'ALTER TABLE `staff` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_supervisor`'],
        ['table' => 'movements', 'column' => 'will_return', 'ddl' => 'ALTER TABLE `movements` ADD COLUMN `will_return` TINYINT(1) NOT NULL DEFAULT 1 AFTER `reason`'],
    ];

    foreach ($checks as $item) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$item['table'], $item['column']]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec($item['ddl']);
        }
    }
}

/**
 * Executes a callback against PDO, automatically running schema upgrades once
 * if an older table is missing newly added columns (SQLSTATE 42S22).
 */
function withSchemaUpgradeRetry(PDO $pdo, callable $fn) {
    try {
        return $fn();
    } catch (PDOException $e) {
        if ($e->getCode() === '42S22') {
            ensureSchemaUpgrades($pdo);
            return $fn();
        }
        throw $e;
    }
}
