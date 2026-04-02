<?php
require_once '../config/db.php';

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $search = $_GET['search'] ?? '';
        $sql = "SELECT * FROM customers WHERE 1=1";
        $params = [];
        if ($search) {
            $sql .= " AND (name LIKE :search OR phone LIKE :search OR email LIKE :search)";
            $params[':search'] = "%$search%";
        }
        $sql .= " ORDER BY name ASC LIMIT 100";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || empty($data['name'])) {
            jsonResponse(['success' => false, 'error' => 'Customer name is required'], 400);
        }
        $stmt = $db->prepare("INSERT INTO customers (name, phone, email, address, gstin) VALUES (:name, :phone, :email, :address, :gstin)");
        $stmt->execute([
            ':name'    => $data['name'],
            ':phone'   => $data['phone'] ?? '',
            ':email'   => $data['email'] ?? '',
            ':address' => $data['address'] ?? '',
            ':gstin'   => $data['gstin'] ?? '',
        ]);
        jsonResponse(['success' => true, 'id' => $db->lastInsertId(), 'message' => 'Customer added']);
        break;

    case 'PUT':
        $id = $_GET['id'] ?? null;
        if (!$id) jsonResponse(['success' => false, 'error' => 'ID required'], 400);
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $db->prepare("UPDATE customers SET name=:name, phone=:phone, email=:email, address=:address, gstin=:gstin WHERE id=:id");
        $stmt->execute([':name' => $data['name'], ':phone' => $data['phone'] ?? '', ':email' => $data['email'] ?? '', ':address' => $data['address'] ?? '', ':gstin' => $data['gstin'] ?? '', ':id' => $id]);
        jsonResponse(['success' => true, 'message' => 'Customer updated']);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) jsonResponse(['success' => false, 'error' => 'ID required'], 400);
        $stmt = $db->prepare("DELETE FROM customers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        jsonResponse(['success' => true, 'message' => 'Customer deleted']);
        break;

    default:
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}
