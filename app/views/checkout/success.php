<div class="mx-auto my-4" style="max-width:760px">
    <div class="card border-0 shadow-sm text-center p-4 p-md-5">
        <div class="display-3 text-success mb-3">✓</div>
        <h1 class="h3 fw-bold text-success">Đặt hàng thành công!</h1>
        <p class="text-muted">Cảm ơn bạn đã mua sắm tại ShopOnline. Đơn hàng của bạn đã được ghi nhận.</p>
        <div class="bg-light rounded-3 p-3 my-3 text-start">
            <div class="d-flex justify-content-between mb-2">
                <span>Mã đơn hàng</span><strong><?= e($order['code']) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span>Người nhận</span><strong><?= e($order['customer_name']) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span>Số điện thoại</span><strong><?= e($order['customer_phone']) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span>Địa chỉ nhận hàng</span><strong class="text-end ms-3"><?= e($order['shipping_address']) ?></strong>
            </div>
            <hr>
            <?php foreach ($order['items'] as $item): ?>
                <div class="d-flex justify-content-between gap-3 mb-2">
                    <span><img class="rounded border me-2" width="48" height="48" style="object-fit:cover" src="<?= e(product_image_url($item['image'], 'thumb')) ?>" alt=""> <?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?></span>
                    <strong><?= format_vnd($item['line_total']) ?></strong>
                </div>
            <?php endforeach; ?>
            <hr>
            <div class="d-flex justify-content-between mb-2">
                <span>Tạm tính</span><span><?= format_vnd($order['subtotal']) ?></span>
            </div>
            <?php if ((float)($order['discount_amount'] ?? 0) > 0): ?>
                <div class="d-flex justify-content-between mb-2">
                    <span>Giảm giá<?= !empty($order['coupon_code']) ? ' (' . e($order['coupon_code']) . ')' : '' ?></span>
                    <span class="text-success">-<?= format_vnd($order['discount_amount']) ?></span>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between mb-2">
                <span>Phí vận chuyển</span>
                <span><?= (float)$order['shipping_fee'] > 0 ? format_vnd($order['shipping_fee']) : 'Miễn phí' ?></span>
            </div>
            <div class="d-flex justify-content-between fs-5">
                <strong>Tổng thanh toán</strong>
                <strong class="text-primary"><?= format_vnd($order['total']) ?></strong>
            </div>
            <div class="small text-muted mt-2">Thanh toán khi nhận hàng (COD) · Trạng thái: Chờ xác nhận</div>
        </div>
        <a class="btn btn-outline-primary mt-2" href="<?= e(base_url('order/detail/' . $order['id'])) ?>">Xem đơn hàng</a>
        <a href="<?= e(base_url('')) ?>" class="btn btn-primary px-4 mt-2">Tiếp tục mua sắm</a>
    </div>
</div>
