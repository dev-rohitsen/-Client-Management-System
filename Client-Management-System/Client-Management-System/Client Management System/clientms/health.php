<?php
header('Content-Type: application/json');

$response = ['status' => 'ok', 'service' => 'client-management-system'];

if (isset($_GET['db']) && $_GET['db'] === '1') {
    require_once __DIR__ . '/includes/dbconnection.php';
    try {
        $stmt = $dbh->prepare('SELECT COUNT(*) AS cnt FROM tbladmin');
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_OBJ);
        $response['database'] = 'connected';
        $response['admin_count'] = (int)($row->cnt ?? 0);
    } catch (Throwable $e) {
        http_response_code(500);
        $response['status'] = 'error';
        $response['database'] = 'error';
    }
}

echo json_encode($response);
