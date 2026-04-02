<?php
require_once '../config/db.php';

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $db->query("SELECT * FROM taxes WHERE is_active = 1 ORDER BY type, rate");
        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['name']) || !isset($data['rate'])) {
            jsonResponse(['success' => false, 'error' => 'Name and rate are required'], 400);
        }
        $stmt = $db->prepare("INSERT INTO taxes (name, rate, type) VALUES (:name, :rate, :type)");
        $stmt->execute([
            ':name' => $data['name'],
            ':rate' => $data['rate'],
            ':type' => $data['type'] ?? 'GST'
        ]);
        jsonResponse(['success' => true, 'message' => 'Tax added successfully']);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) jsonResponse(['success' => false, 'error' => 'ID required'], 400);
        $stmt = $db->prepare("UPDATE taxes SET is_active = 0 WHERE id = :id");
        $stmt->execute([':id' => $id]);
        jsonResponse(['success' => true, 'message' => 'Tax removed']);
        break;

    default:
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}
