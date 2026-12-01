<?php
class Order
{
    /**
     * Tao don hang va tru ton kho trong cung mot transaction.
     * Gia va ten san pham duoc doc lai tu database, khong tin du lieu tu form.
     * Phi van chuyen va giam gia duoc tinh lai bang PricingService (cung cach tinh voi gio hang).
     */
    public static function create(
        array $customer,
        array $cartItems,
        string $couponCode = '',
        string $shippingMethod = 'standard'
    ): int {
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
                 (user_id, customer_name, customer_phone, customer_email, shipping_address,
                  customer_note, subtotal, shipping_fee, discount_amount, coupon_code, shipping_method,
                  total, payment_method, payment_status, status)
                 VALUES
                 (:user_id, :customer_name, :customer_phone, :customer_email, :shipping_address,
                  :customer_note, :subtotal, :shipping_fee, :discount_amount, :coupon_code, :shipping_method,
                  :total, 'cod', 'unpaid', 'pending')"
            );
            $stmt->execute([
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
                 SET stock = stock - :quantity, sold_count = sold_count + :quantity
                 WHERE id = :id AND stock >= :quantity"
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
                    'quantity' => $product['quantity'],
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

    public static function findWithItems(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $order = $stmt->fetch();

        if (!$order) return null;

        $items = $db->prepare(
            "SELECT * FROM order_items WHERE order_id = :order_id ORDER BY id ASC"
        );
        $items->execute(['order_id' => $id]);
        $order['items'] = $items->fetchAll();

        return $order;
    }
}
