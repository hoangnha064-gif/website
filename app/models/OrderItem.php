<?php
class OrderItem extends Model
{
    protected static string $table = 'order_items';
    public static function forOrder(int $orderId): array
    {
        $stmt = static::db()->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id');
        $stmt->execute(['id' => $orderId]);
        return $stmt->fetchAll();
    }
}
