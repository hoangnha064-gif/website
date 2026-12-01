<?php
class CartController extends Controller
{
    public function index(): void
    {
        $cart = CartService::build();
        if ($cart['adjusted']) {
            flash('error', 'Số lượng một số sản phẩm đã được điều chỉnh theo tồn kho hiện tại.');
        }
        if ($cart['removed']) {
            flash('error', 'Đã bỏ sản phẩm không còn kinh doanh hoặc hết hàng: ' . e(implode(', ', $cart['removed'])));
        }

        [$pricing, $shippingMethod, $couponCode] = CartService::pricingFromSession($cart);

        $this->view('cart/index', [
            'pageTitle' => 'Giỏ hàng',
            'cart' => $cart,
            'pricing' => $pricing,
            'shippingMethod' => $shippingMethod,
            'couponCode' => $couponCode,
        ]);
    }

    public function add(): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');
        $id = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $product = Product::find($id);

        if (!$product || $product['status'] !== 'active') {
            $this->respond(false, 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
            return;
        }
        $stock = (int)$product['stock'];
        if ($stock <= 0) {
            $this->respond(false, 'Sản phẩm đã hết hàng.');
            return;
        }
        $current = (int)(Cart::items()[$id] ?? 0);
        $newQty = min($stock, $current + $qty);
        Cart::setQuantity($id, $newQty);
        $message = ($current + $qty > $stock)
            ? 'Đã thêm vào giỏ. Số lượng được giới hạn theo tồn kho (' . $stock . ').'
            : 'Đã thêm sản phẩm vào giỏ hàng.';
        $this->respond(true, $message);
    }

    public function update(): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');
        $id = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 0);
        $product = Product::find($id);
        if (!$product || $product['status'] !== 'active' || $qty <= 0 || (int)$product['stock'] <= 0) {
            Cart::remove($id);
        } else {
            Cart::setQuantity($id, min($qty, (int)$product['stock']));
        }
        $this->redirect('cart/index');
    }

    public function remove(): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');
        Cart::remove((int)($_POST['product_id'] ?? 0));
        $this->redirect('cart/index');
    }

    public function clear(): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');
        Cart::clear();
        unset($_SESSION['coupon_code']);
        $this->redirect('cart/index');
    }

    public function applyCoupon(): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');
        $code = trim((string)($_POST['coupon_code'] ?? ''));
        $shippingMethod = in_array($_POST['shipping_method'] ?? '', ['standard', 'express'], true)
            ? $_POST['shipping_method'] : 'standard';

        $cart = CartService::build();
        $pricing = PricingService::calculate($cart['lines'], $code, $shippingMethod);
        $_SESSION['shipping_method'] = $shippingMethod;

        if ($code === '' || !empty($pricing['errors'])) {
            unset($_SESSION['coupon_code']);
        } else {
            $_SESSION['coupon_code'] = strtoupper($code);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => empty($pricing['errors']),
            'errors' => $pricing['errors'],
            'subtotal_fmt' => format_vnd($pricing['subtotal']),
            'discount_fmt' => format_vnd($pricing['discount']),
            'shipping_fee' => $pricing['shipping_fee'],
            'shipping_fee_fmt' => format_vnd($pricing['shipping_fee']),
            'total_fmt' => format_vnd($pricing['total']),
            'coupon_code' => $pricing['coupon']['code'] ?? '',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function respond(bool $success, string $message): void
    {
        $isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $success,
                'message' => $message,
                'cart_count' => Cart::totalQuantity()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        flash($success ? 'success' : 'error', $message);
        $this->redirect('product/detail/' . (int)($_POST['product_id'] ?? 0));
    }
}
