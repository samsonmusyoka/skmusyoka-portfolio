<?php
/**
 * Consultation inquiries — /api/admin/inquiries.php
 *
 *   GET                 → { inquiries: [...] }
 *   PATCH { id, status } → update status (new | read | replied | archived)
 *   DELETE ?id=<n>      → permanently delete an inquiry
 */
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$method = api_method('GET', 'PATCH', 'DELETE');
api_require_admin();

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    api_database_unavailable($e, 'inquiries');
}

/**
 * @return array<string, mixed>
 */
function inquiry_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'phone' => (string) ($row['phone'] ?? ''),
        'company' => (string) ($row['company'] ?? ''),
        'serviceInterest' => (string) ($row['service_interest'] ?? $row['project_type'] ?? ''),
        'budgetRange' => (string) ($row['budget_range'] ?? ''),
        'message' => (string) $row['message'],
        'sourcePage' => (string) ($row['source_page'] ?? ''),
        'status' => (string) $row['status'],
        'mailSent' => (int) ($row['mail_sent'] ?? 0) === 1,
        'createdAt' => (string) $row['created_at'],
    ];
}

if ($method === 'GET') {
    try {
        $rows = $pdo->query(
            'SELECT id, name, email, phone, company, service_interest, budget_range, message, source_page, status, mail_sent, created_at
             FROM contact_inquiries
             ORDER BY created_at DESC, id DESC
             LIMIT 100'
        )->fetchAll();
    } catch (Throwable $e) {
        error_log('[api admin inquiries] ' . $e->getMessage());
        api_error('Inquiries could not be loaded. Make sure database.sql has been imported.', 500, ['code' => 'inquiries']);
    }

    api_json(['ok' => true, 'inquiries' => array_map('inquiry_payload', $rows)]);
}

api_require_csrf();

if ($method === 'PATCH') {
    $input = api_body();
    $id = is_numeric($input['id'] ?? null) ? (int) $input['id'] : 0;
    $status = is_string($input['status'] ?? null) ? $input['status'] : '';
    $allowed = ['new', 'read', 'replied', 'archived'];

    if ($id <= 0) {
        api_error('The inquiry id is required.', 400, ['code' => 'id']);
    }
    if (!in_array($status, $allowed, true)) {
        api_error('Status must be one of: ' . implode(', ', $allowed) . '.', 422, ['code' => 'status']);
    }

    try {
        $stmt = $pdo->prepare('UPDATE contact_inquiries SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        if ($stmt->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT COUNT(*) FROM contact_inquiries WHERE id = ?');
            $exists->execute([$id]);
            if ((int) $exists->fetchColumn() === 0) {
                api_error('That inquiry no longer exists.', 404, ['code' => 'not_found']);
            }
        }
        $row = $pdo->prepare('SELECT id, name, email, phone, company, service_interest, budget_range, message, source_page, status, mail_sent, created_at FROM contact_inquiries WHERE id = ?');
        $row->execute([$id]);
        $fresh = $row->fetch();
    } catch (Throwable $e) {
        error_log('[api admin inquiries patch] ' . $e->getMessage());
        api_error('The inquiry could not be updated. Please try again.', 500, ['code' => 'update']);
    }

    api_json(['ok' => true, 'inquiry' => $fresh !== false ? inquiry_payload($fresh) : null]);
}

// DELETE
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    api_error('The inquiry id is required.', 400, ['code' => 'id']);
}

try {
    $stmt = $pdo->prepare('DELETE FROM contact_inquiries WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        api_error('That inquiry no longer exists.', 404, ['code' => 'not_found']);
    }
} catch (Throwable $e) {
    error_log('[api admin inquiries delete] ' . $e->getMessage());
    api_error('The inquiry could not be deleted. Please try again.', 500, ['code' => 'delete']);
}

api_json(['ok' => true, 'id' => $id]);
