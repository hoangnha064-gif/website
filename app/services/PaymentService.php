<?php
class PaymentService
{
    public static function handleCallback(int $orderId, string $transactionRef, string $status, float $amount): string
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT * FROM orders WHERE id = :id FOR UPDATE');
            $q->execute(['id' => $orderId]);
            $order = $q->fetch();
            if (!$order) throw new RuntimeException('Đơn hàng không tồn tại.');
            $q = $db->prepare('SELECT * FROM payments WHERE transaction_ref = :ref');
            $q->execute(['ref' => $transactionRef]);
            if ($previous = $q->fetch()) {
                if ((int)$previous['order_id'] !== $orderId) throw new RuntimeException('Mã giao dịch không hợp lệ.');
                $db->commit();
                return $previous['status'];
            }
            if ($order['status'] === 'CANCELLED' || $order['payment_status'] !== 'UNPAID') throw new RuntimeException('Đơn hàng không thể thanh toán.');
            if (!in_array($status, ['success','failed'], true) || $transactionRef === '' || strlen($transactionRef) > 100) throw new RuntimeException('Giao dịch không hợp lệ.');
            $db->prepare("INSERT INTO payments (order_id, method, amount, transaction_ref, status) VALUES (:id, 'online', :amount, :ref, :status)")->execute(['id'=>$orderId,'amount'=>$order['total'],'ref'=>$transactionRef,'status'=>$status]);
            if ($status === 'success') {
                $db->prepare("UPDATE orders SET payment_status='PAID', payment_method='online' WHERE id=:id")->execute(['id'=>$orderId]);
            }
            $db->commit();
            return $status;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }
}
