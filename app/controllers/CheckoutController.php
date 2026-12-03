<?php
class CheckoutController extends Controller
{
    public function __construct() { Auth::requireLogin(); }

    public function index(): void
    {
        $cart = CartService::build();
        if (empty($cart['lines'])) {
            flash('error', 'Giỏ hàng đang trống. Vui lòng chọn sản phẩm trước khi thanh toán.');
            $this->redirect('cart/index');
            return;
        }

        [$pricing, $shippingMethod, $couponCode] = CartService::pricingFromSession($cart);

        $old = [];
        if (Auth::check()) {
            $user = User::find(Auth::id());
            if ($user) {
                $old = [
                    'name' => $user['full_name'] ?? '',
                    'phone' => $user['phone'] ?? '',
                    'email' => $user['email'] ?? '',
                    'address' => $user['address'] ?? '',
                ];
            }
        }

        $this->view('checkout/index', [
            'pageTitle' => 'Thông tin đặt hàng',
            'cart' => $cart,
            'old' => $old,
            'pricing' => $pricing,
            'shippingMethod' => $shippingMethod,
            'couponCode' => $couponCode,
        ]);
    }

    public function placeOrder(): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');

        $customer = [
            'user_id' => Auth::id(),
            'name' => trim($_POST['customer_name'] ?? ''),
            'phone' => trim($_POST['customer_phone'] ?? ''),
            'email' => trim($_POST['customer_email'] ?? ''),
            'address' => trim($_POST['shipping_address'] ?? ''),
            'note' => trim($_POST['customer_note'] ?? ''),
        ];

        $errors = [];
        if ($customer['name'] === '' || mb_strlen($customer['name']) < 2) {
            $errors[] = 'Vui lòng nhập họ tên người nhận.';
        }
        if (!preg_match('/^[0-9]{10,11}$/', $customer['phone'])) {
            $errors[] = 'Số điện thoại phải gồm 10 hoặc 11 chữ số.';
        }
        if ($customer['email'] !== '' && !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }
        if ($customer['address'] === '') {
            $errors[] = 'Vui lòng nhập địa chỉ nhận hàng.';
        }

        if ($errors) {
            flash('error', implode('<br>', array_map('e', $errors)));
            $_SESSION['checkout_old'] = $customer;
            $this->redirect('checkout/index');
            return;
        }

        $cartItems = Cart::items();
        if (!$cartItems) {
            flash('error', 'Giỏ hàng đang trống.');
            $this->redirect('cart/index');
            return;
        }

        // Dung ma giam gia va phuong thuc van chuyen da chon o trang gio hang
        $shippingMethod = in_array($_POST['shipping_method'] ?? '', ['standard', 'express'], true)
            ? $_POST['shipping_method'] : 'standard';
        $couponCode = (string)($_SESSION['coupon_code'] ?? '');

        try {
            $orderId = OrderService::placeOrder($customer, $cartItems, $couponCode, $shippingMethod);
            Cart::clear();
            unset($_SESSION['coupon_code'], $_SESSION['shipping_method'], $_SESSION['checkout_old']);
            $_SESSION['last_order_id'] = $orderId;
            $this->redirect('checkout/success/' . $orderId);
        } catch (Throwable $e) {
            error_log('Checkout error: ' . $e->getMessage());
            $message = $e instanceof PDOException
                ? 'Không thể lưu đơn hàng do lỗi hệ thống. Vui lòng thử lại sau.'
                : $e->getMessage();
            flash('error', e($message));
            $this->redirect('cart/index');
            return;
        }
    }

    public function success($id = 0): void
    {
        $id = (int)$id;
        if ($id <= 0) {
            $this->abort404();
            return;
        }

        $order = Order::findWithItems($id);
        if (!$order || (int)$order['user_id'] !== Auth::id()) {
            $this->abort404();
            return;
        }

        $this->view('checkout/success', [
            'pageTitle' => 'Đặt hàng thành công',
            'order' => $order,
        ]);
    }
}
