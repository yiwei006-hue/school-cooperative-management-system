<?php

require_once __DIR__ . '/../core/Database.php';

class Sale
{
    public static function create(array $data): int
    {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $invoiceNo = 'INV' . date('YmdHis');
            $stmt = $db->prepare('
                INSERT INTO sales (invoice_no, sold_at, cashier_id, student_id, total_amount, payment_method, received_amount, change_amount)
                VALUES (:invoice_no, NOW(), :cashier_id, :student_id, :total_amount, :payment_method, :received_amount, :change_amount)
            ');
            $stmt->execute([
                ':invoice_no'      => $invoiceNo,
                ':cashier_id'      => $data['cashier_id'],
                ':student_id'      => $data['student_id'],
                ':total_amount'    => $data['total_amount'],
                ':payment_method'  => $data['payment_method'],
                ':received_amount' => $data['received_amount'],
                ':change_amount'   => $data['change_amount'],
            ]);
            $saleId = (int)$db->lastInsertId();
            $db->commit();
            return $saleId;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}

