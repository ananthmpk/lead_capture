<?php
require_once __DIR__ . '/../config.php';

session_name(SESSION_NAME);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$leadId = isset($_GET['id']) ? (int) $_GET['id'] : null;

// POST with _method override
if ($method === 'POST' && !empty($_POST['_method'])) {
    $override = strtoupper($_POST['_method']);
    if ($override === 'PATCH' || $override === 'DELETE') {
        $method = $override;
    }
}


switch ($method) {

    // POST /leads — public form submission
    case 'POST':
        check_rate_limit(client_ip());

        $data = request_body();
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $source = trim($data['source'] ?? '');
        $notes = trim($data['notes'] ?? '');

        if (!empty($data['website']))
            json_out(true, 'Lead created successfully.', ['data' => ['id' => 0]], 201);
        if (!$name)
            json_out(false, 'Name is required.', [], 422);
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL))
            json_out(false, 'Invalid email.', [], 422);
        if (!$phone || !preg_match('/^\+?[\d\s\-\(\)]{7,20}$/', $phone))
            json_out(false, 'Invalid phone number.', [], 422);
        if (!$source || !in_array($source, LEAD_SOURCES, true))
            json_out(false, 'Please select a valid source.', [], 422);
        if (strlen($notes) > MAX_NOTES_LENGTH)
            json_out(false, 'Notes too long.', [], 422);

        try {
            $row = db()->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetch();
            $ownerId = $row ? (int) $row['id'] : 1;

            $stmt = db()->prepare(
                'INSERT INTO leads (user_id, name, email, phone, source, notes, status, created_at, updated_at)
                 VALUES (:uid, :name, :email, :phone, :source, :notes, "new", NOW(), NOW())'
            );
            $stmt->execute([
                ':uid' => $ownerId,
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':source' => $source,
                ':notes' => $notes,
            ]);
            $id = (int) db()->lastInsertId();
        } catch (RuntimeException $e) {
            error_log('[leads] create: ' . $e->getMessage());
            json_out(false, 'Failed to save lead. Please try again.', [], 500);
        }

        json_out(true, 'Lead created successfully.', ['data' => ['id' => $id]], 201);
        break;

    // GET /leads — authenticated list with filters + pagination
    case 'GET':
        require_login();

        $uid = user_id();

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(MAX_PAGE_SIZE, max(1, (int) ($_GET['per_page'] ?? DEFAULT_PAGE_SIZE)));

        $where = ['user_id = :uid'];
        $params = [':uid' => $uid];

        if (!empty($_GET['status']) && in_array($_GET['status'], LEAD_STATUSES, true)) {
            $where[] = 'status = :status';
            $params[':status'] = $_GET['status'];
        }
        if (!empty($_GET['source']) && in_array($_GET['source'], LEAD_SOURCES, true)) {
            $where[] = 'source = :source';
            $params[':source'] = $_GET['source'];
        }
        if (!empty($_GET['search'])) {
            $s = '%' . clean($_GET['search']) . '%';
            $where[] = '(name LIKE :s OR email LIKE :s2)';
            $params[':s'] = $s;
            $params[':s2'] = $s;
        }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        $countStmt = db()->prepare("SELECT COUNT(*) as total FROM leads $whereSQL");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetch()['total'];

        $dataStmt = db()->prepare(
            "SELECT id, name, email, phone, source, notes, status, created_at, updated_at
             FROM leads $whereSQL
             ORDER BY created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v)
            $dataStmt->bindValue($k, $v);
        $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $dataStmt->execute();

        $lastPage = max(1, (int) ceil($total / $perPage));

        json_out(true, 'Leads retrieved.', [
            'data' => $dataStmt->fetchAll(),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
            ],
        ]);
        break;

    // PATCH — update lead status
    case 'PATCH':
        require_login();

        if (!$leadId)
            json_out(false, 'Lead ID required.', [], 400);

        $uid = user_id();
        $data = request_body() ?: $_POST;
        $newStatus = clean($data['status'] ?? '');

        if (!in_array($newStatus, LEAD_STATUSES, true)) {
            json_out(false, 'Invalid status.', [], 422);
        }

        $lead = db()->prepare('SELECT id, user_id, status FROM leads WHERE id = :id LIMIT 1');
        $lead->execute([':id' => $leadId]);
        $lead = $lead->fetch();

        if (!$lead)
            json_out(false, 'Lead not found.', [], 404);
        if ((int) $lead['user_id'] !== $uid)
            json_out(false, 'Forbidden.', [], 403);

        $oldStatus = $lead['status'];
        if ($oldStatus === $newStatus) {
            json_out(true, 'Status unchanged.', ['data' => ['id' => $leadId, 'status' => $newStatus]]);
        }

        db()->prepare('UPDATE leads SET status = :status, updated_at = NOW() WHERE id = :id')
            ->execute([':status' => $newStatus, ':id' => $leadId]);

        // Send response to client BEFORE firing webhook.
        // This prevents slow or failing webhook from delaying the user's response.
        $body = json_encode([
            'success' => true,
            'message' => 'Lead status updated.',
            'data'    => ['id' => $leadId, 'status' => $newStatus],
        ]);
        http_response_code(200);
        header('Content-Length: ' . strlen($body));
        header('Connection: close');
        echo $body;
        if (ob_get_level()) ob_end_flush();
        flush();

        // Fire webhook after client has received the response
        ignore_user_abort(true);
        fire_webhook($leadId, $uid, $oldStatus, $newStatus);
        exit;

    default:
        json_out(false, 'Method not allowed.', [], 405);
}
