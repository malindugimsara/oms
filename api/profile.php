<?php
/**
 * Self-Service Profile & Password Management API (All Logged-In Roles)
 * GET  /api/profile.php -> Fetch current user's profile & permissions
 * POST /api/profile.php -> action=update_profile | action=change_password
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$authUser = requireApiAuth();
$userId   = (int) ($authUser['id'] ?? 0);
$method   = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $stmt = $pdo->prepare('
            SELECT id, company_id, name, email, role, is_active, last_login_at, created_at
            FROM users
            WHERE id = ?
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        if (!$row) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'Account not found.']);
            exit;
        }

        $row['id']          = (int) $row['id'];
        $row['is_active']   = (int) $row['is_active'];
        $row['role_label']  = getRoleLabel((string) $row['role']);
        $row['initials']    = getUserInitials((string) $row['name']);
        $row['permissions'] = getRolePermissions((string) $row['role']);

        echo json_encode(['status' => 'ok', 'profile' => $row]);
        exit;
    }

    if ($method === 'POST') {
        $raw  = file_get_contents('php://input');
        $data = json_decode($raw ?: '', true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $action = trim((string) ($data['action'] ?? ''));

        if ($action === 'update_profile') {
            $name  = trim((string) ($data['name'] ?? ''));
            $email = strtolower(trim((string) ($data['email'] ?? '')));

            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'Full name must be between 2 and 100 characters.']);
                exit;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'Please enter a valid email address.']);
                exit;
            }

            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $dup->execute([$email, $userId]);
            if ($dup->fetch()) {
                http_response_code(409);
                echo json_encode(['status' => 'error', 'error' => 'This email address is already used by another staff account.']);
                exit;
            }

            $upd = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
            $upd->execute([$name, $email, $userId]);

            $_SESSION['oms_user']['name']  = $name;
            $_SESSION['oms_user']['email'] = $email;
            logAudit($pdo, 'auth', 'profile_updated', 'user', $userId, $email, 'Updated display name/email', $_SESSION['oms_user']);

            echo json_encode([
                'status'   => 'ok',
                'message'  => 'Profile details updated successfully.',
                'profile'  => [
                    'id'       => $userId,
                    'name'     => $name,
                    'email'    => $email,
                    'initials' => getUserInitials($name),
                ],
            ]);
            exit;
        }

        if ($action === 'change_password') {
            $currentPassword = (string) ($data['current_password'] ?? '');
            $newPassword     = (string) ($data['new_password'] ?? '');
            $confirmPassword = (string) ($data['confirm_password'] ?? '');

            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'Please fill in all password fields.']);
                exit;
            }
            if (strlen($newPassword) < 8) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'New password must be at least 8 characters long.']);
                exit;
            }
            if ($newPassword !== $confirmPassword) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'New password and confirmation do not match.']);
                exit;
            }
            if ($newPassword === $currentPassword) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'error' => 'New password must be different from your current password.']);
                exit;
            }

            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($currentPassword, (string) $row['password_hash'])) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'error' => 'Current password is incorrect.']);
                exit;
            }

            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$newHash, $userId]);

            // Rotate session ID & CSRF token for post-password-change hardening
            session_regenerate_id(true);
            $newCsrf = regenerateCsrfToken();
            logAudit($pdo, 'auth', 'password_changed', 'user', $userId, (string) ($authUser['email'] ?? ''), 'Changed own account password', $authUser);

            echo json_encode([
                'status'     => 'ok',
                'message'    => 'Password changed successfully. Your session has been refreshed.',
                'csrf_token' => $newCsrf,
            ]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['status' => 'error', 'error' => 'Unsupported profile action.']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
}
