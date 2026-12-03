<?php
$old = array_merge($old ?? [], $_SESSION['checkout_old'] ?? []);
unset($_SESSION['checkout_old']);
?>
<style>
.checkout-grid{display:grid;grid-template-columns:minmax(0,1fr) 350px;gap:22px;align-items:start}
.checkout-card{background:#fff;border:1px solid #e2e8f0;border-radius:13px;padding:22px}
.checkout-card h2{font-size:1.15rem;font-weight:750;margin-bottom:18px;color:#253653}
.checkout-summary{background:#fff;border:1px solid #e2e8f0;border-radius:13px;overflow:hidden;position:sticky;top:18px}
.checkout-summary-head{background:#1f2d49;color:#fff;padding:16px 19px;font-weight:700}
.checkout-summary-body{padding:18px}
.checkout-item{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #edf0f4;font-size:.92rem}
.checkout-total{display:flex;justify-content:space-between;font-size:1.12rem;font-weight:750;padding-top:16px}
.checkout-total strong{color:#1268df}
@media(max-width:800px){.checkout-grid{grid-template-columns:1fr}.checkout-summary{position:static}}
</style>

<div class="mb-3 small text-muted">
    <a href="<?= e(base_url('cart/index')) ?>" class="text-decoration-none">Giỏ hàng</a> / Thông tin đặt hàng
</div>
<h1 class="h3 fw-bold mb-4">Thông tin đặt hàng</h1>

<div class="checkout-grid">
    <section class="checkout-card">
        <h2>Thông tin người nhận</h2>
        <form method="POST" action="<?= e(base_url('checkout/placeOrder')) ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Họ và tên người nhận *</label>
                <input class="form-control" type="text" name="customer_name" required maxlength="150"
                       value="<?= e($old['name'] ?? '') ?>" placeholder="Nhập họ tên">
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Số điện thoại *</label>
                    <input class="form-control" type="tel" name="customer_phone" required pattern="[0-9]{10,11}"
                           value="<?= e($old['phone'] ?? '') ?>" placeholder="Ví dụ: 0912345678">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input class="form-control" type="email" name="customer_email"
                           value="<?= e($old['email'] ?? '') ?>" placeholder="email@example.com">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Địa chỉ nhận hàng *</label>
                <textarea class="form-control" name="shipping_address" rows="3" required maxlength="255"
                          placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành"><?= e($old['address'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Ghi chú đơn hàng</label>
                <textarea class="form-control" name="customer_note" rows="2" maxlength="1000"
                          placeholder="Ghi chú thêm (nếu có)"><?= e($old['note'] ?? '') ?></textarea>
            </div>

            <h2 class="mt-4">Phương thức vận chuyển</h2>
            <?php foreach (PricingService::SHIPPING_FEES as $method => $fee): ?>
                <div class="form-check mb-2"><input class="form-check-input" type="radio" name="shipping_method" id="ship-<?= e($method) ?>" value="<?= e($method) ?>" <?= $shippingMethod === $method ? 'checked' : '' ?>>
                <label class="form-check-label" for="ship-<?= e($method) ?>"><?= $method === 'standard' ? 'Giao tiêu chuẩn' : 'Giao nhanh' ?> (<?= format_vnd($fee) ?>)</label></div>
            <?php endforeach; ?>
            <h2 class="mt-4">Phương thức thanh toán</h2>
            <div class="border rounded-3 p-3 mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="radio" checked disabled>
                    <label class="form-check-label fw-semibold">Thanh toán khi nhận hàng (COD)</label>
                    <div class="small text-muted ms-4">Bạn thanh toán khi nhận được sản phẩm.</div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold"
                    onclick="return confirm('Bạn xác nhận thông tin và đặt đơn hàng này?');">
                Xác nhận đặt hàng
            </button>
            <a href="<?= e(base_url('cart/index')) ?>" class="btn btn-link w-100 mt-2 text-decoration-none">← Quay lại giỏ hàng</a>
        </form>
    </section>

    <aside class="checkout-summary">
        <div class="checkout-summary-head">Đơn hàng của bạn</div>
        <div class="checkout-summary-body">
            <?php foreach ($cart['lines'] as $line): ?>
                <div class="checkout-item">
                    <span><img class="rounded border me-2" width="48" height="48" style="object-fit:cover" src="<?= e(product_image_url($line['image'], 'thumb')) ?>" alt=""> <?= e($line['name']) ?> × <?= (int)$line['quantity'] ?></span>
                    <strong><?= format_vnd($line['line_total']) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="d-flex justify-content-between mt-3">
                <span>Tạm tính</span><strong><?= format_vnd($pricing['subtotal']) ?></strong>
            </div>
            <?php if ($pricing['discount'] > 0): ?>
                <div class="d-flex justify-content-between mt-2">
                    <span>Giảm giá<?= $couponCode !== '' ? ' (' . e($couponCode) . ')' : '' ?></span>
                    <strong class="text-success">-<?= format_vnd($pricing['discount']) ?></strong>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between mt-2">
                <span>Phí vận chuyển (<span id="checkout-method"><?= $shippingMethod === 'express' ? 'giao nhanh' : 'tiêu chuẩn' ?></span>)</span>
                <?php if ($pricing['shipping_fee'] > 0): ?>
                    <strong id="checkout-fee"><?= format_vnd($pricing['shipping_fee']) ?></strong>
                <?php else: ?>
                    <span id="checkout-fee" class="text-success">Miễn phí</span>
                <?php endif; ?>
            </div>
            <div class="checkout-total">
                <span>Tổng cộng</span><strong id="checkout-total"><?= format_vnd($pricing['total']) ?></strong>
            </div>
            <p class="small text-muted mt-3 mb-0">Giá và số lượng sẽ được kiểm tra lại trước khi lưu đơn hàng.</p>
        </div>
    </aside>
</div>

<script>
document.querySelectorAll('input[name="shipping_method"]').forEach(el => el.addEventListener('change', () => {
 const fee = <?= json_encode((float)$pricing['subtotal'] >= PricingService::FREE_SHIP_THRESHOLD ? ['standard'=>0,'express'=>0] : PricingService::SHIPPING_FEES) ?>[el.value];
 const fmt = n => new Intl.NumberFormat('vi-VN').format(n) + ' đ';
 document.getElementById('checkout-fee').textContent = fee ? fmt(fee) : 'Miễn phí';
 document.getElementById('checkout-total').textContent = fmt(<?= json_encode((float)$pricing['subtotal']-(float)$pricing['discount']) ?> + fee);
 document.getElementById('checkout-method').textContent = el.value === 'express' ? 'giao nhanh' : 'tiêu chuẩn';
}));
</script>
