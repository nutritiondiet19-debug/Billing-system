<?php
require_once '../config/db.php';

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    // ── Save new invoice ──────────────────────────────────────
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || empty($data['items'])) {
            jsonResponse(['success' => false, 'error' => 'No items provided'], 400);
        }

        // Generate invoice number
        // Check if DB is empty to reset counter
        $count = $db->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
        if ($count == 0) {
            $db->query("UPDATE settings SET invoice_counter = 1");
        }
        $settings = $db->query("SELECT * FROM settings LIMIT 1")->fetch();
        $invoiceNo = ($settings['invoice_prefix'] ?? 'INV') . '-' . str_pad($settings['invoice_counter'] ?? 1, 4, '0', STR_PAD_LEFT);

        $db->beginTransaction();
        try {
            // Insert invoice
            $stmt = $db->prepare("INSERT INTO invoices 
                (invoice_no, customer_id, customer_name, customer_phone, invoice_date,
                 subtotal, discount_type, discount_value, discount_amount, tax_total, grand_total, 
                 notes, payment_mode, status)
                VALUES (:inv_no, :cust_id, :cust_name, :cust_phone, :inv_date,
                        :subtotal, :disc_type, :disc_val, :disc_amt, :tax_total, :grand_total,
                        :notes, :pay_mode, :status)");
            $stmt->execute([
                ':inv_no'      => $invoiceNo,
                ':cust_id'     => $data['customer_id'] ?? null,
                ':cust_name'   => $data['customer_name'] ?? 'Walk-in Customer',
                ':cust_phone'  => $data['customer_phone'] ?? '',
                ':inv_date'    => $data['invoice_date'] ?? date('Y-m-d'),
                ':subtotal'    => $data['subtotal'] ?? 0,
                ':disc_type'   => $data['discount_type'] ?? '%',
                ':disc_val'    => $data['discount_value'] ?? 0,
                ':disc_amt'    => $data['discount_amount'] ?? 0,
                ':tax_total'   => $data['tax_total'] ?? 0,
                ':grand_total' => $data['grand_total'] ?? 0,
                ':notes'       => $data['notes'] ?? '',
                ':pay_mode'    => $data['payment_mode'] ?? 'Cash',
                ':status'      => $data['status'] ?? 'paid',
            ]);
            $invoiceId = $db->lastInsertId();

            // Insert items
            $itemStmt = $db->prepare("INSERT INTO invoice_items 
                (invoice_id, product_id, product_name, quantity, unit, rate, tax_id, tax_name, tax_rate, tax_amount, total)
                VALUES (:inv_id, :prod_id, :prod_name, :qty, :unit, :rate, :tax_id, :tax_name, :tax_rate, :tax_amt, :total)");

            foreach ($data['items'] as $item) {
                $itemStmt->execute([
                    ':inv_id'    => $invoiceId,
                    ':prod_id'   => $item['product_id'] ?? null,
                    ':prod_name' => $item['product_name'],
                    ':qty'       => $item['quantity'],
                    ':unit'      => $item['unit'] ?? 'Pcs',
                    ':rate'      => $item['rate'],
                    ':tax_id'    => $item['tax_id'] ?? null,
                    ':tax_name'  => $item['tax_name'] ?? '',
                    ':tax_rate'  => $item['tax_rate'] ?? 0,
                    ':tax_amt'   => $item['tax_amount'] ?? 0,
                    ':total'     => $item['total'],
                ]);
            }

            // Increment invoice counter
            $db->query("UPDATE settings SET invoice_counter = invoice_counter + 1");
            $db->commit();

            jsonResponse(['success' => true, 'invoice_id' => $invoiceId, 'invoice_no' => $invoiceNo, 'message' => 'Bill saved successfully']);
        } catch (Exception $e) {
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
        break;

    // ── Fetch invoice by ID ───────────────────────────────────
    case 'GET':
        $id = $_GET['id'] ?? null;
        if (!$id) jsonResponse(['success' => false, 'error' => 'Invoice ID required'], 400);

        $invoice = $db->prepare("SELECT i.*, s.shop_name, s.shop_address, s.shop_phone, s.shop_gst 
                                  FROM invoices i, settings s WHERE i.id = :id LIMIT 1");
        $invoice->execute([':id' => $id]);
        $inv = $invoice->fetch();
        if (!$inv) jsonResponse(['success' => false, 'error' => 'Invoice not found'], 404);

        $items = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY id");
        $items->execute([':id' => $id]);
        $inv['items'] = $items->fetchAll();

        jsonResponse(['success' => true, 'data' => $inv]);
        break;

    default:
        jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}
