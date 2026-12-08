<?php
/**
 * API Endpoint: User Management & Role Permissions (Admin Only)
 * GET    /api/users.php         -> List all users + KPI stats + role metadata
 * POST   /api/users.php         -> Create or update user (id=0 for create, id>0 for update)
 * DELETE /api/users.php?id=X    -> Delete user (cannot delete self or last active admin)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser  = requireApiAuth('manage_users');
$companyId = (int) ($authUser['company_id'] ?? 1);
$method    = $_SERVER['REQUEST_METHOD'];

$validRoles = array_keys(OMS_ROLE_LABELS);

if ($method === 'GET') {
    try {
        $search = trim((string) ($_GET['search'] ?? ''));
        $role   = trim((string) ($_GET['role'] ?? ''));

        $where  = ['company_id = ?'];
        $params = [$companyId];

        if ($search !== '') {
            $where[]  = '(name LIKE ? OR email LIKE ?)';
            $like     = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($role !== '' && in_array($role, $validRoles, true)) {
            $where[]  = 'role = ?';
            $params[] = $role;
        }

        $sql = '
            SELECT id, company_id, name, email, role, is_active, last_login_at, created_at
            FROM users
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY FIELD(role, "admin", "operator", "packing", "accounts"), id ASC
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        $statStmt = $pdo->prepare('
            SELECT
                COUNT(*) AS total_users,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_users,
                SUM(CASE WHEN role = "admin" AND is_active = 1 THEN 1 ELSE 0 END) AS active_admins
            FROM users
            WHERE company_id = ?
        ');
        $statStmt->execute([$companyId]);
        $stats = $statStmt->fetch() ?: ['total_users' => 0, 'active_users' => 0, 'active_admins' => 0];

        echo json_encode([
            'status'          => 'success',
            'users'           => $users,
            'stats'           => $stats,
            'role_labels'     => OMS_ROLE_LABELS,
            'role_permissions'=> OMS_ROLE_PERMISSIONS,
            'current_user_id' => (int) $authUser['id'],
        ], JSON_PRETTY_PRINT);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to load users.']);
    }
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Invalid JSON payload.']);
        exit;
    }

    $id       = (int) ($input['id'] ?? 0);
    $name     = trim((string) ($input['name'] ?? ''));
    $email    = strtolower(trim((string) ($input['email'] ?? '')));
    $role     = trim((string) ($input['role'] ?? 'operator'));
    $password = (string) ($input['password'] ?? '');
    $isActive = isset($input['is_active']) ? ((int) $input['is_active'] ? 1 : 0) : 1;

    if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Valid full name and email address are required.']);
        exit;
    }

    if (!in_array($role, $validRoles, true)) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'Invalid role selected.']);
        exit;
    }

    try {
        // Check duplicate email
        $dupStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $dupStmt->execute([$email, $id]);
        if ($dupStmt->fetch()) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'error' => 'A user with this email already exists.']);
            exit;
        }

        if ($id === 0) {
            if (strlen($password) < 6) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'Password must be at least 6 characters for new users.']);
                exit;
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins  = $pdo->prepare('
                INSERT INTO users (company_id, name, email, password_hash, role, is_active)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([$companyId, $name, $email, $hash, $role, $isActive]);
            $newId = (int) $pdo->lastInsertId();

            echo json_encode([
                'status'  => 'success',
                'message' => 'User created successfully.',
                'id'      => $newId,
            ]);
            exit;
        }

        // Updating existing user
        $curStmt = $pdo->prepare('SELECT id, role, is_active FROM users WHERE id = ? AND company_id = ? LIMIT 1');
        $curStmt->execute([$id, $companyId]);
        $existing = $curStmt->fetch();
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'User not found.']);
            exit;
        }

        // Prevent admin from deactivating themselves or removing their own admin role
        if ($id === (int) $authUser['id']) {
            if ($isActive === 0) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'You cannot deactivate your own account.']);
                exit;
            }
            if ($role !== 'admin') {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'You cannot remove your own Admin role.']);
                exit;
            }
        }

        // Prevent demoting/deactivating the last active admin
        if ($existing['role'] === 'admin' && ($role !== 'admin' || $isActive === 0)) {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE company_id = ? AND role = "admin" AND is_active = 1 AND id != ?');
            $cntStmt->execute([$companyId, $id]);
            if ((int) $cntStmt->fetchColumn() <= 0) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'At least one active Admin account is required.']);
                exit;
            }
        }

        if ($password !== '') {
            if (strlen($password) < 6) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'New password must be at least 6 characters.']);
                exit;
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $upd  = $pdo->prepare('
                UPDATE users
                SET name = ?, email = ?, role = ?, is_active = ?, password_hash = ?
                WHERE id = ? AND company_id = ?
            ');
            $upd->execute([$name, $email, $role, $isActive, $hash, $id, $companyId]);
        } else {
            $upd = $pdo->prepare('
                UPDATE users
                SET name = ?, email = ?, role = ?, is_active = ?
                WHERE id = ? AND company_id = ?
            ');
            $upd->execute([$name, $email, $role, $isActive, $id, $companyId]);
        }

        // Refresh session if editing self
        if ($id === (int) $authUser['id']) {
            $_SESSION['oms_user']['name']  = $name;
            $_SESSION['oms_user']['email'] = $email;
            $_SESSION['oms_user']['role']  = $role;
        }

        echo json_encode([
            'status'  => 'success',
            'message' => 'User updated successfully.',
            'id'      => $id,
        ]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to save user.']);
    }
    exit;
}

if ($method === 'DELETE') {
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Valid user ID is required.']);
        exit;
    }

    if ($id === (int) $authUser['id']) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'error' => 'You cannot delete your own account.']);
        exit;
    }

    try {
        $curStmt = $pdo->prepare('SELECT id, role, is_active FROM users WHERE id = ? AND company_id = ? LIMIT 1');
        $curStmt->execute([$id, $companyId]);
        $existing = $curStmt->fetch();
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'User not found.']);
            exit;
        }

        if ($existing['role'] === 'admin' && (int) $existing['is_active'] === 1) {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE company_id = ? AND role = "admin" AND is_active = 1 AND id != ?');
            $cntStmt->execute([$companyId, $id]);
            if ((int) $cntStmt->fetchColumn() <= 0) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'Cannot delete the last active Admin account.']);
                exit;
            }
        }

        $del = $pdo->prepare('DELETE FROM users WHERE id = ? AND company_id = ?');
        $del->execute([$id, $companyId]);

        echo json_encode(['status' => 'success', 'message' => 'User deleted successfully.']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'error' => 'Failed to delete user (user may be referenced by order logs).']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
