<?php

require_once __DIR__ . '/../core/Database.php';

class Product
{
    public static function search(string $keyword = ''): array
    {
        $db = Database::getConnection();
        if ($keyword === '') {
            // 默认按商品编码排序（例如 P001, P002...）
            $stmt = $db->query('SELECT * FROM products WHERE is_active = 1 ORDER BY product_code ASC, name ASC');
            return $stmt->fetchAll();
        }

        $stmt = $db->prepare('
            SELECT * FROM products 
            WHERE is_active = 1 AND (product_code LIKE :kw OR name LIKE :kw)
            ORDER BY product_code ASC, name ASC
        ');
        $stmt->execute([':kw' => '%' . $keyword . '%']);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM products WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('
            INSERT INTO products (product_code, name, description, image_path, price, stock_quantity, low_stock_threshold, is_active, created_at, updated_at)
            VALUES (:product_code, :name, :description, :image_path, :price, :stock_quantity, :low_stock_threshold, 1, NOW(), NOW())
        ');
        $stmt->execute([
            ':product_code'        => $data['product_code'],
            ':name'                => $data['name'],
            ':description'         => $data['description'] ?? '',
            ':image_path'          => $data['image_path'] ?? null,
            ':price'               => $data['price'],
            ':stock_quantity'      => $data['stock_quantity'],
            ':low_stock_threshold' => $data['low_stock_threshold'] ?? 0,
        ]);
    }

    public static function update(int $id, array $data): void
    {
        $db = Database::getConnection();
        
        // Build update query dynamically to handle optional image_path
        $fields = [
            'product_code = :product_code',
            'name = :name',
            'description = :description',
            'price = :price',
            'stock_quantity = :stock_quantity',
            'low_stock_threshold = :low_stock_threshold',
            'updated_at = NOW()'
        ];
        
        $params = [
            ':product_code'        => $data['product_code'],
            ':name'                => $data['name'],
            ':description'         => $data['description'] ?? '',
            ':price'               => $data['price'],
            ':stock_quantity'      => $data['stock_quantity'],
            ':low_stock_threshold' => $data['low_stock_threshold'] ?? 0,
            ':id'                  => $id,
        ];
        
        // Only update image_path if provided
        if (isset($data['image_path'])) {
            $fields[] = 'image_path = :image_path';
            $params[':image_path'] = $data['image_path'];
        }
        
        $stmt = $db->prepare('
            UPDATE products
            SET ' . implode(', ', $fields) . '
            WHERE id = :id
        ');
        $stmt->execute($params);
    }
    
    public static function deleteImage(int $id): void
    {
        $product = self::find($id);
        if ($product && $product['image_path']) {
            $imagePath = __DIR__ . '/../../' . $product['image_path'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        
        $db = Database::getConnection();
        $stmt = $db->prepare('UPDATE products SET image_path = NULL, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function softDelete(int $id): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('UPDATE products SET is_active = 0, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function decreaseStock(int $productId, int $qty): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('
            UPDATE products
            SET stock_quantity = stock_quantity - :qty
            WHERE id = :id
        ');
        $stmt->execute([
            ':qty' => $qty,
            ':id'  => $productId,
        ]);
    }
}

