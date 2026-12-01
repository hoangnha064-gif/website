<?php
// Doi chieu session voi CSDL; gia va thong tin san pham luon doc tu CSDL.
class CartService
{
    public static function build(): array
    {
        $items = Cart::items();
        if (!$items) {
            return ['lines' => [], 'subtotal' => 0, 'adjusted' => false, 'removed' => []];
        }

        $products = Product::findManyWithImage(array_keys($items));
        $lines = [];
        $subtotal = 0.0;
        $adjusted = false;
        $removed = [];

        foreach ($items as $id => $qty) {
            $id = (int)$id;
            $product = $products[$id] ?? null;

            if (!$product || $product['status'] !== 'active') {
                Cart::remove($id);
                $removed[] = $product['name'] ?? ('Sản phẩm #' . $id);
                continue;
            }

            $stock = max(0, (int)$product['stock']);
            $qty = max(1, (int)$qty);
            if ($stock <= 0) {
                Cart::remove($id);
                $removed[] = $product['name'];
                continue;
            }
            if ($qty > $stock) {
                $qty = $stock;
                Cart::setQuantity($id, $qty);
                $adjusted = true;
            }

            $price = (float)$product['price'];
            $lineTotal = $price * $qty;
            $subtotal += $lineTotal;
            $lines[] = [
                'product_id' => $id,
                'name' => $product['name'],
                'price' => $price,
                'quantity' => $qty,
                'stock' => $stock,
                'line_total' => $lineTotal,
                'image' => $product['image'] ?? null,
            ];
        }

        return compact('lines', 'subtotal', 'adjusted', 'removed');
    }

    /**
     * Tinh tien cho gio hang theo phuong thuc van chuyen va ma giam gia dang luu trong session.
     * Ma khong con hop le se bi bo khoi session. Dung chung cho trang gio hang va trang thanh toan
     * de hai noi luon hien cung mot con so.
     *
     * @return array{0: array, 1: string, 2: string} [pricing, shippingMethod, couponCode]
     */
    public static function pricingFromSession(array $cart): array
    {
        $shippingMethod = in_array($_SESSION['shipping_method'] ?? '', ['standard', 'express'], true)
            ? $_SESSION['shipping_method'] : 'standard';
        $couponCode = (string)($_SESSION['coupon_code'] ?? '');

        $pricing = PricingService::calculate($cart['lines'], $couponCode, $shippingMethod);
        if ($couponCode !== '' && !empty($pricing['errors'])) {
            unset($_SESSION['coupon_code']);
            $couponCode = '';
            $pricing = PricingService::calculate($cart['lines'], null, $shippingMethod);
        }

        return [$pricing, $shippingMethod, $couponCode];
    }
}
