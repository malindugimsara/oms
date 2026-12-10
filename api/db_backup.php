<?php
/**
 * 1-Click SQL Database Backup & DB Health Info (Admin Only)
 * GET /api/db_backup.php?info=1                  -> JSON DB summary & last backup time
 * GET /api/db_backup.php?download=1&csrf={token} -> Download full .sql backup file
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (!empty($_GET['info'])) {
    header('Content-Type: application/json; charset=utf-8');
    $authUser = requireApiAuth('manage_settings');
    try {
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $stStmt = $pdo->prepare('
            SELECT COUNT(*) AS table_count,
                   COALESCE(SUM(TABLE_ROWS), 0) AS approx_rows,
                   ROUND(COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) / 1024 / 1024, 2) AS size_mb
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = ?
        ');
        $stStmt->execute([$dbName]);
        $info = $stStmt->fetch() ?: ['table_count' => 0, 'approx_rows' => 0, 'size_mb' => 0];

        $lastBackup = null;
        try {
            $lbStmt = $pdo->prepare("SELECT created_at, user_name FROM audit_logs WHERE action = 'database_backup_downloaded' ORDER BY id DESC LIMIT 1");
            $lbStmt->execute();
            $lastBackup = $lbStmt->fetch() ?: null;
        } catch (Throwable $e) {}

        echo json_encode([
            'status'      => 'success',
            'database'    => $dbName,
            'table_count' => (int) ($info['table_count'] ?? 0),
            'approx_rows' => (int) ($info['approx_rows'] ?? 0),
            'size_mb'     => (float) ($info['size_mb'] ?? 0),
            'last_backup' => $lastBackup,
        ]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    }
    exit;
}

// Download SQL Dump
$authUser = requireAuth('manage_settings');
$csrf     = (string) ($_GET['csrf'] ?? '');
if (!verifyCsrfToken($csrf)) {
    http_response_code(403);
    die('Invalid or expired security token (CSRF). Please refresh Settings and try again.');
}

@set_time_limit(120);

$dbName   = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
$filename = 'hetxa_oms_backup_' . date('Y-m-d_H-i') . '.sql';

// Fetch all base tables
$tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);

logAudit($pdo, 'settings', 'database_backup_downloaded', 'database', $dbName, $filename, 'Downloaded full SQL backup (' . count($tables) . ' tables)', $authUser);

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

$out = fopen('php://output', 'w');
fwrite($out, "-- ============================================================\n");
fwrite($out, "-- Hetxa OMS Full SQL Database Backup\n");
fwrite($out, "-- Database : {$dbName}\n");
fwrite($out, "-- Exported : " . date('Y-m-d H:i:s') . "\n");
fwrite($out, "-- By Staff : " . ($authUser['name'] ?? 'Admin') . " (" . ($authUser['email'] ?? '') . ")\n");
fwrite($out, "-- ============================================================\n\n");
fwrite($out, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
fwrite($out, "SET NAMES utf8mb4;\n");
fwrite($out, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

foreach ($tables as $tRow) {
    $table = $tRow[0];
    $safeTable = str_replace('`', '``', $table);

    fwrite($out, "-- ------------------------------------------------------------\n");
    fwrite($out, "-- Table structure for `{$safeTable}`\n");
    fwrite($out, "-- ------------------------------------------------------------\n");
    fwrite($out, "DROP TABLE IF EXISTS `{$safeTable}`;\n");

    $createRow = $pdo->query("SHOW CREATE TABLE `{$safeTable}`")->fetch(PDO::FETCH_NUM);
    if (!empty($createRow[1])) {
        fwrite($out, $createRow[1] . ";\n\n");
    }

    $dataStmt = $pdo->query("SELECT * FROM `{$safeTable}`");
    $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rows)) {
        $cols = array_map(fn($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($rows[0]));
        $colList = implode(', ', $cols);

        $chunkSize = 100;
        for ($i = 0; $i < count($rows); $i += $chunkSize) {
            $slice = array_slice($rows, $i, $chunkSize);
            $valGroups = [];
            foreach ($slice as $r) {
                $vals = [];
                foreach ($r as $v) {
                    if ($v === null) {
                        $vals[] = 'NULL';
                    } else {
                        $vals[] = $pdo->quote((string) $v);
                    }
                }
                $valGroups[] = '(' . implode(', ', $vals) . ')';
            }
            fwrite($out, "INSERT INTO `{$safeTable}` ({$colList}) VALUES\n" . implode(",\n", $valGroups) . ";\n");
        }
        fwrite($out, "\n");
    }
}

fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
fclose($out);
exit;
