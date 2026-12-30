<?php
/**
 * Create or reset an administrator from the command line.
 *
 * Usage:
 *   php scripts/create-admin.php "Samson Musyoka" admin@skmusyoka.in "A-strong-passphrase-2026!"
 *
 * The password must be at least 12 characters and include at least one letter
 * and one number. Prefer running this over SSH or your host's terminal.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once __DIR__ . '/../includes/bootstrap.php';

$name = trim((string) ($argv[1] ?? ''));
$email = strtolower(trim((string) ($argv[2] ?? '')));
$password = (string) ($argv[3] ?? '');

if ($name === '' || $email === '' || $password === '') {
    fwrite(STDERR, "Usage: php scripts/create-admin.php \"Full Name\" email@example.com \"StrongPassword123!\"\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}
if (strlen($password) < 12 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    fwrite(STDERR, "Password must be at least 12 characters and include at least one letter and one number.\n");
    exit(1);
}

try {
    $pdo = db_or_fail();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $existing = $pdo->prepare('SELECT id FROM admin_users WHERE email = ? LIMIT 1');
    $existing->execute([$email]);
    $id = $existing->fetchColumn();

    if ($id !== false) {
        $stmt = $pdo->prepare('UPDATE admin_users SET name = ?, password_hash = ?, role = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?');
        $stmt->execute([$name, $hash, 'admin', (int) $id]);
        echo "Administrator password reset for {$email}.\n";
    } else {
        $stmt = $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $hash, 'admin']);
        echo "Administrator created for {$email}.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
