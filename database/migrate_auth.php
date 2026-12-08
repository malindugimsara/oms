<?php
/**
 * Migration: Auth Roles (admin, operator, packing, accounts) & last_login_at
 * Safe to run multiple times (idempotent).
 */

require_once __DIR__ . '/../config/db.php';

try {
    // 1. Update existing 'warehouse' -> 'packing', 'manager' -> 'accounts' if any
    $pdo->exec("UPDATE users SET role = 'operator' WHERE role NOT IN ('admin','operator','packing','accounts')");

    // 2. Alter ENUM to match requested 4 roles
    $pdo->exec("
        ALTER TABLE users
        MODIFY COLUMN role ENUM('admin','operator','packing','accounts') NOT NULL DEFAULT 'operator'
    ");

    // 3. Add last_login_at column if missing
    $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('last_login_at', $cols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_login_at TIMESTAMP NULL DEFAULT NULL AFTER is_active");
    }

    // 4. Seed demo Packing Staff & Accounts users if not already present (password: password123)
    $defaultHash = password_hash('password123', PASSWORD_BCRYPT);
    $demoUsers = [
        ['Packing Staff', 'packing@hetxa.lk', 'packing'],
        ['Accounts Officer', 'accounts@hetxa.lk', 'accounts'],
    ];

    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $ins   = $pdo->prepare('
        INSERT INTO users (company_id, name, email, password_hash, role, is_active)
        VALUES (1, ?, ?, ?, ?, 1)
    ');

    $added = 0;
    foreach ($demoUsers as [$name, $email, $role]) {
        $check->execute([$email]);
        if (!$check->fetch()) {
            $ins->execute([$name, $email, $defaultHash, $role]);
            $added++;
        }
    }

    echo json_encode([
        'status'      => 'success',
        'added_users' => $added,
        'total_users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}
