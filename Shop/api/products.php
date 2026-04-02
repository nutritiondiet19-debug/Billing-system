<?php
require_once '../config/db.php';

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';
        $limit = (int)($_GET['limit'] ?? 50);

        $sql = "SELECT p.*, t.name as tax_name, t.rate as tax_rate, t.type as tax_type 
                FROM products p 
                LEFT JOIN taxes t ON p.tax_id = t.id 
                WHERE p.is_active = 1";
        $params = [];

        if ($search) {
            $sql .= " AND (p.name LIKE :search OR p.sku LIKE :search OR p.category LIKE :search)";
            $params[':search'] = "%$search%";
        }
        if ($category) {
            $sql .= " AND p.category = :category";
            $params[':category'] = $category;
        }
        $sql .= " ORDER BY p.name ASC LIMIT $limit";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();
        jsonResponse(['success' => true, 'data' => $products]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || empty($data['name'])) {
            jsonResponse(['success' => false, 'error' => 'Product name is required'], 400);
        }
        $stmt = $db->prepare("INSERT INTO products (name, category, sku, unit, rate, stock, tax_id, description) 
                              VALUES (:name, :category, :sku, :unit, :rate, :stock, :tax_id, :description)");
        $stmt->execute([
            ':name'        => $data['name'],
            ':category'    => $data['category'] ?? '',
            ':sku'         => $data['sku'] ?? '',
            ':unit'        => $data['unit'] ?? 'Meter',
            ':rate'        => $data['rate'] ?? 0,
            ':stock'       => $data['stock'] ?? 0,
            ':tax_id'      => $data['tax_id'] ?? null,
            ':description' => $data['description'] ?? '',
        ]);
        jsonResponse(['success' => true, 'id' => $db->lastInsertId(), 'message' => 'Product added']);
        break;

    case 'PUT':
        $id = $_GET['id'] ?? null;
        if (!$id) jsonResponse(['success' => false, 'error' => 'ID required'], 400);
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $db->prepare("UPDATE products SET name=:name, category=:category, sku=:sku, unit=:unit, 
                              rate=:rate, stock=:stock, tax_id=:tax_id, description=:description WHERE id=:id");
        $stmt->execute([
            ':name'        => $data['name'],
            ':category'    => $data['category'] ?? '',
            ':sku'         => $data['sku'] ?? '',
            ':unit'        => $data['unit'] ?? 'Meter',
            ':rate'        => $data['rate'] ?? 0,
            ':stock'       => $data['stock'] ?? 0,
            ':tax_id'      => $data['tax_id'] ?? null,
            ':description' => $data['description'] ?? '',
            ':id'          => $id,
        ]);
        jsonResponse(['success' => true, 'message' => 'Product updated']);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) jsonResponse(['success' => false, 'error' => 'ID required'], 400);
        $stmt = $db->prepare("UPDATE products SET is_active = 0 WHERE id = :id");
        $stmt->execute([':id' => $id]);
        jsonResponse(['success' => true, 'message' => 'Product deleted']);
        break;

    default:
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}
