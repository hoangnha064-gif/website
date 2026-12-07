<?php
class OrderService
{
    /**
     * Tao don hang va tru ton kho trong cung mot transaction.
     * Gia va ten san pham duoc doc lai tu database, khong tin du lieu tu form.
     * Phi van chuyen va giam gia duoc tinh lai bang PricingService (cung cach tinh voi gio hang).
     */
    public static function placeOrder(
        array $customer,
        array $cartItems,
        string $couponCode = '',
        string $shippingMethod = 'standard'
    ): int {
        if (empty($customer['user_id'])) throw new RuntimeException('Vui lòng đăng nhập.');
        ksort($cartItems, SORT_NUMERIC);
        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $subtotal = 0;
            $lockedProducts = [];

            foreach ($cartItems as $productId => $quantity) {
                $stmt = $db->prepare(
                    "SELECT id, name, price, stock, status
                     FROM products WHERE id = :id FOR UPDATE"
                );
                $stmt->execute(['id' => (int)$productId]);
                $product = $stmt->fetch();

                if (!$product || $product['status'] !== 'active') {
                    throw new RuntimeException('Một sản phẩm trong giỏ hàng không còn kinh doanh.');
                }

                $quantity = (int)$quantity;
                if ($quantity < 1 || $quantity > (int)$product['stock']) {
                    throw new RuntimeException('Số lượng sản phẩm "' . $product['name'] . '" không đủ trong kho. Vui lòng cập nhật giỏ hàng.');
                }

                $product['quantity'] = $quantity;
                $product['line_total'] = (float)$product['price'] * $quantity;
                $subtotal += $product['line_total'];
                $lockedProducts[] = $product;
            }

            if (!$lockedProducts) {
                throw new RuntimeException('Giỏ hàng đang trống.');
            }

            $priceLines = array_map(
                fn($p) => ['line_total' => $p['line_total']],
                $lockedProducts
            );
            $pricing = PricingService::calculate($priceLines, $couponCode, $shippingMethod);
            if ($couponCode !== '' && !empty($pricing['errors'])) {
                throw new RuntimeException(implode(' ', $pricing['errors']));
            }

            $shippingFee = (float)$pricing['shipping_fee'];
            $discount    = (float)$pricing['discount'];
            $total       = (float)$pricing['total'];
            $usedCoupon  = $pricing['coupon'];

            $stmt = $db->prepare(
                "INSERT INTO orders
                 (code, coupon_id, user_id, customer_name, customer_phone, customer_email, shipping_address,
                  customer_note, subtotal, shipping_fee, discount_amount, coupon_code, shipping_method,
                  total, payment_method, payment_status, status)
                 VALUES
                 (:code, :coupon_id, :user_id, :customer_name, :customer_phone, :customer_email, :shipping_address,
                  :customer_note, :subtotal, :shipping_fee, :discount_amount, :coupon_code, :shipping_method,
                  :total, 'cod', 'UNPAID', 'PENDING')"
            );
            $stmt->execute([
                'code' => self::generateOrderCode($db),
                'coupon_id' => $usedCoupon['id'] ?? null,
                'user_id' => $customer['user_id'],
                'customer_name' => $customer['name'],
                'customer_phone' => $customer['phone'],
                'customer_email' => $customer['email'] !== '' ? $customer['email'] : null,
                'shipping_address' => $customer['address'],
                'customer_note' => $customer['note'] !== '' ? $customer['note'] : null,
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'discount_amount' => $discount,
                'coupon_code' => $usedCoupon['code'] ?? null,
                'shipping_method' => $shippingMethod === 'express' ? 'express' : 'standard',
                'total' => $total,
            ]);

            $orderId = (int)$db->lastInsertId();

            $insertItem = $db->prepare(
                "INSERT INTO order_items
                 (order_id, product_id, product_name, unit_price, quantity, line_total)
                 VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity, :line_total)"
            );
            $updateStock = $db->prepare(
                "UPDATE products
                 SET stock = stock - :qty1, sold_count = sold_count + :qty2
                 WHERE id = :id AND stock >= :qty3"
            );

            foreach ($lockedProducts as $product) {
                $insertItem->execute([
                    'order_id' => $orderId,
                    'product_id' => (int)$product['id'],
                    'product_name' => $product['name'],
                    'unit_price' => $product['price'],
                    'quantity' => $product['quantity'],
                    'line_total' => $product['line_total'],
                ]);

                $updateStock->execute([
                    'qty1' => $product['quantity'],
                    'qty2' => $product['quantity'],
                    'qty3' => $product['quantity'],
                    'id' => (int)$product['id'],
                ]);

                if ($updateStock->rowCount() !== 1) {
                    throw new RuntimeException('Tồn kho vừa thay đổi. Vui lòng thử đặt hàng lại.');
                }
            }

            // Tang luot dung ma giam gia; dieu kien trong WHERE chan truong hop 2 don cung dung luot cuoi
            if ($usedCoupon !== null) {
                $useCoupon = $db->prepare(
                    "UPDATE coupons SET used_count = used_count + 1
                     WHERE id = :id AND (usage_limit = 0 OR used_count < usage_limit)"
                );
                $useCoupon->execute(['id' => (int)$usedCoupon['id']]);
                if ($useCoupon->rowCount() !== 1) {
                    throw new RuntimeException('Mã giảm giá vừa hết lượt sử dụng. Vui lòng kiểm tra lại giỏ hàng.');
                }
            }

            $db->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

 public static function changeStatus(int $orderId, string $newStatus,  ?int $changedBy, ?string $note = null, bool $customerCancel = false): void 
 {
 $db = Database::getInstance(); 
 $db->beginTransaction(); 
 try { 
 $stmt = $db->prepare('SELECT * FROM orders WHERE id = :id FOR  UPDATE'); 
 $stmt->execute(['id' => $orderId]); 
 $order = $stmt->fetch(); 
 if (!$order) { 
 throw new RuntimeException('Đơn hàng không tồn tại.');  } 
 $oldStatus = $order['status'];
 if ($customerCancel && ($oldStatus !== 'PENDING' || (int)$order['user_id'] !== $changedBy)) throw new RuntimeException('Không thể hủy đơn hàng này.');
 if ($newStatus === 'CANCELLED' && $oldStatus === 'CONFIRMED' && Auth::role() !== 'admin') {
 throw new RuntimeException('Chỉ admin được hủy đơn đã xác nhận.');
 } 
 if (!OrderStatusMachine::can($oldStatus, $newStatus)) {  throw new RuntimeException("Không thể chuyển đơn hàng từ trạng thái {$oldStatus} sang {$newStatus}."); 
 } 
 // Huy don -> hoan lai ton kho cho tung dong san pham bang bieu  thuc SQL nguyen tu, 
 // dung ky thuat giong het luc TRU kho khi tao don (chi doi dau  + thanh -). 
 if ($newStatus === 'CANCELLED') { 
 $itemsStmt = $db->prepare('SELECT product_id, quantity FROM  order_items WHERE order_id = :oid'); 
 $itemsStmt->execute(['oid' => $orderId]);  foreach ($itemsStmt->fetchAll() as $item) {  $db->prepare('UPDATE products SET stock = stock + :qty, sold_count = GREATEST(0, sold_count - :sold) WHERE id = :pid') 
 ->execute(['qty' => $item['quantity'], 'sold' => $item['quantity'], 'pid' =>  $item['product_id']]); 
 } 
 } 
 $updateFields = ['status' => $newStatus]; 
 if ($newStatus === 'DELIVERED' && $order['payment_method'] ===  'cod' && $order['payment_status'] === 'UNPAID') { 
 $updateFields['payment_status'] = 'PAID'; 
 $db->prepare( 
 'INSERT INTO payments (order_id, method, amount,  transaction_ref, status, paid_at) 
 VALUES (:order_id, \'cod\', :amount, :ref,  \'success\', CURRENT_TIMESTAMP)' 
 )->execute([ 
 'order_id' => $orderId, 
'amount' => $order['total'], 
'ref' => 'COD-' . $order['code'], 
 ]); 
 } 
 $setSql = implode(', ', array_map(fn($col) => "{$col} = 
:{$col}", array_keys($updateFields))); 
 $updateFields['id'] = $orderId; 
 $db->prepare("UPDATE orders SET {$setSql} WHERE id = :id")->execute($updateFields); 
 $db->prepare( 
 'INSERT INTO order_status_logs (order_id, old_status,  new_status, changed_by, note, created_at) 
 VALUES (:order_id, :old_status, :new_status, :changed_by,  :note, CURRENT_TIMESTAMP)' 
 )->execute([ 
 'order_id' => $orderId, 
 'old_status' => $oldStatus, 
 'new_status' => $newStatus, 
 'changed_by' => $changedBy, 
 'note' => $note, 
 ]); 
 $db->commit(); 
 } catch (Throwable $e) { 
 $db->rollBack(); 
 throw $e; 
 } 
 } 

    private static function generateOrderCode(PDO $db): string
    {
        $prefix = 'DH' . date('Ymd') . '-';
        $stmt = $db->prepare('SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(code, \'-\', -1) AS UNSIGNED)), 0) FROM orders WHERE code LIKE :prefix');
        $stmt->execute(['prefix' => $prefix . '%']);
        return $prefix . str_pad((string)((int)$stmt->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
    }
}
