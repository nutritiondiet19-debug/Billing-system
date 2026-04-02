<?php
require_once '../config/db.php';

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $page   = (int)($_GET['page'] ?? 1);
    $limit  = (int)($_GET['limit'] ?? 20);
    $offset = ($page - 1) * $limit;
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';

    $sql    = "SELECT * FROM invoices WHERE 1=1";
    $params = [];

    if ($search) {
        $sql .= " AND (invoice_no LIKE :s OR customer_name LIKE :s OR customer_phone LIKE :s)";
        $params[':s'] = "%$search%";
    }
    if ($status) {
        $sql .= " AND status = :status";
        $params[':status'] = $status;
    }

    $count = $db->prepare(str_replace("SELECT *", "SELECT COUNT(*)", $sql));
    $count->execute($params);
    $total = $count->fetchColumn();

    $sql .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    // Summary stats
    $stats = $db->query("SELECT 
        COUNT(*) as total_invoices,
        SUM(grand_total) as total_sales,
        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN grand_total ELSE 0 END) as today_sales,
        COUNT(DISTINCT customer_id) as total_customers
        FROM invoices")->fetch();

    jsonResponse([
        'success' => true,
        'data'    => $stmt->fetchAll(),
        'total'   => $total,
        'pages'   => ceil($total / $limit),
        'page'    => $page,
        'stats'   => $stats,
    ]);
} elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) jsonResponse(['success' => false, 'error' => 'ID required'], 400);
    $stmt = $db->prepare("DELETE FROM invoices WHERE id = :id");
    $stmt->execute([':id' => $id]);
    jsonResponse(['success' => true, 'message' => 'Invoice deleted']);
} else {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}
