<?php

require_once __DIR__ . '/../core/Database.php';

class SaleItem
{
    public static function create(array $data): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('
            INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, line_total)
            VALUES (:sale_id, :product_id, :quantity, :unit_price, :line_total)
        ');
        $stmt->execute([
            ':sale_id'    => $data['sale_id'],
            ':product_id' => $data['product_id'],
            ':quantity'   => $data['quantity'],
            ':unit_price' => $data['unit_price'],
            ':line_total' => $data['line_total'],
        ]);
    }
}

