<?php
/**
 * API Endpoint: Activity & Audit Trail Logs (Admin Only)
 * GET /api/audit_log.php?module=&user_id=&from_date=&to_date=&q=&limit=
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('manage_users');
$companyId = (int) ($authUser['company_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
    exit;
}

try {
    $module   = trim((string) ($_GET['module'] ?? ''));
    $userId   = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int) $_GET['user_id'] : 0;
    $fromDate = trim((string) ($_GET['from_date'] ?? ''));
    $toDate   = trim((string) ($_GET['to_date'] ?? ''));
    $q        = trim((string) ($_GET['q'] ?? ''));
    $limit    = min(300, max(20, (int) ($_GET['limit'] ?? 100)));

    $where  = ['company_id = ?'];
    $params = [$companyId];

    if ($module !== '') {
        $where[]  = 'module = ?';
        $params[] = $module;
    }
    if ($userId > 0) {
        $where[]  = 'user_id = ?';
        $params[] = $userId;
    }
    if ($fromDate !== '') {
        $where[]  = 'DATE(created_at) >= ?';
        $params[] = $fromDate;
    }
    if ($toDate !== '') {
        $where[]  = 'DATE(created_at) <= ?';
        $params[] = $toDate;
    }
    if ($q !== '') {
        $like     = '%' . $q . '%';
        $where[]  = '(user_name LIKE ? OR action LIKE ? OR entity_label LIKE ? OR details LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = implode(' AND ', $where);
    $stmt = $pdo->prepare("
        SELECT id, user_id, user_name, user_role, module, action, entity_type, entity_id, entity_label, details, ip_address, created_at
        FROM audit_logs
        WHERE {$whereSql}
        ORDER BY id DESC
        LIMIT {$limit}
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();

    // Quick summary counts
    $statStmt = $pdo->prepare('
        SELECT
            COUNT(*) AS total_events,
            SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) AS today_events,
            COUNT(DISTINCT user_id) AS active_staff
        FROM audit_logs
        WHERE company_id = ?
    ');
    $statStmt->execute([$companyId]);
    $stats = $statStmt->fetch() ?: ['total_events' => 0, 'today_events' => 0, 'active_staff' => 0];

    // Staff list for filter dropdown
    $uStmt = $pdo->prepare('SELECT id, name, role FROM users WHERE company_id = ? ORDER BY name ASC');
    $uStmt->execute([$companyId]);
    $users = $uStmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'stats'  => [
            'total_events' => (int) ($stats['total_events'] ?? 0),
            'today_events' => (int) ($stats['today_events'] ?? 0),
            'active_staff' => (int) ($stats['active_staff'] ?? 0),
        ],
        'users'  => $users,
        'logs'   => $logs,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
}
