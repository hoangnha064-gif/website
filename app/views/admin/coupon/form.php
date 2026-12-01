<form method="POST"
      action="<?= e(base_url(isset($coupon['id']) ? 'admin/coupon/edit/' . (int)$coupon['id'] : 'admin/coupon/add')) ?>"
      class="card card-body shadow-sm" style="max-width: 650px;">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label">Mã giảm giá</label>
        <input type="text" name="code" class="form-control text-uppercase" maxlength="50" required
               value="<?= e($coupon['code'] ?? '') ?>" placeholder="Ví dụ: SALE20">
    </div>
    <div class="mb-3">
        <label class="form-label">Loại giảm giá</label>
        <select name="type" class="form-select">
            <option value="percent" <?= ($coupon['type'] ?? 'percent') === 'percent' ? 'selected' : '' ?>>Phần trăm (%)</option>
            <option value="fixed" <?= ($coupon['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Số tiền cố định (đ)</option>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Giá trị giảm</label>
        <input type="number" min="0.01" step="0.01" name="value" class="form-control" required
               value="<?= e((string)($coupon['value'] ?? '')) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Mức giảm tối đa (chỉ dùng cho giảm phần trăm, bỏ trống nếu không giới hạn)</label>
        <input type="number" min="0.01" step="0.01" name="max_discount" class="form-control"
               value="<?= e((string)($coupon['max_discount'] ?? '')) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Giá trị đơn hàng tối thiểu</label>
        <input type="number" min="0" step="0.01" name="min_order" class="form-control"
               value="<?= e((string)($coupon['min_order'] ?? '0')) ?>">
    </div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label">Ngày bắt đầu</label>
            <input type="date" name="start_date" class="form-control" required value="<?= e($coupon['start_date'] ?? '') ?>">
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Ngày kết thúc</label>
            <input type="date" name="end_date" class="form-control" required value="<?= e($coupon['end_date'] ?? '') ?>">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label">Số lượt dùng tối đa (0 = không giới hạn)</label>
        <input type="number" min="0" step="1" name="usage_limit" class="form-control"
               value="<?= e((string)($coupon['usage_limit'] ?? '0')) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Trạng thái</label>
        <select name="status" class="form-select">
            <option value="active" <?= ($coupon['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
            <option value="inactive" <?= ($coupon['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
        </select>
    </div>
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Lưu mã giảm giá</button>
        <a href="<?= e(base_url('admin/coupon')) ?>" class="btn btn-outline-secondary">Hủy</a>
    </div>
</form>
